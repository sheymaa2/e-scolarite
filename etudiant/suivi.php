<?php
require_once __DIR__ . '/../config/init.php';

$titre   = 'Suivre ma demande';
$email   = '';
$numero  = '';
$erreurs = [];
$neutre  = null;
$demande = null;

$succes = $_SESSION['succes_reclamation'] ?? null;   // message laissé par reclamation.php
unset($_SESSION['succes_reclamation']);

$statuts = [
    'EN_ATTENTE' => ['En attente', 'statut-en-attente'],
    'ACCEPTEE'   => ['Acceptée',   'statut-acceptee'],
    'REFUSEE'    => ['Refusée',    'statut-refusee'],
];

// Jeton anti-CSRF (section 15 de la spécification)
if (empty($_SESSION['csrf_suivi'])) {
    $_SESSION['csrf_suivi'] = bin2hex(random_bytes(32));
}

// Retour après une réclamation : on réaffiche la demande, sans ressaisie
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $succes && !empty($_SESSION['suivi'])) {
    $email   = $_SESSION['suivi']['email'];
    $numero  = $_SESSION['suivi']['numero'];
    $demande = Etudiant::suivreDemande($email, $numero);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_suivi'], (string) ($_POST['csrf'] ?? ''))) {
        $neutre = 'La page a expiré. Réessayez.';
    } else {
        $email  = trim($_POST['email'] ?? '');
        $numero = strtoupper(trim($_POST['numero_suivi'] ?? ''));

        if ($email === '')  { $erreurs['email']  = 'Veuillez saisir votre adresse email.'; }
        if ($numero === '') { $erreurs['numero'] = 'Veuillez saisir votre numéro de suivi.'; }

        if (!$erreurs) {
            $demande = Etudiant::suivreDemande($email, $numero);
            if ($demande === null) {
                unset($_SESSION['suivi']);
                $neutre = 'Aucune demande ne correspond à ces informations.';   // RG-02
            }
        }
    }
}

// Bouton « Réclamer » : actif ou grisé avec son message (RG-13, RG-15)
$raison  = null;
$ouverte = null;
if ($demande) {
    $_SESSION['suivi'] = ['email' => $email, 'numero' => $demande['numero_suivi']];
    $objetDemande = Demande::trouver($demande['numero_suivi']);
    $raison  = $objetDemande
        ? $objetDemande->motifReclamationImpossible()
        : 'Une réclamation n’est pas possible sur cette demande.';
    $ouverte = Reclamation::ouverteDeLaDemande($demande['numero_suivi']);
}

require __DIR__ . '/../templates/header.php';
?>

<h1 class="h2 fw-bold">Suivre ma demande</h1>
<p class="text-secondary">Saisissez votre email et le numéro de suivi reçu par email pour voir l'état de votre demande.</p>

<?php if ($succes): ?>
    <div class="alert alert-success" role="status"><?= e($succes) ?></div>
<?php endif; ?>

<section class="carte mb-4">
    <form method="post" novalidate>
        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_suivi']) ?>">
        <div class="row g-3">
            <div class="col-md-6">
                <label for="email" class="form-label">Adresse email</label>
                <input type="email" id="email" name="email" value="<?= e($email) ?>"
                       class="form-control<?= isset($erreurs['email']) ? ' is-invalid' : '' ?>"
                       placeholder="prenom.nom@etu.uae.ac.ma">
                <?php if (isset($erreurs['email'])): ?>
                    <div class="invalid-feedback"><?= e($erreurs['email']) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-6">
                <label for="numero_suivi" class="form-label">Numéro de suivi</label>
                <input type="text" id="numero_suivi" name="numero_suivi" value="<?= e($numero) ?>"
                       class="form-control<?= isset($erreurs['numero']) ? ' is-invalid' : '' ?>"
                       placeholder="Ex. DEM-2026-0042-K7Q">
                <?php if (isset($erreurs['numero'])): ?>
                    <div class="invalid-feedback"><?= e($erreurs['numero']) ?></div>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($neutre): ?>
            <div class="text-danger small mt-3"><?= e($neutre) ?></div>
        <?php endif; ?>
               <button type="submit" class="btn btn-primary mt-3">Suivre ma demande</button>
               <a href="<?= url('etudiant/historique.php') ?>" class="btn btn-contour mt-3 ms-2">Voir toutes mes demandes</a>
    </form>
</section>

<?php if ($demande): ?>
    <?php [$libelle, $classe] = $statuts[$demande['statut']]; ?>
    <section class="carte">
        <div class="d-flex justify-content-between align-items-start mb-3">
            <h2 class="carte-titre mb-0">Demande <?= e($demande['numero_suivi']) ?></h2>
            <span class="badge statut <?= $classe ?>"><?= e($libelle) ?></span>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-md-4"><div class="text-secondary small">Document</div><strong><?= e($demande['type_document']) ?></strong></div>
            <div class="col-md-4"><div class="text-secondary small">Service</div><strong><?= e($demande['service']) ?></strong></div>
            <div class="col-md-4"><div class="text-secondary small">Date de la demande</div><strong><?= e(date('d/m/Y', strtotime($demande['date_depot']))) ?></strong></div>
        </div>

        <?php if ($demande['statut'] === 'REFUSEE'): ?>
            <div class="p-3 rounded" style="background: var(--esco-doux);">
                <div class="text-secondary small">Motif du refus</div>
                <strong><?= e($demande['motif_refus']) ?></strong>
                <?php if (!empty($demande['message_refus'])): ?>
                    <div class="mt-1"><?= e($demande['message_refus']) ?></div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($ouverte): ?>
            <div class="p-3 rounded mt-3" style="background: var(--esco-doux);">
                <div class="text-secondary small">Votre réclamation · <?= e(date('d/m/Y', strtotime($ouverte->dateDepot))) ?></div>
                <strong><?= e($ouverte->objet) ?></strong>
                <span class="badge statut statut-ouverte ms-2">Ouverte</span>
            </div>
        <?php endif; ?>

        <div class="d-flex align-items-center gap-3 mt-3">
            <?php if ($raison === null): ?>
                <a class="btn btn-primary" href="<?= url('etudiant/reclamation.php') ?>">Réclamer</a>
            <?php else: ?>
                <button type="button" class="btn btn-primary" disabled>Réclamer</button>
                <span class="text-secondary small"><?= e($raison) ?></span>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/../templates/footer.php'; ?>