<?php
/**
 * Étapes d'une demande : l'animation et ses quatre textes (accueil et formulaire de demande).
 * La page qui l'affiche charge aussi GSAP et assets/js/etapes.js.
 */
$etapes = [
    ['Je remplis le formulaire', 'Email, N° Apogée, CIN et le document souhaité.'],
    ['Je confirme par email', 'Le lien est valable 24 h ; je reçois mon numéro de suivi.'],
    ['Le service traite ma demande', "Il l'accepte, ou la refuse avec un motif."],
    ['Je reçois la réponse par email', 'Le document en PDF, ou le motif du refus.'],
];
?>
<!-- L'animation n'est montrée que si JavaScript fonctionne ; les textes sont toujours là -->
<script>document.documentElement.classList.add('avec-film');</script>
<div class="histoire">
    <div class="histoire-film" data-parallaxe="60"><?php require __DIR__ . '/film-etapes.php'; ?></div>
    <ol class="histoire-etapes">
        <?php foreach ($etapes as $i => [$titreEtape, $texteEtape]): ?>
            <li data-etape data-parallaxe="<?= 50 + 35 * $i ?>">
                <h3 class="etape-titre"><?= e($titreEtape) ?></h3>
                <p class="etape-texte"><?= e($texteEtape) ?></p>
            </li>
        <?php endforeach; ?>
    </ol>
</div>
