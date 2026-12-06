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
 * Un clic sur un indicateur ouvre la liste correspondante. Lecture seule.
 */
require_once __DIR__ . '/../config/init.php';

$moi     = Personnel::exigerConnexion();   // agents et administrateur
$service = $moi['service'];                // null pour l'administrateur = tous les services
$estAdmin = $moi['profil'] === Personnel::PROFIL_ADMIN;

$bd = Database::getConnexion();

/** Exécute une requête avec le filtre du service de l'agent (aucun filtre pour l'administrateur) */
$lire = function (string $sql) use ($bd, $service): array {
    $requete = $bd->prepare($sql);
    $requete->execute([$service, $service]);
    return $requete->fetchAll();
};
$filtreService = '(? IS NULL OR t.code_service = ?)';

// ---------- Nombre de demandes par type de document et par statut ----------
$types = $lire(
    "SELECT t.code, t.libelle, t.code_service, s.nom AS service,
            SUM(d.statut = 'ACCEPTEE')   AS acceptees,
            SUM(d.statut = 'REFUSEE')    AS refusees,
            SUM(d.statut = 'EN_ATTENTE') AS en_attente,
            COUNT(d.numero_suivi)        AS total
     FROM type_document t
     JOIN service s ON s.code = t.code_service
     LEFT JOIN demande d ON d.code_type_document = t.code
     WHERE $filtreService
     GROUP BY t.code, t.libelle, t.code_service, s.nom
     ORDER BY t.code_service, t.libelle"
);

$totaux = ['acceptees' => 0, 'refusees' => 0, 'en_attente' => 0, 'total' => 0];
$services = [];   // code du service => nom, documents et chiffres
foreach ($types as $t) {
    $code = $t['code_service'];
    $services[$code] ??= ['nom' => $t['service'], 'documents' => [], 'en_retard' => 0, 'reclamations' => 0]
                        + array_fill_keys(array_keys($totaux), 0);
    $services[$code]['documents'][] = $t['libelle'];
    foreach (array_keys($totaux) as $cle) {
        $totaux[$cle]          += (int) $t[$cle];
        $services[$code][$cle] += (int) $t[$cle];
    }
}

// Les barres sont à l'échelle du plus gros document / service : on compare les volumes d'un coup d'œil
$maxType    = max([1, ...array_map('intval', array_column($types, 'total'))]);
$maxService = max([1, ...array_map('intval', array_column($services, 'total'))]);

// ---------- Demandes en retard (RG-12 : plus de DELAI_RETARD_JOURS jours ouvrables) ----------
$delaiRetard = (int) Parametre::get('DELAI_RETARD_JOURS', '5');
$feries      = array_filter(array_map('trim', explode(',', (string) Parametre::get('JOURS_FERIES', ''))));

/** Jours ouvrables écoulés depuis le dépôt (même calcul que Administrateur::estEnRetard) */
$joursOuvrables = function (string $dateDepot) use ($feries): int {
    $jour = new DateTime(substr($dateDepot, 0, 10));
    $aujourdhui = new DateTime('today');
    $jours = 0;
    while ($jour < $aujourdhui) {
        $jour->modify('+1 day');
        if ((int) $jour->format('N') <= 5 && !in_array($jour->format('Y-m-d'), $feries, true)) {
            $jours++;
        }
    }
    return $jours;
};

$enAttente = $lire(
    "SELECT d.numero_suivi, d.date_depot, d.relancee, t.libelle AS type_document, t.code_service,
            s.nom AS service, CONCAT(e.prenom, ' ', e.nom) AS etudiant,
            EXISTS (SELECT 1 FROM reclamation r
                    WHERE r.numero_suivi = d.numero_suivi AND r.statut = 'OUVERTE') AS reclamation_ouverte
     FROM demande d
     JOIN type_document t ON t.code = d.code_type_document
     JOIN service s ON s.code = t.code_service
     JOIN etudiant e ON e.numero_apogee = d.numero_apogee
     WHERE d.statut = 'EN_ATTENTE' AND $filtreService
     ORDER BY d.date_depot"
);
$enRetard = [];
foreach ($enAttente as $d) {
    $d['jours'] = $joursOuvrables($d['date_depot']);
    if ($d['jours'] > $delaiRetard) {
        $enRetard[] = $d;
        $services[$d['code_service']]['en_retard']++;
    }
}

// ---------- Réclamations ouvertes ----------
$reclamations = $lire(
    "SELECT r.numero, r.numero_suivi, r.objet, r.date_depot, t.libelle AS type_document, t.code_service,
            CONCAT(e.prenom, ' ', e.nom) AS etudiant
     FROM reclamation r
     JOIN demande d ON d.numero_suivi = r.numero_suivi
     JOIN type_document t ON t.code = d.code_type_document
     JOIN etudiant e ON e.numero_apogee = d.numero_apogee
     WHERE r.statut = 'OUVERTE' AND $filtreService
     ORDER BY r.date_depot DESC"
);
foreach ($reclamations as $r) {
    $services[$r['code_service']]['reclamations']++;
}

