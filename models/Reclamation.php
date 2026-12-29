<?php
/**
 * Reclamation — réclamation d'un étudiant sur une demande (ESCO-12 — étape 7, RG-13 à RG-15).
 *
 * Diagramme de classes : Reclamation
 *   numero, objet, message, statut, dateDepot, reponse, dateReponse, relancee, emailEnvoye
 *   estOuverte() : bool
 * Statuts : OUVERTE, TRAITEE
 */
class Reclamation
{
    public const OUVERTE = 'OUVERTE';
    public const TRAITEE = 'TRAITEE';

    public string $numero;
    public string $numeroSuivi;
    public string $objet;
    public string $message;
    public string $statut;
    public string $dateDepot;
    public ?string $reponse = null;
    public ?string $dateReponse = null;
    public ?int $idAgentReponse = null;
    public bool $relancee = false;
    public bool $emailEnvoye = false;

    public function estOuverte(): bool
    {
        return $this->statut === self::OUVERTE;
    }

    /** RG-15 : la réclamation ouverte d'une demande, ou null s'il n'y en a pas */
    public static function ouverteDeLaDemande(string $numeroSuivi): ?Reclamation
    {
        $requete = Database::getConnexion()->prepare(
            "SELECT * FROM reclamation WHERE numero_suivi = ? AND statut = 'OUVERTE' LIMIT 1"
        );
        $requete->execute([$numeroSuivi]);
        $ligne = $requete->fetch();
        return $ligne ? self::depuisLigne($ligne) : null;
    }

    public static function trouver(string $numero): ?Reclamation
    {
        $requete = Database::getConnexion()->prepare('SELECT * FROM reclamation WHERE numero = ?');
        $requete->execute([$numero]);
        $ligne = $requete->fetch();
        return $ligne ? self::depuisLigne($ligne) : null;
    }

    /**
     * Crée une réclamation OUVERTE et lui donne son numéro (ex. REC-2026-0008).
     * Les contrôles RG-13 et RG-15 sont faits AVANT par Demande::peutReclamer() ;
     * RG-15 est revérifié ici, dans la transaction, pour qu'un double clic ne crée pas deux réclamations.
     */
    public static function creer(string $numeroSuivi, string $objet, string $message): Reclamation
    {
        $bd = Database::getConnexion();
        $prefixe = 'REC-' . date('Y') . '-';

        $bd->beginTransaction();
        try {
            $deja = $bd->prepare("SELECT COUNT(*) FROM reclamation WHERE numero_suivi = ? AND statut = 'OUVERTE' FOR UPDATE");
            $deja->execute([$numeroSuivi]);
            if ((int) $deja->fetchColumn() > 0) {
                throw new RuntimeException('Une réclamation est déjà ouverte pour cette demande.');
            }

            $requete = $bd->prepare(
                'SELECT MAX(CAST(SUBSTRING(numero, 10) AS UNSIGNED)) FROM reclamation WHERE numero LIKE ? FOR UPDATE'
            );
            $requete->execute([$prefixe . '%']);
            $numero = sprintf('%s%04d', $prefixe, ((int) $requete->fetchColumn()) + 1);

            $insertion = $bd->prepare(
                "INSERT INTO reclamation (numero, numero_suivi, objet, message, statut, date_depot)
                 VALUES (?, ?, ?, ?, 'OUVERTE', ?)"
            );
            $insertion->execute([$numero, $numeroSuivi, $objet, $message, date('Y-m-d H:i:s')]);
            $bd->commit();
        } catch (Throwable $erreur) {
            $bd->rollBack();
            throw $erreur;
        }
        return self::trouver($numero);
    }

    public static function depuisLigne(array $l): Reclamation
    {
        $r = new Reclamation();
        $r->numero         = $l['numero'];
        $r->numeroSuivi    = $l['numero_suivi'];
        $r->objet          = $l['objet'];
        $r->message        = $l['message'];
        $r->statut         = $l['statut'];
        $r->dateDepot      = $l['date_depot'];
        $r->reponse        = $l['reponse'];
        $r->dateReponse    = $l['date_reponse'];
        $r->idAgentReponse = $l['id_agent_reponse'] !== null ? (int) $l['id_agent_reponse'] : null;
        $r->relancee       = (bool) $l['relancee'];
        $r->emailEnvoye    = (bool) $l['email_envoye'];
        return $r;
    }
}