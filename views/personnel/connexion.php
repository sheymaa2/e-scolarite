<?php
/**
 * Connexion du personnel (étape 8).
 *
 * Variables : $login, $erreurs, $echec, $info, $csrf
 */
?>
<?php $scene = $echec || $erreurs ? 'echec' : ($info ? 'info' : ''); ?>
<div class="connexion">
    <?php require __DIR__ . '/../partiels/poste-agent.php'; ?>
    <div class="connexion-formulaire">
        <h1 class="carte-titre">Espace administration</h1>
        <p class="carte-texte">Connectez-vous avec votre identifiant et votre mot de passe.</p>

        <?php if ($info): ?>
            <div class="alert alert-success" role="status"><?= e($info) ?></div>
        <?php endif; ?>
        <?php if ($echec): ?>
            <div class="alert alert-danger" role="alert"><?= e($echec) ?></div>
        <?php endif; ?>

        <form action="<?= url('personnel/connexion') ?>" method="post" novalidate>
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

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
            <a href="<?= url('') ?>"><i class="fa-solid fa-arrow-left me-2" aria-hidden="true"></i>Retour à l'espace étudiant</a>
        </p>
    </div>
</div>

<script defer src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"
        integrity="sha384-g4NTh/Iv5PPU4xPyhEWqPcwtNXOvdaDI8LLnyYfyNZOjKJeYQyjzQ9X5275eBjpt" crossorigin="anonymous"></script>
<script defer src="<?= url('assets/js/connexion.js') ?>"></script>
