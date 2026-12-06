<?php
require_once __DIR__ . '/../config/init.php';

$titre   = 'Suivre ma demande';
$email   = '';
$numero  = '';
$erreurs = [];
$neutre  = null;
$demande = null;

$statuts = [
    'EN_ATTENTE' => ['En attente', 'statut-en-attente'],
    'ACCEPTEE'   => ['Acceptée',   'statut-acceptee'],
    'REFUSEE'    => ['Refusée',    'statut-refusee'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email  = trim($_POST['email'] ?? '');
    $numero = strtoupper(trim($_POST['numero_suivi'] ?? ''));

    if ($email === '')  { $erreurs['email']  = 'Veuillez saisir votre adresse email.'; }
    if ($numero === '') { $erreurs['numero'] = 'Veuillez saisir votre numéro de suivi.'; }

    if (!$erreurs) {
        $demande = Etudiant::suivreDemande($email, $numero);
        if ($demande === null) {
            $neutre = 'Aucune demande ne correspond à ces informations.';
        }
    }
}

require __DIR__ . '/../templates/header.php';
?>

<h1 class="h2 fw-bold">Suivre ma demande</h1>
<p class="text-secondary">Saisissez votre email et le numéro de suivi reçu par email pour voir l'état de votre demande.</p>

<section class="carte mb-4">
    <form method="post" novalidate>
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
        <?php?>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/../templates/footer.php'; ?>