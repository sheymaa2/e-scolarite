<?php
/**
 * Historique des demandes traitées (ESCO-18 — étape 15 de la spécification ; maquette 5 ; test T13).
 *
 * Tableau des demandes acceptées ou refusées, de la plus récemment traitée à la plus ancienne,
 * avec filtres : type de document, statut, période de la décision, étudiant.
 * Un agent ne voit que les documents de son service (RG-16) ; l'administrateur voit tout.
 * Lecture seule : aucune action sur les demandes depuis cette page.
 * Un clic sur une demande ouvre son détail ; la page de détail propose de revenir
 * à l'historique avec les mêmes filtres (ESCO-41).
 *
 * Les filtres passent dans l'adresse (GET) : une recherche peut être rechargée ou partagée.
 */
require_once __DIR__ . '/../config/init.php';

$moi = Personnel::exigerConnexion();   // agents et administrateur

const PAR_PAGE = 20;

// Types de documents proposés : ceux du service de l'agent, ou les 4 pour l'administrateur
$types = [];
foreach (array_keys(Demande::CLASSES) as $code) {
    $type = TypeDocument::trouver($code);
    if ($type && ($moi['service'] === null || $type->codeService === $moi['service'])) {
        $types[$code] = $type->libelle;
    }
}
$statuts = ['ACCEPTEE' => 'Acceptée', 'REFUSEE' => 'Refusée'];

/** Valeur d'un filtre de l'adresse, sans espaces autour */
$lire = fn(string $nom): string => is_string($_GET[$nom] ?? null) ? trim($_GET[$nom]) : '';

/** Vérifie une date AAAA-MM-JJ */
$dateValide = function (string $date): bool {
    $d = DateTime::createFromFormat('!Y-m-d', $date);
    return $d !== false && $d->format('Y-m-d') === $date;
};

// Filtres : une valeur inconnue est simplement ignorée
$filtres = [
    'type'     => isset($types[$lire('type')]) ? $lire('type') : '',
    'statut'   => isset($statuts[$lire('statut')]) ? $lire('statut') : '',
    'du'       => $dateValide($lire('du')) ? $lire('du') : '',
    'au'       => $dateValide($lire('au')) ? $lire('au') : '',
    'etudiant' => mb_substr($lire('etudiant'), 0, 100),
];
$erreurPeriode = null;
if ($filtres['du'] !== '' && $filtres['au'] !== '' && $filtres['du'] > $filtres['au']) {
    $erreurPeriode = 'La date de début doit précéder la date de fin.';
}
$filtreActif = array_filter($filtres, fn($v) => $v !== '') !== [];

$page = max(1, (int) ($_GET['page'] ?? 1));
$resultat = $erreurPeriode
    ? ['lignes' => [], 'total' => 0]
    : Demande::historique($filtres, $moi['service'], $page, PAR_PAGE);
$pages = max(1, (int) ceil($resultat['total'] / PAR_PAGE));
if ($page > $pages) {
    $page = $pages;
    $resultat = Demande::historique($filtres, $moi['service'], $page, PAR_PAGE);
}

/** Adresse de la même recherche à une autre page */
$adressePage = fn(int $p): string => url('admin/historique.php') . '?'
    . http_build_query(array_filter($filtres, fn($v) => $v !== '') + ['page' => $p]);

/**
 * Adresse du détail d'une demande (ESCO-41). Le paramètre « historique » garde les filtres
 * et la page en cours : la page de détail s'en sert pour son lien « Retour à l'historique ».
 */
$recherche = http_build_query(array_filter($filtres, fn($v) => $v !== '') + ($page > 1 ? ['page' => $page] : []));
$adresseDetail = fn(string $numero): string => url('admin/demande.php') . '?'
    . http_build_query(['numero' => $numero, 'historique' => $recherche]);

$titre  = 'Historique';
$espace = 'admin';
require __DIR__ . '/../templates/header.php';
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
    <form class="filtres" id="filtres" method="get" action="<?= url('admin/historique.php') ?>" novalidate>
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
                <a class="btn btn-discret" id="filtres-effacer" href="<?= url('admin/historique.php') ?>"><i class="fa-solid fa-xmark me-2" aria-hidden="true"></i>Effacer les filtres</a>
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

<?php require __DIR__ . '/../templates/footer.php'; ?>
