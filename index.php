<?php
/**
 * Page d'accueil (étape 1 de la spécification).
 * Aucune connexion ne s'interpose : l'étudiant choisit directement son action.
 */
require_once __DIR__ . '/config/init.php';

// Jeton anti-CSRF : le même que celui de etudiant/suivi.php, qui reçoit le formulaire de suivi de cette page
if (empty($_SESSION['csrf_suivi'])) {
    $_SESSION['csrf_suivi'] = bin2hex(random_bytes(32));
}

$titre         = 'Accueil';
$pleineLargeur = true; // le bandeau bleu occupe toute la largeur
require __DIR__ . '/templates/header.php';

$documents = ['Attestation de scolarité', 'Attestation de réussite', 'Relevé de notes', 'Convention de stage'];
?>

<!-- La piste est plus haute que l'écran : le bandeau y reste fixe pendant que les feuilles s'éparpillent -->
<div class="bandeau-piste" id="piste">
<section class="bandeau" id="bandeau">
    <!-- Les éléments animés sont masqués seulement si JavaScript fonctionne (voir accueil.js) -->
    <script>
        if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
            document.documentElement.classList.add('accueil-anime', 'accueil-tenu');
        }
    </script>

    <div class="container bandeau-presentation">
        <h1 class="bandeau-titre">Documents administratifs</h1>
        <p class="bandeau-texte">
            <strong>e-Scolarité</strong> est la plateforme du service de scolarité de l’ENSA Tétouan.
            Demandez une attestation, un relevé de notes ou une convention de stage,
            puis suivez son traitement en ligne.
        </p>
    </div>

    <!-- Un calque par objet, rendus dans Blender avec la même caméra : superposés, ils forment la scène -->
    <div class="scene" id="scene" role="img" aria-label="Les quatre documents : <?= e(implode(', ', $documents)) ?>">
        <?php foreach (['releve', 'convention', 'reussite', 'scolarite'] as $feuille): ?>
            <div class="scene-calque" data-feuille="<?= $feuille ?>">
                <img src="<?= url('assets/img/accueil/' . $feuille . '.webp') ?>" width="1840" height="860" alt="">
            </div>
        <?php endforeach; ?>
    </div>
</section>
</div>

<section class="accueil-cartes">
<div class="container">
    <div class="row g-4">
        <div class="col-lg-6" data-parallaxe="60">
            <div class="carte h-100 d-flex flex-column">
                <div class="carte-icone">
                    <i class="fa-solid fa-file-circle-plus" aria-hidden="true"></i>
                </div>
                <h2 class="carte-titre">Faire une demande</h2>
                <p class="carte-texte">
                    Identifiez-vous avec votre email institutionnel, votre N° Apogée et votre CIN,
                    choisissez le document, puis confirmez la demande depuis votre boîte email.
                </p>
                <div class="d-flex flex-wrap gap-2 mb-4">
                    <?php foreach ($documents as $document): ?>
                        <span class="puce"><?= e($document) ?></span>
                    <?php endforeach; ?>
                </div>
                <a href="<?= url('etudiant/demande.php') ?>" class="btn btn-primary btn-lg mt-auto align-self-start">
                    Faire une demande <i class="fa-solid fa-arrow-right ms-1" aria-hidden="true"></i>
                </a>
            </div>
        </div>

        <div class="col-lg-6" data-parallaxe="170">
            <div class="carte h-100 d-flex flex-column">
                <div class="carte-icone">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                </div>
                <h2 class="carte-titre">Suivre ma demande</h2>
                <p class="carte-texte">
                    Consultez le statut de votre demande avec votre email et le numéro de suivi reçu
                    après la confirmation.
                </p>
                <form action="<?= url('etudiant/suivi.php') ?>" method="post" class="d-flex flex-column flex-grow-1">
                    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_suivi']) ?>">
                    <div class="mb-3">
                        <label for="suivi-email" class="form-label">Adresse email</label>
                        <input type="email" class="form-control" id="suivi-email" name="email"
                               placeholder="prenom.nom@etu.uae.ac.ma" required>
                    </div>
                    <div class="mb-4">
                        <label for="suivi-numero" class="form-label">Numéro de suivi</label>
                        <input type="text" class="form-control" id="suivi-numero" name="numero_suivi"
                               placeholder="Ex. DEM-2026-0042-K7Q" required>
                    </div>
                    <button type="submit" class="btn btn-outline-primary btn-lg mt-auto align-self-start">
                        Suivre ma demande
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
</section>

<section class="container etapes">
    <h2 class="etapes-titre" data-parallaxe="30">Étapes d’une demande</h2>
    <?php require __DIR__ . '/templates/etapes.php'; ?>
</section>

<!-- defer : exécutés dans cet ordre, une fois la page lue -->
<script defer src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"
        integrity="sha384-g4NTh/Iv5PPU4xPyhEWqPcwtNXOvdaDI8LLnyYfyNZOjKJeYQyjzQ9X5275eBjpt" crossorigin="anonymous"></script>
<script defer src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"
        integrity="sha384-Z3REaz79l2IaAZqJsSABtTbhjgOUYyV3p90XNnAPCSHg3EMTz1fouunq9WZRtj3d" crossorigin="anonymous"></script>
<script defer src="https://cdnjs.cloudflare.com/ajax/libs/animejs/3.2.2/anime.min.js"
        integrity="sha384-/Mc/2ffICYME94wcPOYwoL99IzpbvFsDTty0/5V5t22x2n26tp8JRSsxKjvgZuZs" crossorigin="anonymous"></script>
<script defer src="<?= url('assets/js/papier.js') ?>"></script>
<script defer src="<?= url('assets/js/accueil.js') ?>"></script>
<script defer src="<?= url('assets/js/etapes.js') ?>"></script>

<?php require __DIR__ . '/templates/footer.php'; ?>
