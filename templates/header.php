<?php
/**
 * En-tête commun de toutes les pages.
 *
 * Avant de l'inclure, définir le titre de la page :
 *   $titre = 'Faire une demande';
 *   require __DIR__ . '/../templates/header.php';
 *
 * Pour une page de l'espace administration, définir aussi : $espace = 'admin';
 */
$titre  = $titre ?? 'Accueil';
$espace = $espace ?? 'etudiant';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre) ?> — e-Scolarité</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body class="d-flex flex-column min-vh-100 bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-ensa">
    <div class="container">
        <a class="navbar-brand fw-semibold" href="<?= url('index.php') ?>">e-Scolarité</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu"
                aria-controls="menu" aria-expanded="false" aria-label="Ouvrir le menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menu">
            <ul class="navbar-nav ms-auto">
                <?php if ($espace === 'admin' && !empty($_SESSION['personnel'])): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= url('admin/dashboard.php') ?>">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= url('admin/demandes.php') ?>">Demandes</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= url('admin/historique.php') ?>">Historique</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= url('admin/reclamations.php') ?>">Réclamations</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= url('admin/logout.php') ?>">Déconnexion</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= url('etudiant/demande.php') ?>">Faire une demande</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= url('etudiant/suivi.php') ?>">Suivre ma demande</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<main class="container flex-grow-1 py-4">
