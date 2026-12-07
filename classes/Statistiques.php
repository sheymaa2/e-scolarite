<?php
/**
 * Statistiques — chiffres du tableau de bord (ESCO-17) et de son export CSV (ESCO-22).
 * Spécification, étapes 13 et 14.
 *
 * Un seul calcul pour les deux : le fichier exporté donne toujours les mêmes chiffres
 * que la page.
 *
 *   $stats = Statistiques::calculer(null);      // administrateur : tous les services
 *   $stats = Statistiques::calculer('SAE');     // agent : son seul service (RG-16)
 *
 *   $stats['totaux']        ['acceptees' => 2, 'refusees' => 3, 'en_attente' => 4, 'total' => 9]
 *   $stats['types']         une ligne par type de document (libelle, service, acceptees, refusees, en_attente, total)
 *   $stats['services']      code du service => nom, documents, chiffres, en_retard, reclamations
 *   $stats['enRetard']      demandes en attente depuis plus de DELAI_RETARD_JOURS jours ouvrables (RG-12)
 *   $stats['reclamations']  réclamations ouvertes, de la plus récente à la plus ancienne
 *   $stats['delaiRetard']   le délai lu dans la table parametre (5 par défaut)
 */
class Statistiques
{
    /** Clés des chiffres par statut */
    public const CHIFFRES = ['acceptees', 'refusees', 'en_attente', 'total'];

    /**
     * @param string|null $codeService service de l'agent connecté ; null pour l'administrateur
     */
    public static function calculer(?string $codeService): array
    {
        $bd = Database::getConnexion();

        /** Requête filtrée sur le service de l'agent (aucun filtre pour l'administrateur) */
        $lire = function (string $sql) use ($bd, $codeService): array {
            $requete = $bd->prepare($sql);
            $requete->execute([$codeService, $codeService]);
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

        $totaux   = array_fill_keys(self::CHIFFRES, 0);
        $services = [];   // code du service => nom, documents et chiffres
        foreach ($types as &$t) {
            $code = $t['code_service'];
            $services[$code] ??= ['nom' => $t['service'], 'documents' => [], 'en_retard' => 0, 'reclamations' => 0]
                                + array_fill_keys(self::CHIFFRES, 0);
            $services[$code]['documents'][] = $t['libelle'];
            foreach (self::CHIFFRES as $cle) {
                $t[$cle] = (int) $t[$cle];   // SUM() renvoie NULL quand le type n'a aucune demande
                $totaux[$cle]          += $t[$cle];
                $services[$code][$cle] += $t[$cle];
            }
        }
        unset($t);

        // ---------- Demandes en retard (RG-12) ----------
        $delaiRetard = (int) Parametre::get('DELAI_RETARD_JOURS', '5');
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
            $d['jours'] = self::joursOuvrables($d['date_depot']);
            if ($d['jours'] > $delaiRetard) {
                $enRetard[] = $d;
                $services[$d['code_service']]['en_retard']++;
            }
        }

        // ---------- Réclamations ouvertes ----------
        $reclamations = $lire(
            "SELECT r.numero, r.numero_suivi, r.objet, r.date_depot, t.libelle AS type_document, t.code_service,
                    s.nom AS service, CONCAT(e.prenom, ' ', e.nom) AS etudiant
             FROM reclamation r
             JOIN demande d ON d.numero_suivi = r.numero_suivi
             JOIN type_document t ON t.code = d.code_type_document
             JOIN service s ON s.code = t.code_service
             JOIN etudiant e ON e.numero_apogee = d.numero_apogee
             WHERE r.statut = 'OUVERTE' AND $filtreService
             ORDER BY r.date_depot DESC"
        );
        foreach ($reclamations as $r) {
            $services[$r['code_service']]['reclamations']++;
        }

        return [
            'totaux'       => $totaux,
            'types'        => $types,
            'services'     => $services,
            'enRetard'     => $enRetard,
            'reclamations' => $reclamations,
            'delaiRetard'  => $delaiRetard,
        ];
    }

    /**
     * Jours ouvrables écoulés depuis le dépôt : samedis, dimanches et JOURS_FERIES exclus
     * (même règle que Administrateur::estEnRetard).
     */
    public static function joursOuvrables(string $dateDepot): int
    {
        $feries = array_filter(array_map('trim', explode(',', (string) Parametre::get('JOURS_FERIES', ''))));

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
    }

    // Classe utilitaire : pas d'instance
    private function __construct()
    {
    }
}
