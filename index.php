<?php
/**
 * Page d'accueil (étape 1 de la spécification).
 * Aucune connexion ne s'interpose : l'étudiant choisit directement son action.
 */
require_once __DIR__ . '/config/init.php';

$titre = 'Accueil';
require __DIR__ . '/templates/header.php';
?>

<div class="text-center mb-5">
    <h1 class="h2 fw-semibold">Vos documents administratifs, en ligne</h1>
    <p class="text-muted mb-0">
        Attestation de scolarité, attestation de réussite, relevé de notes, convention de stage :
        demandez-les sans vous déplacer et suivez leur traitement.
    </p>
</div>

<div class="row g-4 justify-content-center">
    <div class="col-md-5">
        <div class="card h-100 shadow-sm">
            <div class="card-body d-flex flex-column">
                <h2 class="h5 card-title">Faire une demande</h2>
                <p class="card-text text-muted">
                    Identifiez-vous avec votre email institutionnel, votre N° Apogée et votre CIN,
                    puis choisissez le document.
                </p>
                <a href="<?= url('etudiant/demande.php') ?>" class="btn btn-primary mt-auto">Faire une demande</a>
            </div>
        </div>
    </div>
    <div class="col-md-5">
        <div class="card h-100 shadow-sm">
            <div class="card-body d-flex flex-column">
                <h2 class="h5 card-title">Suivre ma demande</h2>
                <p class="card-text text-muted">
                    Consultez le statut d'une demande avec votre email et votre numéro de suivi,
                    ou déposez une réclamation.
                </p>
                <a href="<?= url('etudiant/suivi.php') ?>" class="btn btn-outline-primary mt-auto">Suivre ma demande</a>
            </div>
        </div>
    </div>
</div>

<p class="text-center mt-5 small">
    <a href="<?= url('admin/login.php') ?>" class="link-secondary">Espace administration</a>
</p>

<?php require __DIR__ . '/templates/footer.php'; ?>
