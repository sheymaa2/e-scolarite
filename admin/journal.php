<?php
/**
 * Journal des actions — espace administrateur (ESCO-20 — étape 15, RG-19).
 * Lecture seule : le journal ne peut être ni modifié ni supprimé.
 */
require_once __DIR__ . '/../config/init.php';

$moi = Personnel::exigerConnexion(Personnel::PROFIL_ADMIN);

$lignes = JournalAction::lister(300);

$titre  = 'Journal des actions';
$espace = 'admin';
require __DIR__ . '/../templates/header.php';
?>

<div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-4">
    <div>
        <h1 class="titre-page mb-1">Journal des actions</h1>
        <p class="text-secondary mb-0">Toutes les actions du personnel et du système, de la plus récente à la plus ancienne. Le journal ne peut être ni modifié ni supprimé.</p>
    </div>
    <a class="btn btn-contour" href="<?= url('admin/relances.php') ?>"><i class="fa-solid fa-bell" aria-hidden="true"></i>Relances</a>
</div>

<div class="panneau">
    <div class="table-responsive tableau">
        <table class="table align-middle mb-0">
            <thead>
                <tr><th>Date et heure</th><th>Auteur</th><th>Action</th><th>Objet concerné</th></tr>
            </thead>
            <tbody>
            <?php if (!$lignes): ?>
                <tr><td colspan="4" class="text-center text-secondary py-5"><i class="fa-solid fa-inbox tableau-vide" aria-hidden="true"></i>Aucune action enregistrée.</td></tr>
            <?php endif; ?>
            <?php foreach ($lignes as $l): ?>
                <tr>
                    <td class="text-nowrap"><?= e(date('d/m/Y H:i', strtotime($l['date_heure']))) ?></td>
                    <td><i class="fa-solid fa-<?= $l['auteur'] === null ? 'gear' : 'user' ?> icone-ligne" aria-hidden="true"></i><?= e($l['auteur'] ?? 'Système') ?></td>
                    <td class="fw-semibold"><?= e(JournalAction::libelle($l['action'])) ?></td>
                    <td><?= e($l['objet_concerne']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../templates/footer.php'; ?>
