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

$etapes = [
    ['Je remplis le formulaire', 'Email, N° Apogée, CIN et le document souhaité.'],
    ['Je confirme par email', 'Le lien est valable 24 h ; je reçois mon numéro de suivi.'],
    ['Le service traite ma demande', "Il l'accepte, ou la refuse avec un motif."],
    ['Je reçois la réponse par email', 'Le document en PDF, ou le motif du refus.'],
];
?>

<section class="bandeau">
    <div class="container">
        <span class="bandeau-badge">Université Abdelmalek Essaâdi · ENSA Tétouan</span>
        <h1 class="bandeau-titre">Vos documents administratifs,<br>en quelques clics.</h1>
        <p class="bandeau-texte">
            Demandez une attestation, un relevé de notes ou une convention de stage,
            puis suivez son traitement en ligne, sans passer par le guichet.
        </p>
        <ul class="bandeau-points">
            <?php foreach (['Sans déplacement', 'Suivi de chaque demande', 'Document reçu par email'] as $point): ?>
                <li>
                    <svg class="icone" viewBox="0 0 24 24" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                    <?= e($point) ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<div class="container accueil-cartes">
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="carte h-100 d-flex flex-column">
                <div class="carte-icone">
                    <svg class="icone" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><line x1="9" y1="15" x2="15" y2="15"/></svg>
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
                    Faire une demande →
                </a>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="carte h-100 d-flex flex-column">
                <div class="carte-icone">
                    <svg class="icone" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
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

<section class="container etapes">
    <h2 class="etapes-titre">Comment ça marche ?</h2>
    <div class="row g-4">
        <?php foreach ($etapes as $i => [$titreEtape, $texteEtape]): ?>
            <div class="col-sm-6 col-lg-3">
                <div class="etape">
                    <span class="etape-numero"><?= $i + 1 ?></span>
                    <h3 class="etape-titre"><?= e($titreEtape) ?></h3>
                    <p class="etape-texte"><?= e($texteEtape) ?></p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<?php require __DIR__ . '/templates/footer.php'; ?>
