<?php
/**
 * Administrateur — superviseur de la plateforme (spécialisation de Personnel).
 *
 * Diagramme de classes : Administrateur (hérite de Personnel). Son seul rôle est de superviser :
 * il ne valide, ne refuse et ne répond à aucune demande (RG-18).
 *
 * Les opérations du diagramme sont ajoutées par les tickets concernés
 * (consulterTableauDeBord : ESCO-17 ; relancer : ESCO-20 ; exporterStatistiques : ESCO-22).
 */
class Administrateur extends Personnel
{
    public static function depuisLigne(array $l): Administrateur
    {
        $admin = new Administrateur();
        $admin->remplir($l);
        return $admin;
    }

    public function getProfil(): string
    {
        return self::PROFIL_ADMIN;
    }

    public function getCodeService(): ?string
    {
        return null;
    }

    /**
     * Relance un service (ESCO-20 — étape 16, diagramme de séquence 7 « Supervision : relancer un service »).
     *
     * $numero est soit un numéro de suivi de demande (DEM-…), soit un numéro de réclamation (REC-…).
     *  - Demande : relancée seulement si elle est encore EN_ATTENTE et en retard (RG-12).
     *  - Réclamation : relancée seulement si elle est encore OUVERTE.
     * La relance met « relancee » à 1 : l'élément remonte en tête de la liste du service avec la
     * mention « relancée ». Elle ne change aucun statut (RG-18) et est inscrite au journal (RG-19).
     *
     * @return bool true si la relance est enregistrée, false si elle n'est plus possible
     *              (la demande ou la réclamation a déjà été traitée entre-temps)
     */
    public function relancer(string $numero): bool
    {
        $bd = Database::getConnexion();

        if (str_starts_with($numero, 'REC-')) {
            // estOuverte()
            $requete = $bd->prepare("UPDATE reclamation SET relancee = 1 WHERE numero = ? AND statut = 'OUVERTE'");
            $requete->execute([$numero]);
            $relancee = $requete->rowCount() > 0;
        } else {
            // estEnRetard()
            $requete = $bd->prepare("SELECT date_depot FROM demande WHERE numero_suivi = ? AND statut = 'EN_ATTENTE'");
            $requete->execute([$numero]);
            $dateDepot = $requete->fetchColumn();
            $relancee  = $dateDepot !== false && self::estEnRetard($dateDepot);
            if ($relancee) {
                $bd->prepare('UPDATE demande SET relancee = 1 WHERE numero_suivi = ?')->execute([$numero]);
            }
        }

        if ($relancee) {
            JournalAction::enregistrer($this, 'RELANCE', $numero);
        }
        return $relancee;
    }

    /** Demandes EN_ATTENTE en retard (RG-12), de la plus ancienne à la plus récente */
    public static function demandesEnRetard(): array
    {
        $lignes = Database::getConnexion()->query(
            "SELECT d.numero_suivi, d.date_depot, d.relancee, t.libelle AS type_document,
                    s.nom AS service, CONCAT(e.prenom, ' ', e.nom) AS etudiant
             FROM demande d
             JOIN type_document t ON t.code = d.code_type_document
             JOIN service s ON s.code = t.code_service
             JOIN etudiant e ON e.numero_apogee = d.numero_apogee
             WHERE d.statut = 'EN_ATTENTE'
             ORDER BY d.date_depot"
        )->fetchAll();
        return array_values(array_filter($lignes, fn(array $l): bool => self::estEnRetard($l['date_depot'])));
    }

    /** Réclamations encore OUVERTES, de la plus ancienne à la plus récente */
    public static function reclamationsOuvertes(): array
    {
        return Database::getConnexion()->query(
            "SELECT r.numero, r.numero_suivi, r.objet, r.date_depot, r.relancee, s.nom AS service
             FROM reclamation r
             JOIN demande d ON d.numero_suivi = r.numero_suivi
             JOIN type_document t ON t.code = d.code_type_document
             JOIN service s ON s.code = t.code_service
             WHERE r.statut = 'OUVERTE'
             ORDER BY r.date_depot"
        )->fetchAll();
    }

    /**
     * RG-12 : une demande est en retard quand elle attend depuis plus de DELAI_RETARD_JOURS
     * jours ouvrables (samedis, dimanches et JOURS_FERIES exclus, lus dans la table parametre).
     * À déplacer dans Demande::estEnRetard() quand la classe Demande existera.
     */
    public static function estEnRetard(string $dateDepot): bool
    {
        $delai  = (int) Parametre::get('DELAI_RETARD_JOURS', '5');
        $feries = array_filter(array_map('trim', explode(',', (string) Parametre::get('JOURS_FERIES', ''))));

        $jour = new DateTime(substr($dateDepot, 0, 10));
        $aujourdhui = new DateTime('today');
        $joursOuvrables = 0;
        while ($jour < $aujourdhui) {
            $jour->modify('+1 day');
            if ((int) $jour->format('N') <= 5 && !in_array($jour->format('Y-m-d'), $feries, true)) {
                $joursOuvrables++;
            }
        }
        return $joursOuvrables > $delai;
    }
}
