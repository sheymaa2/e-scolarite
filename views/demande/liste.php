<?php
/**
 * Demandes en attente du service, un onglet par type de document (étape 9 ; maquettes 4a et 4e).
 *
 * Variables : $moi, $types, $compteurs, $onglet, $lignes, $message
 */

$services = [
    'SAE'    => 'Service des affaires estudiantines',
    'STAGES' => 'Service des stages',
];

/** Ancienneté d'une demande qui n'est pas en retard */
$ancienneteRecente = function (string $dateDepot): string {
    $jours = (int) (new DateTime('today'))->diff(new DateTime(substr($dateDepot, 0, 10)))->days;
    return $jours === 0 ? 'Aujourd\'hui' : ($jours === 1 ? 'Hier' : 'Il y a ' . $jours . ' jours');
};
?>
<div class="mb-4">
    <h1 class="titre-page mb-1">Demandes en attente</h1>
    <p class="text-secondary mb-0">
        <?= e($moi['service'] !== null ? ($services[$moi['service']] ?? $moi['service']) : 'Tous les services') ?>
        · demandes classées par type de document
    </p>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= e($message[0]) ?> d-flex align-items-center gap-2" role="alert">
        <?php if ($message[0] === 'success'): ?>
            <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
        <?php endif; ?>
        <span><?= e($message[1]) ?></span>
    </div>
<?php endif; ?>

<div class="panneau">
    <ul class="nav onglets mb-3">
        <?php foreach ($types as $code => $libelle): ?>
            <?php $actif = $onglet === $code; ?>
            <li class="nav-item">
                <a class="nav-link<?= $actif ? ' active' : '' ?>" href="<?= e(url('demande/liste') . '?type=' . urlencode($code)) ?>">
                    <?= e($libelle) ?>
                    <span class="onglet-nombre"><?= $compteurs[$code] ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>

    <p class="small text-secondary d-flex align-items-center gap-2 mb-3">
        <i class="fa-solid fa-arrow-down-short-wide" aria-hidden="true"></i>
        De la plus ancienne à la plus récente
    </p>

    <div class="table-responsive tableau">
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
                        <i class="fa-solid fa-inbox tableau-vide" aria-hidden="true"></i>
                        <div>Aucune demande <?= e(deDocument($types[$onglet] ?? 'document')) ?> en attente.</div>
                    </td>
                </tr>
            <?php endif; ?>
            <?php foreach ($lignes as $l): ?>
                <?php $detail = url('demande/detail') . '?numero=' . urlencode($l['numero_suivi']); ?>
                <tr>
                    <td class="text-nowrap">
                        <div class="fw-semibold"><?= e($l['numero_suivi']) ?></div>
                        <?php if ($l['relancee'] || $l['reclamation_ouverte']): ?>
                            <div class="d-flex flex-wrap gap-1 mt-1">
                                <?php if ($l['relancee']): ?><span class="badge marque-relance"><i class="fa-solid fa-bell" aria-hidden="true"></i>Relancée</span><?php endif; ?>
                                <?php if ($l['reclamation_ouverte']): ?><span class="badge marque-reclamation"><i class="fa-solid fa-comment-dots" aria-hidden="true"></i>Réclamation ouverte</span><?php endif; ?>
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
                            <span class="en-retard"><i class="fa-solid fa-triangle-exclamation me-1" aria-hidden="true"></i>En retard</span>
                            <div class="small text-secondary">
                                <?= $l['jours_ouvrables'] ?> jour<?= $l['jours_ouvrables'] > 1 ? 's' : '' ?> ouvrable<?= $l['jours_ouvrables'] > 1 ? 's' : '' ?>
                            </div>
                        <?php else: ?>
                            <span class="text-secondary"><?= e($ancienneteRecente($l['date_depot'])) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-contour btn-sm" href="<?= e($detail) ?>">
                            <i class="fa-solid fa-eye" aria-hidden="true"></i>
                            Voir
                        </a>
                        <a class="btn btn-contour btn-sm"
                           href="<?= url('demande/telecharger') ?>?numero=<?= urlencode($l['numero_suivi']) ?>" target="_blank" rel="noopener">
                            <i class="fa-solid fa-download" aria-hidden="true"></i>
                            Télécharger le PDF
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
