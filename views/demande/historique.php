<?php
/**
 * Historique des demandes traitées, avec filtres (étape 15 ; maquette 5).
 *
 * Variables : $moi, $types, $statuts, $filtres, $filtreActif, $erreurPeriode, $resultat, $page, $pages
 */

/** Adresse de la même recherche à une autre page */
$adressePage = fn(int $p): string => url('demande/historique') . '?'
    . http_build_query(array_filter($filtres, fn($v) => $v !== '') + ['page' => $p]);

/**
 * Adresse du détail d'une demande (ESCO-41). Le paramètre « historique » garde les filtres
 * et la page en cours : la page de détail s'en sert pour son lien « Retour à l'historique ».
 */
$recherche = http_build_query(array_filter($filtres, fn($v) => $v !== '') + ($page > 1 ? ['page' => $page] : []));
$adresseDetail = fn(string $numero): string => url('demande/detail') . '?'
    . http_build_query(['numero' => $numero, 'historique' => $recherche]);
?>
<div class="mb-4">
    <h1 class="titre-page mb-1">Historique des demandes</h1>
    <p class="text-secondary mb-0">
        Demandes acceptées ou refusées<?= $moi['service'] !== null ? ' par votre service' : '' ?>,
        de la plus récemment traitée à la plus ancienne.
    </p>
</div>