// ---------- Listes ouvertes par un clic ----------
// Les listes « en retard » et « réclamations » de l'administrateur sont sur la page Relances ;
// celles de l'agent sur ses pages Demandes et Réclamations.
$listes = [
    'acceptees'    => url('admin/historique.php') . '?statut=ACCEPTEE',
    'refusees'     => url('admin/historique.php') . '?statut=REFUSEE',
    'en_attente'   => url('admin/demandes.php'),
    'en_retard'    => url($estAdmin ? 'admin/relances.php' : 'admin/demandes.php'),
    'reclamations' => url($estAdmin ? 'admin/relances.php' : 'admin/reclamations.php'),
];

/** Part d'un nombre dans le total, en pourcentage arrondi */
$part = fn(int $nombre, int $total): int => $total > 0 ? (int) round(100 * $nombre / $total) : 0;

/** « 1 demande », « 3 demandes » */
$pluriel = fn(int $n, string $mot): string => $n . ' ' . $mot . ($n > 1 ? 's' : '');

/** Barre de répartition verte / rouge / orange */
$barre = function (array $c, int $base, string $classe = '') use ($part): string {
    $html = '<div class="barre' . $classe . '" aria-hidden="true">';
    foreach (['acceptees' => 'v', 'refusees' => 'r', 'en_attente' => 'o'] as $cle => $couleur) {
        if ((int) $c[$cle] > 0) {
            $html .= '<span class="' . $couleur . '" style="width:' . $part((int) $c[$cle], $base) . '%"></span>';
        }
    }
    return $html . '</div>';
};

$cartes = [
    'acceptees'  => ['Acceptées', 'statut-acceptee', 'c-acceptee'],
    'refusees'   => ['Refusées', 'statut-refusee', 'c-refusee'],
    'en_attente' => ['En attente', 'statut-en-attente', 'c-attente'],
];

$titre  = 'Dashboard';
$espace = 'admin';
require __DIR__ . '/../templates/header.php';
?>

<div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
    <div>
        <h1 class="h2 mb-1">Dashboard</h1>
        <p class="text-secondary mb-0">
            <?= $service === null ? 'Activité de tous les services' : 'Activité de votre service' ?>
            · <?= $pluriel($totaux['total'], 'demande') ?> au total.
        </p>
    </div>
    <span class="situation">Situation au <?= date('d/m/Y à H:i') ?></span>
</div>

<!-- 1. Les trois chiffres -->
<div class="row g-4 mb-4">
    <?php foreach ($cartes as $cle => [$libelle, $badge, $couleur]): ?>
        <div class="col-md-4">
            <a class="carte chiffre <?= $couleur ?> h-100" href="<?= e($listes[$cle]) ?>">
                <span class="badge statut <?= $badge ?>"><?= $libelle ?></span>
                <span class="chiffre-valeur"><?= $totaux[$cle] ?></span>
                <span class="chiffre-part">
                    <?= $part($totaux[$cle], $totaux['total']) ?> % des demandes
                    <?php if ($cle === 'en_attente' && $enRetard): ?>
                        · <span class="texte-retard">dont <?= count($enRetard) ?> en retard</span>
                    <?php endif; ?>
                </span>
                <span class="jauge"><span style="width:<?= $part($totaux[$cle], $totaux['total']) ?>%"></span></span>
                <span class="lien-liste">Voir la liste →</span>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<!-- 2. Ce qui demande une action -->
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="carte h-100">
            <div class="carte-entete">
                <h2>Demandes en retard <span class="compteur compteur-rouge"><?= count($enRetard) ?></span></h2>
                <a href="<?= e($listes['en_retard']) ?>" class="lien-liste">Voir tout →</a>
            </div>
            <?php if (!$enRetard): ?>
                <p class="text-secondary mb-0">Aucune demande en retard.</p>
            <?php else: ?>
                <div class="liste">
                    <?php foreach ($enRetard as $d): ?>
                        <div class="ligne">
                            <div class="ligne-principal">
                                <div class="ligne-numero"><?= e($d['numero_suivi']) ?></div>
                                <div class="ligne-detail"><?= e($d['etudiant']) ?> · <?= e($d['type_document']) ?></div>
                                <?php if ($service === null): ?>
                                    <div class="ligne-detail"><?= e($d['service']) ?></div>
                                <?php endif; ?>
                                <?php if ($d['reclamation_ouverte']): ?><span class="mention">Réclamation ouverte</span><?php endif; ?>
                                <?php if ($d['relancee']): ?><span class="mention mention-relancee">Relancée</span><?php endif; ?>
                            </div>
                            <div class="ligne-droite">
                                <div class="texte-retard"><?= $d['jours'] ?> jours ouvrables</div>
                                <div class="petit">déposée le <?= e(date('d/m/Y', strtotime($d['date_depot']))) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <p class="ligne-detail mt-3 mb-0">
                Une demande est en retard après <?= $delaiRetard ?> jours ouvrables en attente.
            </p>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="carte h-100">
            <div class="carte-entete">
                <h2>Réclamations ouvertes <span class="compteur compteur-bleu"><?= count($reclamations) ?></span></h2>
                <a href="<?= e($listes['reclamations']) ?>" class="lien-liste">Voir tout →</a>
            </div>
            <?php if (!$reclamations): ?>
                <p class="text-secondary mb-0">Aucune réclamation ouverte.</p>
            <?php else: ?>
                <div class="liste">
                    <?php foreach ($reclamations as $r): ?>
                        <div class="ligne">
                            <div class="ligne-principal">
                                <div class="ligne-detail"><?= e($r['numero']) ?> · <?= e($r['numero_suivi']) ?></div>
                                <div class="ligne-objet"><?= e($r['objet']) ?></div>
                                <div class="ligne-detail"><?= e($r['etudiant']) ?> · <?= e($r['type_document']) ?></div>
                            </div>
                            <div class="ligne-droite">
                                <span class="badge statut statut-ouverte">Ouverte</span>
                                <div class="petit mt-1">reçue le <?= e(date('d/m/Y', strtotime($r['date_depot']))) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <p class="ligne-detail mt-3 mb-0">Le service concerné répond à l'étudiant par email.</p>
        </div>
    </div>
