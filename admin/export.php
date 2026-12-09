<?php
/**
 * Export des statistiques en CSV (ESCO-22 — étape 14 de la spécification).
 *
 * Bouton « Exporter (CSV) » du tableau de bord de l'administrateur : télécharge un fichier
 * avec les mêmes chiffres que la page (classe Statistiques), pour les bilans dans un tableur.
 *
 * Format pensé pour s'ouvrir d'un double-clic dans Excel, quelle que soit la langue de Windows :
 *   - encodage UTF-16LE avec BOM et tabulation entre les colonnes : Excel reconnaît les accents
 *     et met chaque valeur dans sa colonne (avec « ; » ou « , », cela dépendrait de la langue) ;
 *   - dates au format AAAA-MM-JJ : jamais lues à l'envers (05/12 pris pour le 12 mai en anglais).
 * Un texte saisi par un étudiant (objet d'une réclamation…) qui commence par =, +, - ou @
 * est précédé d'une apostrophe : le tableur l'affiche comme du texte, sans l'exécuter
 * comme une formule.
 */
require_once __DIR__ . '/../config/init.php';

Personnel::exigerConnexion(Personnel::PROFIL_ADMIN);   // l'export est réservé à l'administrateur

$stats = Statistiques::calculer(null);   // tous les services
$total = $stats['totaux']['total'];

/** Part d'un nombre dans le total, en pourcentage arrondi */
$part = fn(int $nombre): int => $total > 0 ? (int) round(100 * $nombre / $total) : 0;

/** Date et heure de la base (AAAA-MM-JJ HH:MM:SS) réduite au jour AAAA-MM-JJ */
$date = fn(string $dateHeure): string => date('Y-m-d', strtotime($dateHeure));

$nomFichier = 'statistiques-e-scolarite-' . date('Y-m-d') . '.csv';
header('Content-Type: text/csv; charset=UTF-16LE');
header('Content-Disposition: attachment; filename="' . $nomFichier . '"');
header('Cache-Control: no-store');

$sortie = fopen('php://temp', 'w+');   // écrit en UTF-8, converti en UTF-16LE à la fin

/** Écrit une ligne du fichier ; une ligne vide sépare les tableaux */
$ligne = function (array $valeurs = []) use ($sortie): void {
    $valeurs = array_map(function ($v): string {
        $v = (string) $v;
        return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;   // jamais de formule
    }, $valeurs);
    fputcsv($sortie, $valeurs, "\t", '"', '');
};

// ---------- En-tête ----------
$ligne(['e-Scolarité — ENSA Tétouan : statistiques des demandes']);
$ligne(['Situation au', date('d/m/Y à H:i')]);
$ligne();

// ---------- 1. Demandes par statut ----------
$ligne(['Demandes par statut']);
$ligne(['Statut', 'Nombre', 'Part (%)']);
$ligne(['Acceptées', $stats['totaux']['acceptees'], $part($stats['totaux']['acceptees'])]);
$ligne(['Refusées', $stats['totaux']['refusees'], $part($stats['totaux']['refusees'])]);
$ligne(['En attente', $stats['totaux']['en_attente'], $part($stats['totaux']['en_attente'])]);
$ligne(['dont en retard', count($stats['enRetard']), $part(count($stats['enRetard']))]);
$ligne(['Total', $total, $total > 0 ? 100 : 0]);
$ligne();

// ---------- 2. Répartition par type de document ----------
$ligne(['Répartition par type de document']);
$ligne(['Document', 'Service', 'Acceptées', 'Refusées', 'En attente', 'Total']);
foreach ($stats['types'] as $t) {
    $ligne([$t['libelle'], $t['service'], $t['acceptees'], $t['refusees'], $t['en_attente'], $t['total']]);
}
$ligne(['Total', '', $stats['totaux']['acceptees'], $stats['totaux']['refusees'],
        $stats['totaux']['en_attente'], $total]);
$ligne();

// ---------- 3. Répartition par service ----------
$ligne(['Répartition par service']);
$ligne(['Service', 'Acceptées', 'Refusées', 'En attente', 'Total', 'En retard', 'Réclamations ouvertes']);
foreach ($stats['services'] as $s) {
    $ligne([$s['nom'], $s['acceptees'], $s['refusees'], $s['en_attente'], $s['total'],
            $s['en_retard'], $s['reclamations']]);
}
$ligne();

// ---------- 4. Demandes en retard ----------
$ligne(['Demandes en retard (en attente depuis plus de ' . $stats['delaiRetard'] . ' jours ouvrables)']);
$ligne(['N° de suivi', 'Étudiant', 'Document', 'Service', 'Déposée le', 'Jours ouvrables',
        'Relancée', 'Réclamation ouverte']);
foreach ($stats['enRetard'] as $d) {
    $ligne([$d['numero_suivi'], $d['etudiant'], $d['type_document'], $d['service'], $date($d['date_depot']),
            $d['jours'], $d['relancee'] ? 'Oui' : 'Non', $d['reclamation_ouverte'] ? 'Oui' : 'Non']);
}
if (!$stats['enRetard']) {
    $ligne(['Aucune demande en retard.']);
}
$ligne();

// ---------- 5. Réclamations ouvertes ----------
$ligne(['Réclamations ouvertes']);
$ligne(['N° de réclamation', 'N° de suivi', 'Objet', 'Étudiant', 'Document', 'Service', 'Reçue le']);
foreach ($stats['reclamations'] as $r) {
    $ligne([$r['numero'], $r['numero_suivi'], $r['objet'], $r['etudiant'], $r['type_document'],
            $r['service'], $date($r['date_depot'])]);
}
if (!$stats['reclamations']) {
    $ligne(['Aucune réclamation ouverte.']);
}

// Envoi du fichier en UTF-16LE, précédé de son BOM
rewind($sortie);
echo "\xFF\xFE" . mb_convert_encoding(stream_get_contents($sortie), 'UTF-16LE', 'UTF-8');
fclose($sortie);
