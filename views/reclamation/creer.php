<?php
/**
 * Déposer une réclamation (étape 7 ; maquette 2).
 *
 * Variables : $demande, $raison, $objet, $message, $erreurs, $echec, $csrf
 */

$classeStatut = 'statut-' . str_replace('_', '-', strtolower($demande->statut));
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
                <a href="<?= url('demande/suivre') ?>" class="btn btn-contour">Retour au suivi</a>
            <?php else: ?>
                <form action="<?= url('reclamation/creer') ?>" method="post" novalidate>
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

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
                        <a href="<?= url('demande/suivre') ?>" class="btn btn-contour">Annuler</a>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
