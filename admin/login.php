<?php
/**
 * Connexion du personnel (ESCO-13 — étape 8 de la spécification, séquence « Connexion du personnel »).
 * Agents des deux services et administrateur se connectent ici avec leur login et mot de passe ;
 * le profil détermine l'espace ouvert.
 */
require_once __DIR__ . '/../config/init.php';

// Déjà connecté : directement vers son espace
if ($moi = Personnel::courant()) {
    Personnel::rediriger(Personnel::pageAccueil($moi));
}

// Jeton anti-CSRF (section 15 de la spécification)
if (empty($_SESSION['csrf_connexion'])) {
    $_SESSION['csrf_connexion'] = bin2hex(random_bytes(32));
}

$info = $_SESSION['info_connexion'] ?? null;   // ex. « Vous avez été déconnecté. »
unset($_SESSION['info_connexion']);

$login   = '';
$erreurs = [];      // erreurs par champ, affichées sous le champ
$echec   = null;    // message général en cas d'identifiants incorrects

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login       = trim($_POST['login'] ?? '');
    $motDePasse  = $_POST['mot_de_passe'] ?? '';
    $jetonValide = hash_equals($_SESSION['csrf_connexion'], (string) ($_POST['csrf'] ?? ''));

    if (!$jetonValide) {
        $echec = 'La page a expiré. Réessayez.';
    } else {
        if ($login === '') {
            $erreurs['login'] = 'Ce champ est obligatoire.';
        }
        if ($motDePasse === '') {
            $erreurs['mot_de_passe'] = 'Ce champ est obligatoire.';
        }
        if (!$erreurs && Personnel::seConnecter($login, $motDePasse, $message)) {
            Personnel::rediriger(Personnel::pageAccueil(Personnel::courant()));
        }
        if (!$erreurs) {
            $echec = $message;   // l'identifiant reste affiché, le mot de passe est effacé (RG-02)
        }
    }
}

$titre = 'Connexion';
require __DIR__ . '/../templates/header.php';
?>

<div class="row justify-content-center py-lg-4">
    <div class="col-md-8 col-lg-5">
        <div class="carte">
            <div class="carte-icone">
                <svg class="icone" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            </div>
            <h1 class="carte-titre">Espace administration</h1>
            <p class="carte-texte">Connectez-vous avec votre identifiant et votre mot de passe.</p>

            <?php if ($info): ?>
                <div class="alert alert-success" role="status"><?= e($info) ?></div>
            <?php endif; ?>
            <?php if ($echec): ?>
                <div class="alert alert-danger" role="alert"><?= e($echec) ?></div>
            <?php endif; ?>

            <form action="<?= url('admin/login.php') ?>" method="post" novalidate>
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_connexion']) ?>">

                <div class="mb-3">
                    <label for="login" class="form-label">Identifiant</label>
                    <input type="text" class="form-control<?= isset($erreurs['login']) || $echec ? ' is-invalid' : '' ?>"
                           id="login" name="login" value="<?= e($login) ?>"
                           autocomplete="username" autofocus required>
                    <?php if (isset($erreurs['login'])): ?>
                        <div class="invalid-feedback"><?= e($erreurs['login']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="mb-4">
                    <label for="mot_de_passe" class="form-label">Mot de passe</label>
                    <input type="password" class="form-control<?= isset($erreurs['mot_de_passe']) || $echec ? ' is-invalid' : '' ?>"
                           id="mot_de_passe" name="mot_de_passe"
                           autocomplete="current-password" required>
                    <?php if (isset($erreurs['mot_de_passe'])): ?>
                        <div class="invalid-feedback"><?= e($erreurs['mot_de_passe']) ?></div>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn btn-primary btn-lg w-100">Se connecter</button>
            </form>

            <p class="text-center small mt-4 mb-1" style="color: var(--esco-gris);">
                Mot de passe oublié ? Adressez-vous au service informatique de l'école.
            </p>
            <p class="text-center small mb-0">
                <a href="<?= url('index.php') ?>">← Retour à l'espace étudiant</a>
            </p>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../templates/footer.php'; ?>
