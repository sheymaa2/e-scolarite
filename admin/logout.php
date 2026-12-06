<?php
/**
 * Déconnexion du personnel (ESCO-13) : ferme la session et ramène à la page de connexion.
 */
require_once __DIR__ . '/../config/init.php';

Personnel::seDeconnecter();
$_SESSION['info_connexion'] = 'Vous avez été déconnecté.';
Personnel::rediriger('admin/login.php');
