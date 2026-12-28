<?php
/**
 * Tableau de bord (ESCO-17 — étapes 13 et 14 de la spécification ; maquette 3 ; test T14).
 *
 * Administrateur : activité de tous les services (étape 14).
 * Agent : activité de son seul service (étape 13, RG-16).
 *
 * Contenu :
 *   1. nombre de demandes Acceptées, Refusées et En attente (dont en retard) ;
 *   2. demandes en retard et réclamations ouvertes ;
 *   3. répartition par type de document et par service.
 * Un clic sur un indicateur ouvre la liste correspondante ; un clic sur une demande en retard ou
 * une réclamation ouverte ouvre son détail (ESCO-40). Lecture seule.
 */
require_once __DIR__ . '/../config/init.php';

$moi     = Personnel::exigerConnexion();   // agents et administrateur
$service = $moi['service'];                // null pour l'administrateur = tous les services
$estAdministrateur = $moi['profil'] === Personnel::PROFIL_ADMIN;

// Tous les chiffres viennent de Statistiques
[
    'totaux'       => $totaux,
    'types'        => $types,
    'services'     => $services,
    'enRetard'     => $enRetard,
    'reclamations' => $reclamations,
    'delaiRetard'  => $delaiRetard,
] = Statistiques::calculer($service);

// ---------- Listes ouvertes par un clic ----------
// Les listes « en retard » et « réclamations » de l'administrateur sont sur la page Relances ;
// celles de l'agent sur ses pages Demandes et Réclamations.
$listes = [
    'acceptees'    => url('admin/historique.php') . '?statut=ACCEPTEE',
    'refusees'     => url('admin/historique.php') . '?statut=REFUSEE',
    'en_attente'   => url('admin/demandes.php'),
    'en_retard'    => url($estAdministrateur ? 'admin/relances.php' : 'admin/demandes.php'),
    'reclamations' => url($estAdministrateur ? 'admin/relances.php' : 'admin/reclamations.php'),
];

// ---------- Détail ouvert par un clic sur une ligne (ESCO-40) ----------
$adresseDemande = fn(string $numero): string => url('admin/demande.php') . '?numero=' . urlencode($numero) . '&depuis=dashboard';
// L'agent ouvre la réclamation, avec la demande liée et sa zone de réponse. L'administrateur
// ne répond pas aux réclamations (RG-18) : il ouvre la demande concernée.
$adresseReclamation = fn(array $r): string => $estAdministrateur
    ? $adresseDemande($r['numero_suivi'])
    : url('admin/reclamations.php') . '?numero=' . urlencode($r['numero']);

/** Part d'un nombre dans le total, en pourcentage arrondi */
$part = fn(int $nombre, int $total): int => $total > 0 ? (int) round(100 * $nombre / $total) : 0;

/** « 1 demande », « 3 demandes » */
$pluriel = fn(int $n, string $mot): string => $n . ' ' . $mot . ($n > 1 ? 's' : '');

/** Initiales d'un étudiant : « Sara Alami » donne « SA » */
$initiales = function (string $nom): string {
    $mots = array_slice(preg_split('/\s+/', trim($nom)), 0, 2);
    return mb_strtoupper(implode('', array_map(fn($mot) => mb_substr($mot, 0, 1), $mots)));
};

// Icône de chaque statut, la même que sur les étiquettes des autres pages
$icones = ['acceptees' => 'circle-check', 'en_attente' => 'clock', 'refusees' => 'circle-xmark'];

// Les trois statuts, toujours dans cet ordre et avec la même couleur dans toute la page
$statuts = ['acceptees' => 'Acceptées', 'en_attente' => 'En attente', 'refusees' => 'Refusées'];

/** Légende des couleurs */
$legende = function () use ($statuts): string {
    $html = '<div class="legende-statuts">';
    foreach ($statuts as $cle => $libelle) {
        $html .= '<span><i class="point plein-' . $cle . '"></i>' . $libelle . '</span>';
    }
    return $html . '</div>';
};