<div class="panneau">
    <!-- Les résultats se mettent à jour pendant la saisie (assets/js/recherche.js).
         Sans JavaScript, le bouton « Filtrer » apparaît et le formulaire fonctionne comme avant. -->
    <form class="filtres" id="filtres" method="get" action="<?= url('demande/historique') ?>" novalidate>
        <div class="filtres-recherche">
            <label for="etudiant" class="form-label">Étudiant</label>
            <div class="champ-icone">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                <input type="search" class="form-control" id="etudiant" name="etudiant" value="<?= e($filtres['etudiant']) ?>"
                       placeholder="Nom, N° Apogée ou email" maxlength="100">
            </div>
        </div>
        <div>
            <label for="type" class="form-label">Document</label>
            <div class="champ-icone">
                <i class="fa-solid fa-file-lines" aria-hidden="true"></i>
                <select class="form-select" id="type" name="type">
                    <option value="">Tous les documents</option>
                    <?php foreach ($types as $code => $libelle): ?>
                        <option value="<?= e($code) ?>"<?= $filtres['type'] === $code ? ' selected' : '' ?>><?= e($libelle) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div>
            <label for="statut" class="form-label">Statut</label>
            <div class="champ-icone">
                <i class="fa-solid fa-circle-half-stroke" aria-hidden="true"></i>
                <select class="form-select" id="statut" name="statut">
                    <option value="">Tous</option>
                    <?php foreach ($statuts as $code => $libelle): ?>
                        <option value="<?= e($code) ?>"<?= $filtres['statut'] === $code ? ' selected' : '' ?>><?= e($libelle) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div>
            <label for="du" class="form-label">Traitée du</label>
            <input type="date" class="form-control<?= $erreurPeriode ? ' is-invalid' : '' ?>" id="du" name="du" value="<?= e($filtres['du']) ?>">
        </div>
        <div>
            <label for="au" class="form-label">au</label>
            <input type="date" class="form-control<?= $erreurPeriode ? ' is-invalid' : '' ?>" id="au" name="au" value="<?= e($filtres['au']) ?>">
        </div>
        <div class="filtres-actions" id="filtres-actions">
            <button type="submit" class="btn btn-primary filtres-envoyer"><i class="fa-solid fa-filter me-2" aria-hidden="true"></i>Filtrer</button>
            <?php if ($filtreActif): ?>
                <a class="btn btn-discret" id="filtres-effacer" href="<?= url('demande/historique') ?>"><i class="fa-solid fa-xmark me-2" aria-hidden="true"></i>Effacer les filtres</a>
            <?php endif; ?>
        </div>
        <div class="filtres-erreur" id="filtres-erreur" role="alert"><?php if ($erreurPeriode): ?><div class="invalid-feedback d-block"><?= e($erreurPeriode) ?></div><?php endif; ?></div>
    </form>

    <p class="small text-secondary mb-3" id="resultats-nombre" role="status">
        <?= $resultat['total'] ?> demande<?= $resultat['total'] > 1 ? 's' : '' ?> traitée<?= $resultat['total'] > 1 ? 's' : '' ?>
        <?= $filtreActif ? ' correspondant aux filtres' : '' ?>
        <?php if ($resultat['lignes']): ?> · cliquez sur une demande pour voir son détail<?php endif; ?>
    </p>

    <div id="resultats">
    <div class="table-responsive tableau">
        <table class="table align-middle mb-0 table-cliquable">
            <thead>
                <tr>
                    <th>N° de suivi</th>
                    <th>Étudiant</th>
                    <th>Document</th>
                    <?php if ($moi['service'] === null): ?><th>Service</th><?php endif; ?>
                    <th>Déposée le</th>
                    <th>Traitée le</th>
                    <th>Statut</th>
                    <th>Traitée par</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$resultat['lignes']): ?>
                <tr>
                    <td colspan="<?= $moi['service'] === null ? 8 : 7 ?>" class="text-center text-secondary py-5">
                        <i class="fa-solid fa-inbox tableau-vide" aria-hidden="true"></i>
                        <?= $filtreActif ? 'Aucune demande traitée ne correspond à ces filtres.' : 'Aucune demande traitée pour le moment.' ?>
                    </td>
                </tr>
            <?php endif; ?>
            <?php foreach ($resultat['lignes'] as $l): ?>
                <tr class="ligne-cliquable">
                    <td class="text-nowrap fw-semibold">
                        <a class="lien-demande stretched-link" href="<?= e($adresseDetail($l['numero_suivi'])) ?>"
                           title="Voir le détail de la demande <?= e($l['numero_suivi']) ?>"><?= e($l['numero_suivi']) ?></a>
                    </td>
                    <td>
                        <?= e($l['etudiant']) ?>
                        <div class="small text-secondary"><?= e((string) $l['numero_apogee']) ?></div>
                    </td>
                    <td><?= e($l['type_document']) ?></td>
                    <?php if ($moi['service'] === null): ?><td class="small"><?= e($l['service']) ?></td><?php endif; ?>
                    <td class="text-nowrap"><?= e(date('d/m/Y', strtotime($l['date_depot']))) ?></td>
                    <td class="text-nowrap"><?= e(date('d/m/Y H:i', strtotime($l['date_decision']))) ?></td>
                    <td>
                        <span class="badge statut statut-<?= $l['statut'] === 'ACCEPTEE' ? 'acceptee' : 'refusee' ?>">
                            <?= e(Demande::LIBELLES_STATUTS[$l['statut']]) ?>
                        </span>
                        <?php if ($l['motif_refus']): ?>
                            <div class="small text-secondary mt-1"><?= e($l['motif_refus']) ?></div>
                        <?php endif; ?>
                        <?php if (!$l['email_envoye']): ?>
                            <div class="small text-danger text-nowrap mt-1"><i class="fa-solid fa-envelope me-1" aria-hidden="true"></i>Email non envoyé</div>
                        <?php endif; ?>
                    </td>
                    <td class="small"><?= e($l['agent'] ?? '—') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pages > 1): ?>
        <nav class="d-flex justify-content-between align-items-center mt-3" aria-label="Pages de l'historique">
            <a class="btn btn-contour btn-sm<?= $page <= 1 ? ' disabled' : '' ?>"
               href="<?= $page > 1 ? e($adressePage($page - 1)) : '#' ?>"<?= $page <= 1 ? ' aria-disabled="true"' : '' ?>><i class="fa-solid fa-chevron-left" aria-hidden="true"></i>Précédente</a>
            <span class="small text-secondary">Page <?= $page ?> sur <?= $pages ?></span>
            <a class="btn btn-contour btn-sm<?= $page >= $pages ? ' disabled' : '' ?>"
               href="<?= $page < $pages ? e($adressePage($page + 1)) : '#' ?>"<?= $page >= $pages ? ' aria-disabled="true"' : '' ?>>Suivante <i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a>
        </nav>
    <?php endif; ?>
    </div>
</div>

<script defer src="<?= url('assets/js/recherche.js') ?>"></script>
