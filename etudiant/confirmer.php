<?php
/**
 * Confirmer une demande (ESCO-9 — étape 5 de la spécification, RG-04).
 *
 * L'étudiant arrive ici en cliquant sur le lien reçu par email :
 *   etudiant/confirmer.php?jeton=<64 caractères>
 * Si le lien est valide, la demande est créée EN_ATTENTE, son numéro de suivi est affiché
 * (et envoyé par email pour qu'il le garde), le PDF est produit, la confirmation est
 * inscrite au journal.
 *
 * Page simple : pas de maquette (cahier des charges, « Maquettes des pages »).
 */
require_once __DIR__ . '/../config/init.php';

$lien    = Lien::trouver((string) ($_GET['jeton'] ?? ''));
$demande = null;
$etat    = 'invalide';   // invalide | expire | deja_utilise | en_attente_rg07 | confirmee

if ($lien === null || $lien->type !== Lien::TYPE_CONFIRMATION) {
    $etat = 'invalide';
} elseif ($lien->utilise) {
    // Deuxième clic sur le même lien : on rappelle simplement le numéro de suivi
    $demande = $lien->getDemande();
    $etat    = 'deja_utilise';
} elseif ($lien->estExpire()) {
    $etat = 'expire';
} else {
    try {
        $demande = $lien->confirmer();
        $etat    = 'confirmee';

        // Le numéro de suivi est aussi envoyé par email ; un échec ne remet pas la demande en cause
        $etudiant = Etudiant::trouver($demande->numeroApogee);
        Mailer::envoyer(
            $etudiant->emailInstitutionnel,
            'Demande enregistrée ' . $demande->numeroSuivi . ' — e-Scolarité',
            Mailer::gabarit('Votre demande est enregistrée',
                '<p>Bonjour ' . e($etudiant->prenom) . ',</p>'
                . '<p>Votre demande <strong>' . e(deDocument($demande->getLibelleDocument())) . '</strong> a bien été envoyée au service. '
                . 'Elle est <strong>en attente</strong> de traitement.</p>'
                . '<p>Votre numéro de suivi : <strong style="font-size:18px;">' . e($demande->numeroSuivi) . '</strong></p>'
                . '<p>Gardez-le : avec votre email, il permet de suivre la demande sur la plateforme '
                . '(« Suivre ma demande »). Vous recevrez un autre email quand le service l’aura traitée.</p>'
            )
        );
    } catch (RuntimeException $erreur) {
        // Lien utilisé entre-temps (double clic), expiré, ou demande déjà en attente pour ce document (RG-07)
        $etat = $erreur->getMessage() === 'RG-07' ? 'en_attente_rg07' : 'invalide';
        if ($etat === 'invalide' && ($demande = $lien->getDemande())) {
            $etat = 'deja_utilise';
        }
    }
}

$titre = 'Confirmer ma demande';
require __DIR__ . '/../templates/header.php';
?>

<div class="row justify-content-center py-lg-4">
    <div class="col-md-10 col-lg-7">
        <div class="carte">
            <?php if (in_array($etat, ['confirmee', 'deja_utilise'], true) && $demande): ?>
                <h1 class="carte-titre">
                    <?= $etat === 'confirmee' ? 'Votre demande est enregistrée' : 'Cette demande est déjà confirmée' ?>
                </h1>
                <p class="carte-texte">
                    Votre demande <strong><?= e(deDocument($demande->getLibelleDocument())) ?></strong> a été envoyée au service.
                    Vous recevrez un email dès qu’elle aura été traitée.
                </p>

                <div class="numero-suivi">
                    <span class="numero-suivi-libelle">Numéro de suivi</span>
                    <span class="numero-suivi-valeur"><?= e($demande->numeroSuivi) ?></span>
                </div>

                <p class="mb-1">
                    Statut :
                    <span class="badge statut statut-<?= e(strtolower(str_replace('_', '-', $demande->statut))) ?>">
                        <?= e(Demande::LIBELLES_STATUTS[$demande->statut] ?? $demande->statut) ?>
                    </span>
                </p>
                <p class="small mb-4" style="color: var(--esco-gris);">
                    Gardez ce numéro<?= $etat === 'confirmee' ? ' (il vous a aussi été envoyé par email)' : '' ?> :
                    avec votre email, il permet de suivre votre demande.
                </p>

                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= url('etudiant/suivi.php') ?>" class="btn btn-primary btn-lg">Suivre ma demande</a>
                    <a href="<?= url('index.php') ?>" class="btn btn-contour btn-lg">Retour à l’accueil</a>
                </div>

            <?php elseif ($etat === 'expire'): ?>
                <h1 class="carte-titre">Ce lien a expiré</h1>
                <p class="carte-texte">
                    Le lien de confirmation n’est valable que <?= e(Parametre::get('DELAI_CONFIRMATION_HEURES', '24')) ?> heures.
                    Votre demande n’a pas été envoyée : refaites-la, puis confirmez-la dans le délai.
                </p>
                <a href="<?= url('etudiant/demande.php') ?>" class="btn btn-primary btn-lg">Refaire la demande</a>

            <?php elseif ($etat === 'en_attente_rg07'): ?>
                <h1 class="carte-titre">Demande déjà en attente</h1>
                <p class="carte-texte">
                    Vous avez déjà une demande en attente pour ce document. Vous pourrez en faire une nouvelle
                    quand elle aura été traitée.
                </p>
                <a href="<?= url('etudiant/suivi.php') ?>" class="btn btn-primary btn-lg">Suivre ma demande</a>

            <?php else: ?>
                <h1 class="carte-titre">Lien non valide</h1>
                <p class="carte-texte">
                    Ce lien de confirmation n’est pas valide. Vérifiez que vous avez copié l’adresse complète
                    reçue par email, ou refaites votre demande.
                </p>
                <a href="<?= url('etudiant/demande.php') ?>" class="btn btn-primary btn-lg">Faire une demande</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../templates/footer.php'; ?>
