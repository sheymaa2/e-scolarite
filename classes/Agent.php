<?php
/**
 * Agent — agent d'un service de l'école (spécialisation de Personnel).
 *
 * Diagramme de classes : Agent (hérite de Personnel), rattaché à un Service (SAE ou STAGES, RG-16).
 *
 * Les opérations du diagramme sont ajoutées par les tickets concernés :
 *   consulterDemandes, consulterTableauDeBord : ESCO-14
 *   telechargerDocument, valider, refuser, renvoyerEmail, relancerGeneration : ESCO-15
 *   repondre : ESCO-16
 */
class Agent extends Personnel
{
    /** Code du service de l'agent : SAE ou STAGES */
    public string $codeService;

    public static function depuisLigne(array $l): Agent
    {
        $agent = new Agent();
        $agent->remplir($l);
        $agent->codeService = $l['code_service'];
        return $agent;
    }

    public function getProfil(): string
    {
        return self::PROFIL_AGENT;
    }

    public function getCodeService(): ?string
    {
        return $this->codeService;
    }
        /**
     * ESCO-16 — Réclamations du service de l'agent (RG-16). Les ouvertes d'abord (les relancées en tête,
     * puis la plus ancienne), ensuite les traitées (la plus récente en tête).
     */
    public function reclamationsDuService(): array
    {
        $requete = Database::getConnexion()->prepare(
            "SELECT r.numero, r.numero_suivi, r.objet, r.date_depot, r.statut, r.relancee,
                    CONCAT(e.prenom, ' ', e.nom) AS etudiant, t.libelle AS type_document
               FROM reclamation r
               JOIN demande d       ON d.numero_suivi = r.numero_suivi
               JOIN etudiant e      ON e.numero_apogee = d.numero_apogee
               JOIN type_document t ON t.code = d.code_type_document
              WHERE t.code_service = ?
              ORDER BY (r.statut = 'OUVERTE') DESC,
                       CASE WHEN r.statut = 'OUVERTE' THEN r.relancee ELSE 0 END DESC,
                       CASE WHEN r.statut = 'OUVERTE' THEN r.date_depot END ASC,
                       r.date_depot DESC"
        );
        $requete->execute([$this->codeService]);
        return $requete->fetchAll();
    }

    /**
     * ESCO-16 — Une réclamation avec la demande liée ; null si elle n'existe pas ou si elle
     * n'est pas du service de l'agent (RG-16).
     */
    public function detailReclamation(string $numero): ?array
    {
        $requete = Database::getConnexion()->prepare(
            "SELECT r.numero, r.numero_suivi, r.objet, r.message, r.statut, r.date_depot,
                    r.reponse, r.date_reponse, r.relancee,
                    CONCAT(e.prenom, ' ', e.nom) AS etudiant, e.email_institutionnel,
                    d.statut AS statut_demande, d.message_refus,
                    t.libelle AS type_document, m.libelle AS motif_refus
               FROM reclamation r
               JOIN demande d       ON d.numero_suivi = r.numero_suivi
               JOIN etudiant e      ON e.numero_apogee = d.numero_apogee
               JOIN type_document t ON t.code = d.code_type_document
          LEFT JOIN motif_refus m   ON m.id = d.id_motif_refus
              WHERE r.numero = ? AND t.code_service = ?"
        );
        $requete->execute([$numero, $this->codeService]);
        return $requete->fetch() ?: null;
    }
}
