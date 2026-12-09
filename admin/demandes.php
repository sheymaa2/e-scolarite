<?php
/**
 * Demandes en attente du service (ESCO-14 — étape 9 ; maquettes 4a et 4e ; tests T6 et T12).
 *
 * Un onglet par type de document avec le nombre de demandes en attente. Un agent ne voit que les
 * documents de son service (RG-16) ; l'administrateur voit tous les types, en lecture seule.
 * Tri : de la plus ancienne à la plus récente ; une demande relancée par l'administrateur passe en
 * tête avec la mention « Relancée ». « En retard » s'affiche en rouge, toujours avec le texte,
 * après 5 jours ouvrables d'attente (RG-12).
 *
 * « Voir » ouvre le détail (admin/demande.php) : c'est là que se trouvent Valider et Refuser,
 * pour que l'agent relise le PDF avant de décider. Après une décision, l'agent revient ici avec
 * un message vert (maquette 4e).
 */
require_once __DIR__ . '/../config/init.php';

$moi = Personnel::exigerConnexion();   // tout le personnel ; sans session : retour vers admin/login.php

const SERVICES = [
    'SAE'    => 'Service des affaires estudiantines',
    'STAGES' => 'Service des stages',
];

// Types de documents du service de l'agent, ou les 4 pour l'administrateur
$types = [];
foreach (array_keys(Demande::CLASSES) as $code) {
    $type = TypeDocument::trouver($code);
    if ($type && ($moi['service'] === null || $type->codeService === $moi['service'])) {
        $types[$code] = $type->libelle;
    }
}

$toutes = Demande::enAttente($moi['service']);

// Nombre de demandes en attente de chaque onglet
$compteurs = array_fill_keys(array_keys($types), 0);
foreach ($toutes as $l) {
    $compteurs[$l['code_type_document']]++;
}

// Onglet choisi dans l'adresse ; par défaut le premier
$onglet = is_string($_GET['type'] ?? null) ? trim($_GET['type']) : '';
if (!isset($types[$onglet])) {
    $onglet = (string) array_key_first($types);
}
$lignes = array_values(array_filter($toutes, fn(array $l): bool => $l['code_type_document'] === $onglet));

// Message après une décision (maquette 4e)
$message = $_SESSION['message_decision'] ?? null;
unset($_SESSION['message_decision']);

/** Ancienneté d'une demande qui n'est pas en retard */
$ancienneteRecente = function (string $dateDepot): string {
    $jours = (int) (new DateTime('today'))->diff(new DateTime(substr($dateDepot, 0, 10)))->days;
    return $jours === 0 ? 'Aujourd\'hui' : ($jours === 1 ? 'Hier' : 'Il y a ' . $jours . ' jours');
};

$titre  = 'Demandes';
$espace = 'admin';
require __DIR__ . '/../templates/header.php';
?>

<div class="mb-4">
    <h1 class="h2 mb-1">Demandes en attente</h1>
    <p class="text-secondary mb-0">
        <?= e($moi['service'] !== null ? (SERVICES[$moi['service']] ?? $moi['service']) : 'Tous les services') ?>
        · demandes classées par type de document
    </p>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= e($message[0]) ?> d-flex align-items-center gap-2" role="alert">
        <?php if ($message[0] === 'success'): ?>
            <svg class="icone" viewBox="0 0 24 24" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        <?php endif; ?>
        <span><?= e($message[1]) ?></span>
    </div>
<?php endif; ?>

<div class="carte">
    <ul class="nav nav-underline gap-3 border-bottom mb-3">
        <?php foreach ($types as $code => $libelle): ?>
            <?php $actif = $onglet === $code; ?>
            <li class="nav-item">
                <a class="nav-link<?= $actif ? ' active' : '' ?>" href="<?= e(url('admin/demandes.php') . '?type=' . urlencode($code)) ?>">
                    <?= e($libelle) ?>
                    <span class="badge rounded-pill <?= $actif ? 'text-bg-primary' : 'text-bg-light' ?>"><?= $compteurs[$code] ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>

    <p class="small text-secondary d-flex align-items-center gap-2 mb-3">
        <svg class="icone" viewBox="0 0 24 24" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><polyline points="19 12 12 19 5 12"/></svg>
        De la plus ancienne à la plus récente
    </p>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>N° de suivi</th>
                    <th>Étudiant</th>
                    <th>N° Apogée</th>
                    <th>Date de dépôt</th>
                    <th>Ancienneté</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$lignes): ?>
                <tr>
                    <td colspan="6" class="text-center text-secondary py-5">
                        <svg class="icone mb-2" style="width: 28px; height: 28px;" viewBox="0 0 24 24" aria-hidden="true"><polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg>
                        <div>Aucune demande de <?= e(mb_strtolower($types[$onglet] ?? 'document')) ?> en attente.</div>
                    </td>
                </tr>
            <?php endif; ?>
            <?php foreach ($lignes as $l): ?>
                <?php $detail = url('admin/demande.php') . '?numero=' . urlencode($l['numero_suivi']); ?>
                <tr>
                    <td class="text-nowrap">
                        <div class="fw-semibold"><?= e($l['numero_suivi']) ?></div>
                        <?php if ($l['relancee'] || $l['reclamation_ouverte']): ?>
                            <div class="d-flex flex-wrap gap-1 mt-1">
                                <?php if ($l['relancee']): ?><span class="badge bg-warning-subtle text-warning-emphasis">Relancée</span><?php endif; ?>
                                <?php if ($l['reclamation_ouverte']): ?><span class="badge bg-primary-subtle text-primary-emphasis">Réclamation ouverte</span><?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td><?= e($l['etudiant']) ?></td>
                    <td><?= e((string) $l['numero_apogee']) ?></td>
                    <td class="text-nowrap">
                        <?= e(date('d/m/Y', strtotime($l['date_depot']))) ?>
                        <div class="small text-secondary">à <?= e(date('H:i', strtotime($l['date_depot']))) ?></div>
                    </td>
                    <td>
                        <?php if ($l['en_retard']): ?>
                            <span class="en-retard">En retard</span>
                            <div class="small text-secondary">
                                <?= $l['jours_ouvrables'] ?> jour<?= $l['jours_ouvrables'] > 1 ? 's' : '' ?> ouvrable<?= $l['jours_ouvrables'] > 1 ? 's' : '' ?>
                            </div>
                        <?php else: ?>
                            <span class="text-secondary"><?= e($ancienneteRecente($l['date_depot'])) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1" href="<?= e($detail) ?>">
                            <svg class="icone" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                            Voir
                        </a>
                        <a class="btn btn-contour btn-sm"
                           href="<?= url('admin/telecharger.php') ?>?numero=<?= urlencode($l['numero_suivi']) ?>" target="_blank" rel="noopener">
                            <svg class="icone" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                            Télécharger le PDF
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../templates/footer.php'; ?>