</div>

<!-- 3. Répartition -->
<div class="row g-4">
    <div class="<?= $service === null ? 'col-lg-7' : 'col-12' ?>">
        <div class="carte h-100">
            <div class="carte-entete flex-wrap">
                <h2>Répartition par type de document</h2>
                <div class="legende">
                    <span><i class="v"></i>Acceptées</span>
                    <span><i class="r"></i>Refusées</span>
                    <span><i class="o"></i>En attente</span>
                </div>
            </div>
            <div class="liste table-responsive">
                <table class="tableau">
                    <thead>
                        <tr>
                            <th>Document</th>
                            <th class="nb" title="Acceptées">Acc.</th>
                            <th class="nb" title="Refusées">Ref.</th>
                            <th class="nb" title="En attente">Att.</th>
                            <th class="total">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($types as $t): ?>
                            <tr>
                                <td>
                                    <div class="doc-nom"><?= e($t['libelle']) ?></div>
                                    <?php if ($service === null): ?><div class="doc-service"><?= e($t['service']) ?></div><?php endif; ?>
                                    <?= $barre($t, $maxType) ?>
                                </td>
                                <td class="nb txt-v"><?= (int) $t['acceptees'] ?></td>
                                <td class="nb txt-r"><?= (int) $t['refusees'] ?></td>
                                <td class="nb txt-o"><?= (int) $t['en_attente'] ?></td>
                                <td class="total"><?= (int) $t['total'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td>Total</td>
                            <td class="nb txt-v"><?= $totaux['acceptees'] ?></td>
                            <td class="nb txt-r"><?= $totaux['refusees'] ?></td>
                            <td class="nb txt-o"><?= $totaux['en_attente'] ?></td>
                            <td class="total"><?= $totaux['total'] ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <?php if ($service === null): ?>
        <div class="col-lg-5">
            <div class="carte h-100 d-flex flex-column">
                <div class="carte-entete">
                    <h2>Répartition par service</h2>
                </div>
                <div class="d-flex flex-column flex-grow-1 gap-3">
                    <?php foreach ($services as $s): ?>
                        <div class="bloc-service">
                            <div class="d-flex justify-content-between align-items-start gap-3">
                                <div>
                                    <div class="service-nom"><?= e($s['nom']) ?></div>
                                    <div class="doc-service"><?= e(implode(', ', $s['documents'])) ?></div>
                                </div>
                                <div class="text-end">
                                    <div class="service-total"><?= $s['total'] ?></div>
                                    <div class="doc-service"><?= $s['total'] > 1 ? 'demandes' : 'demande' ?></div>
                                </div>
                            </div>
                            <?= $barre($s, $maxService, ' barre-large') ?>
                            <div class="service-chiffres">
                                <span><b class="txt-v"><?= $s['acceptees'] ?></b> <?= $s['acceptees'] > 1 ? 'acceptées' : 'acceptée' ?></span>
                                <span><b class="txt-r"><?= $s['refusees'] ?></b> <?= $s['refusees'] > 1 ? 'refusées' : 'refusée' ?></span>
                                <span><b class="txt-o"><?= $s['en_attente'] ?></b> en attente</span>
                            </div>
                            <div class="service-alertes">
                                <span class="<?= $s['en_retard'] ? 'texte-retard' : '' ?>"><?= $s['en_retard'] ?> en retard</span>
                                <span class="<?= $s['reclamations'] ? 'texte-reclamation' : '' ?>">
                                    <?= $pluriel($s['reclamations'], 'réclamation') ?> <?= $s['reclamations'] > 1 ? 'ouvertes' : 'ouverte' ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../templates/footer.php'; ?>
