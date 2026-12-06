<?php
/**
 * JournalAction — journal horodaté des actions (RG-19).
 *
 * Diagramme de classes : JournalAction
 *   id, dateHeure, action : TypeAction, objetConcerne, details
 *   enregistrer(auteur, action, objet)
 *
 * Utilisation (toute l'équipe) :
 *   JournalAction::enregistrer($agent, 'VALIDATION', $demande->numeroSuivi);
 *   JournalAction::enregistrer(null, 'CONFIRMATION', $numeroSuivi);   // action du système
 *
 * Le journal ne peut être ni modifié ni supprimé : cette classe n'a aucune
 * méthode de modification ou de suppression.
 */
class JournalAction
{
    /** Valeurs de l'énumération TypeAction (diagramme de classes) */
    public const ACTIONS = [
        'CONFIRMATION', 'VALIDATION', 'REFUS', 'REPONSE_RECLAMATION', 'RENVOI_EMAIL',
        'RELANCE', 'MODIF_COMPTE', 'MODIF_MODELE', 'MODIF_PARAMETRE',
    ];

    public int $id;
    public string $dateHeure;
    public string $action;
    public string $objetConcerne;
    public string $details;
    public ?int $idPersonnel;

    /**
     * Enregistre une action dans le journal.
     *
     * @param mixed  $auteur  le membre du personnel (objet avec une propriété id,
     *                        tableau avec une clé 'id', ou identifiant) ;
     *                        null = action du système
     * @param string $action  une valeur de TypeAction (ex. 'VALIDATION')
     * @param string $objet   numéro de demande ou de réclamation concerné
     */
    public static function enregistrer($auteur, string $action, string $objet): void
    {
        if (!in_array($action, self::ACTIONS, true)) {
            throw new InvalidArgumentException('Action de journal inconnue : ' . $action);
        }

        $requete = Database::getConnexion()->prepare(
            'INSERT INTO journal_action (date_heure, action, objet_concerne, details, id_personnel)
             VALUES (NOW(), ?, ?, ?, ?)'
        );
        $requete->execute([$action, $objet, self::libelle($action), self::idAuteur($auteur)]);
    }

    /**
     * Lit le journal, du plus récent au plus ancien (page « Journal des actions »).
     * Chaque ligne contient aussi le nom de l'auteur (NULL = système).
     */
    public static function lister(int $limite = 200): array
    {
        $requete = Database::getConnexion()->prepare(
            'SELECT j.id, j.date_heure, j.action, j.objet_concerne, j.details, p.nom AS auteur
             FROM journal_action j
             LEFT JOIN personnel p ON p.id = j.id_personnel
             ORDER BY j.date_heure DESC, j.id DESC
             LIMIT ?'
        );
        $requete->bindValue(1, $limite, PDO::PARAM_INT);
        $requete->execute();
        return $requete->fetchAll();
    }

    /** Texte lisible de chaque action, enregistré dans la colonne details */
    public static function libelle(string $action): string
    {
        return [
            'CONFIRMATION'        => 'Demande confirmée par l’étudiant',
            'VALIDATION'          => 'Demande validée, document envoyé',
            'REFUS'               => 'Demande refusée',
            'REPONSE_RECLAMATION' => 'Réponse à une réclamation',
            'RENVOI_EMAIL'        => 'Email renvoyé',
            'RELANCE'             => 'Service relancé',
            'MODIF_COMPTE'        => 'Compte modifié',
            'MODIF_MODELE'        => 'Modèle modifié',
            'MODIF_PARAMETRE'     => 'Paramètre modifié',
        ][$action] ?? $action;
    }

    private static function idAuteur($auteur): ?int
    {
        if ($auteur === null) {
            return null;
        }
        if (is_object($auteur) && isset($auteur->id)) {
            return (int) $auteur->id;
        }
        if (is_array($auteur) && isset($auteur['id'])) {
            return (int) $auteur['id'];
        }
        return (int) $auteur;
    }
}
