<?php
/**
 * Déposer une réclamation (ESCO-12 — étape 7, RG-13 à RG-15 ; maquette 2).
 * L'étudiant arrive depuis « Suivre ma demande » : suivi.php garde en session son email et le
 * numéro de suivi ; ils sont revérifiés ici à chaque affichage.
 */
require_once __DIR__ . '/../config/init.php';

$acces    = $_SESSION['suivi'] ?? null;
$demande  = null;
$etudiant = null;
if ($acces && Etudiant::suivreDemande($acces['email'], $acces['numero']) !== null) {
    $demande  = Demande::trouver($acces['numero']);
    $etudiant = $demande ? Etudiant::trouver($demande->numeroApogee) : null;
}
if (!$demande || !$etudiant) {
    header('Location: ' . url('etudiant/suivi.php'));
    exit;
}

// Jeton anti-CSRF (section 15 de la spécification)
if (empty($_SESSION['csrf_reclamation'])) {
    $_SESSION['csrf_reclamation'] = bin2hex(random_bytes(32));
}

$raison  = $demande->motifReclamationImpossible();   // null = réclamation possible
$erreurs = [];
$echec   = null;
$objet   = '';
$message = '';

if ($raison === null && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $objet   = trim((string) ($_POST['objet'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));

    if (!hash_equals($_SESSION['csrf_reclamation'], (string) ($_POST['csrf'] ?? ''))) {
        $echec = 'La page a expiré. Réessayez.';
    } else {
        if ($objet === '') {
            $erreurs['objet'] = 'Veuillez saisir l’objet de votre réclamation.';
        } elseif (mb_strlen($objet) > 100) {
            $erreurs['objet'] = 'L’objet ne doit pas dépasser 100 caractères.';
        }
        if ($message === '') {
            $erreurs['message'] = 'Veuillez saisir votre message.';
        } elseif (mb_strlen($message) > 1000) {
            $erreurs['message'] = 'Le message ne doit pas dépasser 1000 caractères.';
        }

        if (!$erreurs) {
            try {
                $reclamation = $etudiant->deposerReclamation($demande, $objet, $message);
                $_SESSION['succes_reclamation'] = 'Votre réclamation a été envoyée. Son numéro est ' . $reclamation->numero . '.';
                header('Location: ' . url('etudiant/suivi.php'));   // évite un second envoi en rechargeant
                exit;
            } catch (RuntimeException $erreur) {
                $echec  = $erreur->getMessage();
                $raison = $demande->motifReclamationImpossible();
            }
        }
    }
}

$classeStatut = 'statut-' . str_replace('_', '-', strtolower($demande->statut));

$titre = 'Déposer une réclamation';
require __DIR__ . '/../templates/header.php';
?>

<div class="row justify-content-center py-lg-3">
    <div class="col-lg-9 col-xl-8">
        <div class="carte">
            <h1 class="carte-titre">Déposer une réclamation</h1>
            <p class="carte-texte">
                Votre réclamation est transmise au service concerné, qui vous répond par email.
            </p>

            <div class="p-3 rounded mb-4" style="background: var(--esco-doux);">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-secondary small">Demande</div>
                        <strong><?= e($demande->numeroSuivi) ?></strong> · <?= e($demande->getLibelleDocument()) ?>
                    </div>
                    <span class="badge statut <?= $classeStatut ?>"><?= e(Demande::LIBELLES_STATUTS[$demande->statut] ?? $demande->statut) ?></span>
                </div>
            </div>

            <?php if ($echec): ?>
                <div class="alert alert-danger" role="alert"><?= e($echec) ?></div>
            <?php endif; ?>

            <?php if ($raison !== null): ?>
                <div class="alert alert-info" role="status"><?= e($raison) ?></div>
                <a href="<?= url('etudiant/suivi.php') ?>" class="btn btn-contour">Retour au suivi</a>
            <?php else: ?>
                <form action="<?= url('etudiant/reclamation.php') ?>" method="post" novalidate>
                    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_reclamation']) ?>">

                    <div class="mb-3">
                        <label for="objet" class="form-label">Objet</label>
                        <input type="text" class="form-control<?= isset($erreurs['objet']) ? ' is-invalid' : '' ?>"
                               id="objet" name="objet" value="<?= e($objet) ?>" maxlength="100" required>
                        <?php if (isset($erreurs['objet'])): ?>
                            <div class="invalid-feedback d-block"><?= e($erreurs['objet']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="message" class="form-label">Message</label>
                        <textarea class="form-control<?= isset($erreurs['message']) ? ' is-invalid' : '' ?>"
                                  id="message" name="message" rows="5" maxlength="1000"
                                  placeholder="Décrivez votre réclamation" required><?= e($message) ?></textarea>
                        <?php if (isset($erreurs['message'])): ?>
                            <div class="invalid-feedback d-block"><?= e($erreurs['message']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Envoyer</button>
                        <a href="<?= url('etudiant/suivi.php') ?>" class="btn btn-contour">Annuler</a>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../templates/footer.php'; ?>