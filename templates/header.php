<?php
/**
 * En-tête commun de toutes les pages.
 *
 * Avant de l'inclure, définir le titre de la page :
 *   $titre = 'Faire une demande';
 *   require __DIR__ . '/../templates/header.php';
 *
 * Pour une page de l'espace administration, définir aussi : $espace = 'admin';
 * Pour une page qui gère elle-même sa largeur (ex. l'accueil avec son bandeau),
 * définir : $pleineLargeur = true;
 */
$titre         = $titre ?? 'Accueil';
$espace        = $espace ?? 'etudiant';
$pleineLargeur = $pleineLargeur ?? false;

$estAdmin = $espace === 'admin' && !empty($_SESSION['personnel']);

// Liens du menu : chemin => libellé
if ($estAdmin && ($_SESSION['personnel']['profil'] ?? '') === Personnel::PROFIL_ADMIN) {
    // Administrateur : supervision (il ne répond pas aux réclamations, RG-18)
    $liens = [
        'admin/dashboard.php'  => 'Dashboard',
        'admin/demandes.php'   => 'Demandes',
        'admin/historique.php' => 'Historique',
        'admin/relances.php'   => 'Relances',
        'admin/agents.php'     => 'Agents',
        'admin/journal.php'    => 'Journal',
    ];
} elseif ($estAdmin) {
    // Agent : traitement des demandes et des réclamations de son service
    $liens = [
        'admin/dashboard.php'    => 'Dashboard',
        'admin/demandes.php'     => 'Demandes',
        'admin/historique.php'   => 'Historique',
        'admin/reclamations.php' => 'Réclamations',
    ];
} else {
    $liens = [
        'index.php'             => 'Accueil',
        'etudiant/demande.php'  => 'Faire une demande',
        'etudiant/suivi.php'    => 'Suivre ma demande',
    ];
}

// Le lien de la page ouverte est mis en évidence dans le menu
$pageCourante = $_SERVER['SCRIPT_NAME'] ?? '';
$estActif = fn(string $chemin): bool => str_ends_with($pageCourante, '/' . $chemin);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre) ?> — e-Scolarité</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body class="d-flex flex-column min-vh-100">

<header class="entete">
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand marque" href="<?= url($estAdmin ? 'admin/dashboard.php' : 'index.php') ?>">
                <img src="<?= url('assets/img/logo-ensa.png') ?>" alt="Logo ENSA Tétouan" class="marque-logo">
                <span class="marque-separateur" aria-hidden="true"></span>
                <span class="marque-texte">
                    <span class="marque-nom">e-Scolarité</span>
                    <span class="marque-sous-titre">
                        <?= $estAdmin ? 'Espace administration' : 'ENSA Tétouan · Service de scolarité' ?>
                    </span>
                </span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu"
                    aria-controls="menu" aria-expanded="false" aria-label="Ouvrir le menu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="menu">
                <ul class="navbar-nav menu-pastille mx-lg-auto my-3 my-lg-0">
                    <?php foreach ($liens as $chemin => $libelle): ?>
                        <li class="nav-item">
                            <a class="nav-link<?= $estActif($chemin) ? ' active' : '' ?>"
                               <?= $estActif($chemin) ? 'aria-current="page"' : '' ?>
                               href="<?= url($chemin) ?>"><?= e($libelle) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <?php if ($estAdmin): ?>
                    <a href="<?= url('admin/logout.php') ?>" class="btn btn-contour">
                        <svg class="icone" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        Déconnexion
                    </a>
                <?php else: ?>
                    <a href="<?= url('admin/login.php') ?>" class="btn btn-contour">
                        <svg class="icone" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        Espace administration
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
</header>

<main class="flex-grow-1<?= $pleineLargeur ? '' : ' container py-4' ?>">
