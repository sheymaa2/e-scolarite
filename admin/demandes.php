<?php
/**
 * Demandes du service — PAGE PROVISOIRE (ESCO-13).
 *
 * Elle sert de page d'arrivée après la connexion et montre comment protéger une page de
 * l'espace administration. Elle sera remplacée par la vraie liste dans ESCO-14.
 */
require_once __DIR__ . '/../config/init.php';

$moi = Personnel::exigerConnexion();   // sans session : retour vers admin/login.php

$titre  = 'Demandes';
$espace = 'admin';
require __DIR__ . '/../templates/header.php';
?>

<div class="carte">
    <h1 class="carte-titre">Bonjour, <?= e($moi['nom']) ?></h1>
    <p class="carte-texte mb-2">
        Profil : <strong><?= $moi['profil'] === Personnel::PROFIL_ADMIN ? 'Administrateur' : 'Agent de service' ?></strong>
        <?php if ($moi['service']): ?>
            · Service : <strong><?= e($moi['service']) ?></strong>
        <?php endif; ?>
    </p>
    <p class="mb-0" style="color: var(--esco-gris);">La liste des demandes sera réalisée dans le ticket ESCO-14.</p>
</div>

<?php require __DIR__ . '/../templates/footer.php'; ?>
