<?php
/**
 * Relances : demandes en retard et réclamations ouvertes (étape 16).
 *
 * Variables : $demandes, $reclamations, $message, $csrf
 */

/** Bouton « Relancer » d'une ligne */
$bouton = function (string $numero) use ($csrf): string {
    return '<form method="post" action="' . url('relance/envoyer') . '" class="m-0">'
         . '<input type="hidden" name="csrf" value="' . e($csrf) . '">'
         . '<input type="hidden" name="numero" value="' . e($numero) . '">'
         . '<button type="submit" class="btn btn-sm btn-contour"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i>Relancer</button></form>';
};
?>
<div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-4">
    <div>
        <h1 class="titre-page mb-1">Relances</h1>
        <p class="text-secondary mb-0">Relancez le service concerné. La relance ne change ni le statut de la demande ni celui de la réclamation.</p>
    </div>
    <a class="btn btn-contour" href="<?= url('journal/liste') ?>"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i>Journal des actions</a>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= e($message[0]) ?>" role="status"><?= e($message[1]) ?></div>
<?php endif; ?>

<div class="panneau mb-4">
    <h2 class="mb-2"><i class="fa-solid fa-triangle-exclamation me-2 en-retard" aria-hidden="true"></i>Demandes en retard <span><?= count($demandes) ?></span></h2>
    <p class="small text-secondary">En attente depuis plus de <?= e(Parametre::get('DELAI_RETARD_JOURS', '5')) ?> jours ouvrables.</p>
    <div class="table-responsive tableau">
        <table class="table align-middle mb-0">
            <thead><tr><th>N° de suivi</th><th>Étudiant</th><th>Document</th><th>Service</th><th>Déposée le</th><th></th></tr></thead>
            <tbody>
            <?php if (!$demandes): ?>
                <tr><td colspan="6" class="text-center text-secondary py-4"><i class="fa-solid fa-circle-check tableau-vide" aria-hidden="true"></i>Aucune demande en retard.</td></tr>
            <?php endif; ?>
            <?php foreach ($demandes as $d): ?>
                <tr>
                    <td class="text-nowrap fw-semibold"><?= e($d['numero_suivi']) ?><?= $d['relancee'] ? ' <span class="badge marque-relance"><i class="fa-solid fa-bell" aria-hidden="true"></i>relancée</span>' : '' ?></td>
                    <td><?= e($d['etudiant']) ?></td>
                    <td><?= e($d['type_document']) ?></td>
                    <td><?= e($d['service']) ?></td>
                    <td><?= e(date('d/m/Y', strtotime($d['date_depot']))) ?></td>
                    <td class="text-end"><?= $bouton($d['numero_suivi']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="panneau">
    <h2 class="mb-3"><i class="fa-solid fa-comment-dots me-2 icone-titre" aria-hidden="true"></i>Réclamations ouvertes <span><?= count($reclamations) ?></span></h2>
    <div class="table-responsive tableau">
        <table class="table align-middle mb-0">
            <thead><tr><th>N° de réclamation</th><th>Demande</th><th>Objet</th><th>Service</th><th>Déposée le</th><th></th></tr></thead>
            <tbody>
            <?php if (!$reclamations): ?>
                <tr><td colspan="6" class="text-center text-secondary py-4"><i class="fa-solid fa-circle-check tableau-vide" aria-hidden="true"></i>Aucune réclamation ouverte.</td></tr>
            <?php endif; ?>
            <?php foreach ($reclamations as $r): ?>
                <tr>
                    <td class="text-nowrap fw-semibold"><?= e($r['numero']) ?><?= $r['relancee'] ? ' <span class="badge marque-relance"><i class="fa-solid fa-bell" aria-hidden="true"></i>relancée</span>' : '' ?></td>
                    <td class="text-nowrap"><?= e($r['numero_suivi']) ?></td>
                    <td><?= e($r['objet']) ?></td>
                    <td><?= e($r['service']) ?></td>
                    <td><?= e(date('d/m/Y', strtotime($r['date_depot']))) ?></td>
                    <td class="text-end"><?= $bouton($r['numero']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