/** Les trois nombres d'un document ou d'un service, avec leur point de couleur */
$nombres = function (array $chiffres) use ($statuts): string {
    $html = '<p>';
    foreach ($statuts as $cle => $libelle) {
        $html .= '<span class="nombre" title="' . $libelle . '"><i class="point plein-' . $cle . '"></i>'
            . '<span class="visually-hidden">' . $libelle . ' : </span>' . (int) $chiffres[$cle] . '</span> ';
    }
    return $html . '</p>';
};

/** Graduations entières de 0 jusqu'au-dessus de la plus grande valeur (4 ou 5 au plus) */
$graduations = function (array $valeurs): array {
    $max = max([1, ...$valeurs]);
    $pas = (int) ceil($max / 4);
    return range(0, $pas * (int) ceil($max / $pas), $pas);
};

/** Axe vertical d'un graphique : une ligne et un nombre par graduation */
$axe = function (array $graduations): string {
    $html = '<div class="graphique-axe" aria-hidden="true">';
    foreach ($graduations as $valeur) {
        $html .= '<i style="bottom:' . 100 * $valeur / end($graduations) . '%"><span>' . $valeur . '</span></i>';
    }
    return $html . '</div>';
};

/** Demi-cercle du total : un trait par statut, de longueur proportionnelle au nombre de demandes */
$demiCercle = function (array $totaux) use ($statuts): string {
    $total    = (int) $totaux['total'];
    $trace    = 'M14 100A86 86 0 0 1 186 100';            // demi-cercle de rayon 86
    $longueur = M_PI * 86;
    $presents = array_filter(array_keys($statuts), fn($cle) => $totaux[$cle] > 0);
    $espace   = count($presents) > 1 ? 3 : 0;             // petit vide entre deux statuts
    $debut    = 0;
    $traits   = $total === 0 ? '<path class="trait-vide" d="' . $trace . '"/>' : '';
    foreach ($presents as $cle) {
        $part    = $longueur * $totaux[$cle] / $total;
        // Pointillé : rien jusqu'au début du statut, puis un trait de la bonne longueur
        $traits .= '<path class="trait-' . $cle . '" d="' . $trace . '" stroke-dasharray="0 '
            . round($debut + $espace / 2, 2) . ' ' . round($part - $espace, 2) . ' 999"'
            . ' data-bulle="' . $statuts[$cle] . ' : ' . (int) $totaux[$cle] . '"/>';
        $debut  += $part;
    }
    $mot = $total > 1 ? 'demandes' : 'demande';
    return '<svg class="demi-cercle" viewBox="0 0 200 106" role="img" aria-label="' . $total . ' ' . $mot . ' au total">'
        . $traits
        . '<text x="100" y="80" class="demi-cercle-nombre">' . $total . '</text>'
        . '<text x="100" y="99" class="demi-cercle-texte">' . $mot . ' au total</text></svg>';
};

$graduationsTypes    = $graduations(array_column($types, 'total'));
$graduationsServices = $graduations(array_column($services, 'total'));

// Le document le plus demandé est mis en avant au chargement
$totauxTypes = array_column($types, 'total');
$plusDemande = $totauxTypes && max($totauxTypes) > 0 ? array_search(max($totauxTypes), $totauxTypes) : null;

$titre  = 'Dashboard';
$espace = 'admin';
require __DIR__ . '/../templates/header.php';
?>

<div class="tdb">
<div class="tdb-titre">
    <h1>Dashboard</h1>
    <p>
        <?= $service === null ? 'Activité de tous les services' : 'Activité de votre service' ?>
        · Situation au <?= date('d/m/Y à H:i') ?>
    </p>
</div>

