<?php
/**
 * Résultat du clic sur le lien de confirmation (étape 5, RG-04).
 *
 * Variables : $etat (invalide, expire, deja_utilise, en_attente_rg07, confirmee), $demande
 */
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
                    <a href="<?= url('demande/suivre') ?>" class="btn btn-primary btn-lg">Suivre ma demande</a>
                    <a href="<?= url('') ?>" class="btn btn-contour btn-lg">Retour à l’accueil</a>
                </div>

            <?php elseif ($etat === 'expire'): ?>
                <h1 class="carte-titre">Ce lien a expiré</h1>
                <p class="carte-texte">
                    Le lien de confirmation n’est valable que <?= e(Parametre::get('DELAI_CONFIRMATION_HEURES', '24')) ?> heures.
                    Votre demande n’a pas été envoyée : refaites-la, puis confirmez-la dans le délai.
                </p>
                <a href="<?= url('demande/creer') ?>" class="btn btn-primary btn-lg">Refaire la demande</a>

            <?php elseif ($etat === 'en_attente_rg07'): ?>
                <h1 class="carte-titre">Demande déjà en attente</h1>
                <p class="carte-texte">
                    Vous avez déjà une demande en attente pour ce document. Vous pourrez en faire une nouvelle
                    quand elle aura été traitée.
                </p>
                <a href="<?= url('demande/suivre') ?>" class="btn btn-primary btn-lg">Suivre ma demande</a>

            <?php else: ?>
                <h1 class="carte-titre">Lien non valide</h1>
                <p class="carte-texte">
                    Ce lien de confirmation n’est pas valide. Vérifiez que vous avez copié l’adresse complète
                    reçue par email, ou refaites votre demande.
                </p>
                <a href="<?= url('demande/creer') ?>" class="btn btn-primary btn-lg">Faire une demande</a>
            <?php endif; ?>
        </div>
    </div>
</div>
