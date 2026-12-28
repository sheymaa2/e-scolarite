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

<?php $scene = $echec || $erreurs ? 'echec' : ($info ? 'info' : ''); ?>
<div class="connexion">
    <?php require __DIR__ . '/../templates/poste-agent.php'; ?>
    <div class="connexion-formulaire">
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

        <p class="small mt-4 mb-1" style="color: var(--esco-gris);">
            Mot de passe oublié ? Adressez-vous au service informatique de l'école.
        </p>
        <p class="small mb-0">
            <a href="<?= url('index.php') ?>"><i class="fa-solid fa-arrow-left me-2" aria-hidden="true"></i>Retour à l'espace étudiant</a>
        </p>
    </div>
</div>

<script defer src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"
        integrity="sha384-g4NTh/Iv5PPU4xPyhEWqPcwtNXOvdaDI8LLnyYfyNZOjKJeYQyjzQ9X5275eBjpt" crossorigin="anonymous"></script>
<script defer src="<?= url('assets/js/connexion.js') ?>"></script>

<?php require __DIR__ . '/../templates/footer.php'; ?>
