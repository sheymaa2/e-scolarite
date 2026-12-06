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
        <h1 class="h2 mb-1">Journal des actions</h1>
        <p class="text-secondary mb-0">Toutes les actions du personnel et du système, de la plus récente à la plus ancienne. Le journal ne peut être ni modifié ni supprimé (RG-19).</p>
    </div>
    <a class="btn btn-contour" href="<?= url('admin/relances.php') ?>">Relances</a>
</div>

<div class="carte">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr><th>Date et heure</th><th>Auteur</th><th>Action</th><th>Objet concerné</th></tr>
            </thead>
            <tbody>
            <?php if (!$lignes): ?>
                <tr><td colspan="4" class="text-secondary">Aucune action enregistrée.</td></tr>
            <?php endif; ?>
            <?php foreach ($lignes as $l): ?>
                <tr>
                    <td><?= e(date('d/m/Y H:i', strtotime($l['date_heure']))) ?></td>
                    <td><?= e($l['auteur'] ?? 'Système') ?></td>
                    <td><?= e(JournalAction::libelle($l['action'])) ?></td>
                    <td><?= e($l['objet_concerne']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../templates/footer.php'; ?>
