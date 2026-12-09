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
 * L'administrateur peut exporter ces chiffres en CSV (ESCO-22, admin/export.php).
 */
require_once __DIR__ . '/../config/init.php';

$moi     = Personnel::exigerConnexion();   // agents et administrateur
$service = $moi['service'];                // null pour l'administrateur = tous les services
$estAdministrateur = $moi['profil'] === Personnel::PROFIL_ADMIN;

// Tous les chiffres viennent de Statistiques : l'export CSV (ESCO-22) donne exactement les mêmes
[
    'totaux'       => $totaux,
    'types'        => $types,
    'services'     => $services,
    'enRetard'     => $enRetard,
    'reclamations' => $reclamations,
    'delaiRetard'  => $delaiRetard,
] = Statistiques::calculer($service);

// Les barres sont à l'échelle du plus gros document / service : on compare les volumes d'un coup d'œil
$maxType    = max([1, ...array_column($types, 'total')]);
$maxService = max([1, ...array_column($services, 'total')]);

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
    <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="situation">Situation au <?= date('d/m/Y à H:i') ?></span>
        <?php if ($estAdministrateur): ?>
            <a class="btn btn-contour" href="<?= url('admin/export.php') ?>">Exporter (CSV)</a>
        <?php endif; ?>
    </div>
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