<div class="tdb-grille">
    <div class="tdb-colonne">

        <!-- 1. Les trois chiffres : toute la carte ouvre la liste -->
        <div class="cartes-statut">
            <?php foreach ($statuts as $cle => $libelle): ?>
                <?php $pourcentage = $part($totaux[$cle], $totaux['total']); ?>
                <a class="carte-statut fond-<?= $cle ?>" href="<?= e($listes[$cle]) ?>">
                    <span class="carte-statut-haut">
                        <span><i class="fa-solid fa-<?= $icones[$cle] ?> me-2 icone-<?= $cle ?>" aria-hidden="true"></i><?= $libelle ?></span>
                        <span class="dixiemes" aria-hidden="true">
                            <?php for ($i = 1; $i <= 10; $i++): ?><i class="plein-<?= $cle ?><?= $i <= round($pourcentage / 10) ? ' allume' : '' ?>"></i><?php endfor; ?>
                        </span>
                    </span>
                    <span class="carte-statut-nombre"><?= $totaux[$cle] ?></span>
                    <span class="etiquettes">
                        <span class="etiquette"><?= $pourcentage ?> %<span class="visually-hidden"> des demandes</span></span>
                        <?php if ($cle === 'en_attente' && $enRetard): ?>
                            <span class="etiquette retard">dont <?= count($enRetard) ?> en retard</span>
                        <?php endif; ?>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- 2. Répartition par type de document -->
        <section class="panneau">
            <header>
                <h2><i class="fa-solid fa-file-lines me-2 icone-titre" aria-hidden="true"></i>Répartition par type de document</h2>
                <?= $legende() ?>
            </header>
            <div class="graphique">
                <div class="graphique-zone">
                    <?= $axe($graduationsTypes) ?>
                    <div class="graphique-colonnes" id="colonnes-types">
                        <?php foreach ($types as $i => $t): ?>
                            <div class="colonne<?= $i === $plusDemande ? ' choisie' : '' ?>">
                                <span class="colonne-valeur"><?= (int) $t['total'] ?><span class="colonne-mot"> <?= $t['total'] > 1 ? 'demandes' : 'demande' ?></span></span>
                                <div class="colonne-barre" style="height:<?= 100 * $t['total'] / end($graduationsTypes) ?>%"></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="graphique-noms">
                    <?php foreach ($types as $t): ?>
                        <div>
                            <strong><?= e($t['libelle']) ?></strong>
                            <?= $nombres($t) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- 3. Demandes en retard -->
        <section class="panneau">
            <header>
                <h2><i class="fa-solid fa-triangle-exclamation me-2 icone-titre" aria-hidden="true"></i>Demandes en retard <span><?= count($enRetard) ?></span></h2>
                <a href="<?= e($listes['en_retard']) ?>">Voir tout</a>
            </header>
            <?php if (!$enRetard): ?>
                <p class="panneau-vide">Aucune demande en retard.</p>
            <?php else: ?>
                <table class="table-retards table-cliquable">
                    <thead>
                        <tr>
                            <th>Étudiant</th>
                            <th>Demande</th>
                            <th>Document</th>
                            <th>Déposée le</th>
                            <th>En attente depuis</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($enRetard as $d): ?>
                            <tr class="ligne-cliquable">
                                <td>
                                    <div class="etudiant">
                                        <span class="initiales" aria-hidden="true"><?= e($initiales($d['etudiant'])) ?></span>
                                        <div>
                                            <strong><?= e($d['etudiant']) ?></strong>
                                            <?php if ($d['reclamation_ouverte']): ?><small>Réclamation ouverte</small><?php endif; ?>
                                            <?php if ($d['relancee']): ?><small>Relancée</small><?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td><a class="numero lien-demande stretched-link" href="<?= e($adresseDemande($d['numero_suivi'])) ?>"
                                       title="Voir le détail de la demande"><?= e($d['numero_suivi']) ?></a></td>
                                <td>
                                    <?= e($d['type_document']) ?>
                                    <?php if ($service === null): ?><small><?= e($d['service']) ?></small><?php endif; ?>
                                </td>
                                <td><?= e(date('d/m/Y', strtotime($d['date_depot']))) ?></td>
                                <td><span class="retard"><i class="point"></i><?= $d['jours'] ?> jours</span><small>ouvrables</small></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            <p class="panneau-note">Une demande est en retard après <?= $delaiRetard ?> jours ouvrables en attente.</p>
        </section>
    </div>

    <div class="tdb-colonne">

        <!-- 4. Total des demandes -->
        <section class="panneau panneau-total">
            <?= $demiCercle($totaux) ?>
            <?= $legende() ?>
        </section>

        <!-- 5. Répartition par service : administrateur seulement -->
        <?php if ($service === null): ?>
            <section class="panneau panneau-services">
                <header><h2><i class="fa-solid fa-building-columns me-2 icone-titre" aria-hidden="true"></i>Répartition par service</h2></header>
                <div class="graphique">
                    <div class="graphique-zone">
                        <?= $axe($graduationsServices) ?>
                        <div class="graphique-colonnes">
                            <?php foreach ($services as $s): ?>
                                <div class="colonne">
                                    <span class="colonne-valeur"><?= $s['total'] ?></span>
                                    <div class="colonne-pile" style="height:<?= 100 * $s['total'] / end($graduationsServices) ?>%">
                                        <?php foreach ($statuts as $cle => $libelle): ?>
                                            <?php if ($s[$cle] > 0): ?><span class="plein-<?= $cle ?>" style="flex:<?= (int) $s[$cle] ?>" data-bulle="<?= $libelle ?> : <?= (int) $s[$cle] ?>"></span><?php endif; ?>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="graphique-noms">
                        <?php foreach ($services as $s): ?>
                            <div>
                                <strong><?= e($s['nom']) ?></strong>
                                <p><?= e(implode(', ', $s['documents'])) ?></p>
                                <?= $nombres($s) ?>
                                <p>
                                    <span class="<?= $s['en_retard'] ? 'retard' : '' ?>"><?= $s['en_retard'] ?> en retard</span><br>
                                    <?= $pluriel($s['reclamations'], 'réclamation') ?> <?= $s['reclamations'] > 1 ? 'ouvertes' : 'ouverte' ?>
                                </p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
        <?php endif; ?>

    <?php if ($service === null): ?></div><?php endif; /* administrateur : les réclamations prennent toute la largeur */ ?>

        <!-- 6. Réclamations ouvertes -->
        <section class="panneau panneau-reclamations">
            <header>
                <h2><i class="fa-solid fa-comment-dots me-2 icone-titre" aria-hidden="true"></i>Réclamations ouvertes <span><?= count($reclamations) ?></span></h2>
                <a href="<?= e($listes['reclamations']) ?>">Voir tout</a>
            </header>
            <?php if (!$reclamations): ?>
                <p class="panneau-vide">Aucune réclamation ouverte.</p>
            <?php else: ?>
                <ul class="reclamations">
                    <?php foreach ($reclamations as $r): ?>
                        <li class="ligne-cliquable">
                            <div class="reclamation-haut">
                                <strong><a class="lien-demande stretched-link" href="<?= e($adresseReclamation($r)) ?>"
                                           title="<?= $estAdministrateur ? 'Voir le détail de la demande' : 'Voir le détail de la réclamation' ?>"><?= e($r['objet']) ?></a></strong>
                                <span class="reclamation-etat">
                                    <span class="numero"><?= e($r['numero']) ?></span>
                                    <span class="etiquette">Ouverte</span>
                                </span>
                            </div>
                            <small><?= e($r['etudiant']) ?>, <?= e($r['type_document']) ?></small>
                            <small><?= e($r['numero_suivi']) ?>, reçue le <?= e(date('d/m/Y', strtotime($r['date_depot']))) ?></small>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <p class="panneau-note">Le service concerné répond à l'étudiant par email.</p>
        </section>

    <?php if ($service !== null): ?></div><?php endif; ?>
</div>
</div>

<div class="bulle" id="bulle" aria-hidden="true"></div>
<script defer src="<?= url('assets/js/dashboard.js') ?>"></script>

<?php require __DIR__ . '/../templates/footer.php'; ?>
