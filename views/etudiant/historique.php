<?php
/**
 * « Voir toutes mes demandes » : le formulaire, ou la liste si le lien reçu par email est valide (étape 6).
 *
 * Variables : $etudiant, $demandes, $expire, $envoye, $heures, $valeurs, $erreurs, $echec, $csrf
 */

/** Classe Bootstrap d'un champ en erreur, et message sous le champ */
$invalide = fn(string $nom): string => isset($erreurs[$nom]) ? ' is-invalid' : '';
$erreur   = fn(string $nom): string => isset($erreurs[$nom])
    ? '<div class="invalid-feedback d-block">' . e($erreurs[$nom]) . '</div>' : '';
$valeur   = fn(string $nom): string => e($valeurs[$nom] ?? '');
?>
<div class="row justify-content-center py-lg-3">
    <div class="col-lg-10 col-xl-9">
<?php if ($etudiant): ?>
        <div class="carte">
            <h1 class="carte-titre">Vos demandes</h1>
            <p class="carte-texte">
                Bonjour <?= e($etudiant->prenom) ?>, voici toutes vos demandes, de la plus récente à la plus ancienne.
            </p>

            <?php if (!$demandes): ?>
                <p class="mb-4">Vous n’avez encore fait aucune demande.</p>
            <?php else: ?>
                <div class="table-responsive tableau mb-4">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr><th>N° de suivi</th><th>Document</th><th>Statut</th><th>Déposée le</th><th>Traitée le</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($demandes as $d): ?>
                                <tr>
                                    <td class="text-nowrap"><strong><?= e($d['numero_suivi']) ?></strong></td>
                                    <td><?= e($d['type_document']) ?></td>
                                    <td>
                                        <span class="badge statut statut-<?= e(strtolower(str_replace('_', '-', $d['statut']))) ?>">
                                            <?= e(Demande::LIBELLES_STATUTS[$d['statut']] ?? $d['statut']) ?>
                                        </span>
                                        <?php if ($d['statut'] === 'REFUSEE' && !empty($d['motif_refus'])): ?>
                                            <div class="small text-secondary"><?= e($d['motif_refus']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= e(date('d/m/Y', strtotime($d['date_depot']))) ?></td>
                                    <td><?= $d['date_decision'] ? e(date('d/m/Y', strtotime($d['date_decision']))) : '—' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <div class="d-flex flex-wrap gap-2">
                <a href="<?= url('demande/suivre') ?>" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass me-2" aria-hidden="true"></i>Suivre une demande</a>
                <a href="<?= url('') ?>" class="btn btn-contour">Retour à l’accueil</a>
            </div>
        </div>
<?php else: ?>
        <div class="carte">
            <h1 class="carte-titre">Voir toutes mes demandes</h1>
            <p class="carte-texte">
                Saisissez votre email institutionnel, votre N° Apogée et votre CIN. Si ces informations sont correctes,
                vous recevrez par email un lien, valable <?= $heures ?> heures, qui ouvre la liste de vos demandes.
            </p>

            <?php if ($expire): ?>
                <div class="alert alert-warning" role="alert">Ce lien n’est plus valide. Demandez-en un nouveau ci-dessous.</div>
            <?php endif; ?>
            <?php if ($envoye): ?>
                <div class="alert alert-success" role="status"><?= e($envoye) ?></div>
            <?php endif; ?>
            <?php if ($echec): ?>
                <div class="alert alert-danger" role="alert"><?= e($echec) ?></div>
            <?php endif; ?>

            <form action="<?= url('etudiant/historique') ?>" method="post" novalidate>
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <div class="row g-3">
                    <div class="col-12">
                        <label for="email" class="form-label">Email institutionnel</label>
                        <input type="email" class="form-control<?= $invalide('email') ?>" id="email" name="email"
                               value="<?= $valeur('email') ?>" placeholder="prenom.nom@etu.uae.ac.ma"
                               autocomplete="email" maxlength="150" required>
                        <?= $erreur('email') ?>
                    </div>
                    <div class="col-sm-6">
                        <label for="numero_apogee" class="form-label">N° Apogée</label>
                        <input type="text" class="form-control<?= $invalide('numero_apogee') ?>" id="numero_apogee"
                               name="numero_apogee" value="<?= $valeur('numero_apogee') ?>" placeholder="Ex. 22000101"
                               inputmode="numeric" maxlength="12" required>
                        <?= $erreur('numero_apogee') ?>
                    </div>
                    <div class="col-sm-6">
                        <label for="cin" class="form-label">CIN</label>
                        <input type="text" class="form-control<?= $invalide('cin') ?>" id="cin" name="cin"
                               value="<?= $valeur('cin') ?>" placeholder="Ex. ZT123456" maxlength="20"
                               autocapitalize="characters" required>
                        <?= $erreur('cin') ?>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <button type="submit" class="btn btn-primary">Recevoir le lien</button>
                    <a href="<?= url('demande/suivre') ?>" class="btn btn-contour">Retour au suivi</a>
                </div>
            </form>
        </div>
<?php endif; ?>
    </div>
</div>
