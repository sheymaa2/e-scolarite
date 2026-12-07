<?php
/**
 * Demandes en attente du service (ESCO-14 — étape 9 de la spécification ; maquette 4a ; tests T6 et T12).
 *
 * Les demandes EN_ATTENTE regroupées par type de document, avec un compteur par onglet.
 * Un agent ne voit que les documents de son service (RG-16) ; l'administrateur voit tout, en lecture.
 * Tri : les demandes relancées d'abord, puis de la plus ancienne à la plus récente.
 * Une demande qui attend depuis plus de 5 jours ouvrables porte « En retard », en rouge et en
 * toutes lettres (RG-12).
 *
 * Les boutons Télécharger, Valider et Refuser arrivent avec ESCO-15 (page admin/demande.php).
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

// Compteur de chaque onglet (indépendant de la recherche)
$compteurs = array_fill_keys(array_keys($types), 0);
foreach ($toutes as $l) {
    $compteurs[$l['code_type_document']]++;
}

// Onglet choisi : un seul type (service des stages) = pas d'onglet « Tous »
$lire = fn(string $nom): string => is_string($_GET[$nom] ?? null) ? trim($_GET[$nom]) : '';
$avecTous = count($types) > 1;
$onglet   = $lire('type');
if (!isset($types[$onglet])) {
    $onglet = $avecTous ? '' : (string) array_key_first($types);
}
$recherche = mb_substr($lire('q'), 0, 100);

$lignes = array_values(array_filter($toutes, function (array $l) use ($onglet, $recherche): bool {
    if ($onglet !== '' && $l['code_type_document'] !== $onglet) {
        return false;
    }
    return $recherche === ''
        || mb_stripos($l['etudiant'], $recherche) !== false
        || str_contains((string) $l['numero_apogee'], $recherche);
}));

$pageDetail = file_exists(__DIR__ . '/demande.php');   // page ESCO-15, pas encore créée

/** « Déposée il y a 2 h », « il y a 3 jours »… pour une demande qui n'est pas en retard */
$depuis = function (string $date): string {
    $secondes = max(0, time() - strtotime($date));
    if ($secondes < 3600) {
        return 'Déposée il y a ' . max(1, intdiv($secondes, 60)) . ' min';
    }
    if ($secondes < 86400) {
        return 'Déposée il y a ' . intdiv($secondes, 3600) . ' h';
    }
    $jours = intdiv($secondes, 86400);
    return 'Déposée il y a ' . $jours . ' jour' . ($jours > 1 ? 's' : '');
};

$adresseOnglet = fn(string $code): string => url('admin/demandes.php')
    . '?' . http_build_query(array_filter(['type' => $code, 'q' => $recherche], fn($v) => $v !== ''));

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

<div class="carte">
    <ul class="nav nav-tabs mb-3">
        <?php if ($avecTous): ?>
            <li class="nav-item">
                <a class="nav-link<?= $onglet === '' ? ' active' : '' ?>" href="<?= e($adresseOnglet('')) ?>">
                    Tous <span class="badge rounded-pill text-bg-light"><?= count($toutes) ?></span>
                </a>
            </li>
        <?php endif; ?>
        <?php foreach ($types as $code => $libelle): ?>
            <li class="nav-item">
                <a class="nav-link<?= $onglet === $code ? ' active' : '' ?>" href="<?= e($adresseOnglet($code)) ?>">
                    <?= e($libelle) ?> <span class="badge rounded-pill text-bg-light"><?= $compteurs[$code] ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>

    <form class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3" method="get"
          action="<?= url('admin/demandes.php') ?>">
        <?php if ($onglet !== ''): ?><input type="hidden" name="type" value="<?= e($onglet) ?>"><?php endif; ?>
        <div class="d-flex gap-2 flex-grow-1" style="max-width: 420px;">
            <input type="search" class="form-control" name="q" value="<?= e($recherche) ?>"
                   placeholder="Rechercher par nom ou N° Apogée" maxlength="100" aria-label="Rechercher">
            <button type="submit" class="btn btn-primary">Rechercher</button>
        </div>
        <span class="small text-secondary">Tri : demandes relancées d'abord, puis des plus anciennes aux plus récentes</span>
    </form>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>N° de suivi</th>
                    <th>Étudiant</th>
                    <th>N° Apogée</th>
                    <th>Document</th>
                    <?php if ($moi['service'] === null): ?><th>Service</th><?php endif; ?>
                    <th>Date de dépôt</th>
                    <th>Ancienneté</th>
                    <?php if ($pageDetail): ?><th>Actions</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php if (!$lignes): ?>
                <tr>
                    <td colspan="8" class="text-secondary">
                        <?= $recherche !== '' ? 'Aucune demande en attente ne correspond à cette recherche.'
                                              : 'Aucune demande en attente pour le moment.' ?>
                    </td>
                </tr>
            <?php endif; ?>
            <?php foreach ($lignes as $l): ?>
                <tr>
                    <td class="text-nowrap fw-semibold">
                        <?= e($l['numero_suivi']) ?>
                        <?php if ($l['relancee']): ?>
                            <div><span class="badge text-bg-warning">Relancée</span></div>
                        <?php endif; ?>
                    </td>
                    <td><?= e($l['etudiant']) ?></td>
                    <td><?= e((string) $l['numero_apogee']) ?></td>
                    <td><?= e($l['type_document']) ?></td>
                    <?php if ($moi['service'] === null): ?><td class="small"><?= e($l['service']) ?></td><?php endif; ?>
                    <td class="text-nowrap"><?= e(date('d/m/Y', strtotime($l['date_depot']))) ?></td>
                    <td>
                        <?php if ($l['en_retard']): ?>
                            <span class="en-retard">En retard</span>
                            <div class="small text-secondary">
                                <?= $l['jours_ouvrables'] ?> jour<?= $l['jours_ouvrables'] > 1 ? 's' : '' ?> ouvrable<?= $l['jours_ouvrables'] > 1 ? 's' : '' ?>
                            </div>
                        <?php else: ?>
                            <span class="small text-secondary"><?= e($depuis($l['date_depot'])) ?></span>
                        <?php endif; ?>
                    </td>
                    <?php if ($pageDetail): ?>
                        <td>
                            <a class="btn btn-contour btn-sm"
                               href="<?= url('admin/demande.php') ?>?numero=<?= urlencode($l['numero_suivi']) ?>">Voir</a>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../templates/footer.php'; ?>
