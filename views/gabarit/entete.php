<?php
/**
 * En-tête commun de toutes les pages, affiché par Controller::afficher().
 *
 * Variables : $titre ; $menu (lien du menu à mettre en évidence) ;
 *             $espace = 'admin' pour l'espace administration ;
 *             $pleineLargeur = true pour une page qui gère elle-même sa largeur (l'accueil)
 */
$titre         = $titre ?? 'Accueil';
$espace        = $espace ?? 'etudiant';
$pleineLargeur = $pleineLargeur ?? false;

$estAdmin = $espace === 'admin' && !empty($_SESSION['personnel']);

// Liens du menu : chemin => libellé
if ($estAdmin && ($_SESSION['personnel']['profil'] ?? '') === Personnel::PROFIL_ADMIN) {
    // Administrateur : supervision (il ne répond pas aux réclamations, RG-18)
    $liens = [
        'dashboard/index'  => 'Dashboard',
        'demande/liste'   => 'Demandes',
        'demande/historique' => 'Historique',
        'relance/liste'   => 'Relances',
        'agent/liste'     => 'Agents',
        'journal/liste'    => 'Journal',
    ];
} elseif ($estAdmin) {
    // Agent : traitement des demandes et des réclamations de son service
    $liens = [
        'dashboard/index'    => 'Dashboard',
        'demande/liste'     => 'Demandes',
        'demande/historique'   => 'Historique',
        'reclamation/liste' => 'Réclamations',
    ];
} else {
    $liens = [
        ''             => 'Accueil',
        'demande/creer'  => 'Faire une demande',
        'demande/suivre'    => 'Suivre ma demande',
    ];
}

// Le lien de la page ouverte est mis en évidence dans le menu
$estActif = fn(string $chemin): bool => $chemin === $menu;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre) ?> — e-Scolarité</title>
    <!-- Glissement d'une page à l'autre : ici et non dans style.css, chargé trop tard pour l'activer -->
    <style>@media (prefers-reduced-motion: no-preference) { @view-transition { navigation: auto; } }</style>
    <script>
        // Thème choisi, sinon celui de l'ordinateur. Placé avant les styles pour éviter un flash blanc.
        (function () {
            let theme = null;
            try { theme = localStorage.getItem('escolarite-theme'); } catch (e) { /* stockage bloqué */ }
            if (theme !== 'dark' && theme !== 'light') {
                theme = matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            document.documentElement.dataset.bsTheme = theme;
        })();

        // Pilule de défilement (app.js) : souris et grand écran seulement. Sinon, barre du navigateur
        if (matchMedia('(min-width: 992px) and (hover: hover) and (pointer: fine)').matches
            && !matchMedia('(forced-colors: active), (prefers-contrast: more)').matches) {
            document.documentElement.classList.add('avec-pilule');
        }
    </script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= url('assets/fontawesome/css/all.min.css') ?>">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body class="d-flex flex-column min-vh-100">

<header class="entete">
    <nav class="navbar navbar-expand-lg">
        <div class="ilot" id="ilot">
            <a class="navbar-brand marque" href="<?= url($estAdmin ? 'dashboard/index' : '') ?>">
                <img src="<?= url('assets/img/logo-ensa.png') ?>" alt="Logo ENSA Tétouan" class="marque-logo">
                <span class="marque-texte">
                    <span class="marque-nom">e-Scolarité</span>
                    <span class="marque-sous-titre">
                        <?= $estAdmin ? 'Espace administration' : 'ENSA Tétouan · Service de scolarité' ?>
                    </span>
                </span>
            </a>

            <!-- Mode clair / sombre (assets/js/app.js) ; à droite de l'en-tête sur grand écran -->
            <button type="button" class="theme-bouton ms-auto me-2 order-lg-last ms-lg-2 me-lg-0" id="theme-bouton"
                    role="switch" aria-checked="false" aria-label="Mode sombre">
                <i class="fa-solid fa-sun" aria-hidden="true"></i>
                <i class="fa-solid fa-moon" aria-hidden="true"></i>
            </button>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu"
                    aria-controls="menu" aria-expanded="false" aria-label="Ouvrir le menu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="menu">
                <ul class="navbar-nav menu">
                    <?php foreach ($liens as $chemin => $libelle): ?>
                        <li class="nav-item">
                            <a class="nav-link<?= $estActif($chemin) ? ' active' : '' ?>"
                               <?= $estActif($chemin) ? 'aria-current="page"' : '' ?>
                               href="<?= url($chemin) ?>"><?= e($libelle) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <?php if ($estAdmin): ?>
                    <a href="<?= url('personnel/deconnexion') ?>" class="btn btn-contour">
                        <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                        Déconnexion
                    </a>
                <?php else: ?>
                    <a href="<?= url('personnel/connexion') ?>" class="btn btn-contour">
                        <i class="fa-solid fa-lock" aria-hidden="true"></i>
                        Espace administration
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
</header>

<main class="flex-grow-1<?= $pleineLargeur ? '' : ' container py-4' ?>">
