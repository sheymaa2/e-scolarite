<?php
/**
 * Agent — agent d'un service de l'école (spécialisation de Personnel).
 *
 * Diagramme de classes : Agent (hérite de Personnel), rattaché à un Service (SAE ou STAGES, RG-16).
 *
 * Les opérations du diagramme sont ajoutées par les tickets concernés :
 *   consulterDemandes : ESCO-14 (fait) ; consulterTableauDeBord : ESCO-17
 *   telechargerDocument, valider, refuser : ESCO-15 (fait) ; renvoyerEmail : fait ; relancerGeneration : ESCO-21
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
        /**
     * ESCO-16 — Répondre à une réclamation (étape 12, séquence « Répondre à une réclamation », RG-17).
     * La réclamation doit être OUVERTE et d'un document du service de l'agent (RG-16). Elle passe à
     * TRAITEE, la date de réponse est enregistrée, l'action est inscrite au journal (RG-19), puis la
     * réponse est envoyée par email. Si l'email échoue, la réponse reste enregistrée (email_envoye = 0).
     *
     * @return array|null ['emailEnvoye' => bool], ou null si la réclamation est introuvable,
     *                    déjà traitée ou d'un autre service
     */
    public function repondre(string $numero, string $reponse): ?array
    {
        $bd = Database::getConnexion();

        // Une seule requête : elle vérifie à la fois OUVERTE et le service de l'agent
        $requete = $bd->prepare(
            "UPDATE reclamation
                SET statut = 'TRAITEE', reponse = ?, date_reponse = ?, id_agent_reponse = ?
              WHERE numero = ? AND statut = 'OUVERTE'
                AND numero_suivi IN (SELECT d.numero_suivi FROM demande d
                                       JOIN type_document t ON t.code = d.code_type_document
                                      WHERE t.code_service = ?)"
        );
        $requete->execute([$reponse, date('Y-m-d H:i:s'), $this->id, $numero, $this->codeService]);
        if ($requete->rowCount() === 0) {
            return null;
        }

        JournalAction::enregistrer($this, 'REPONSE_RECLAMATION', $numero);

        // Email de réponse à l'étudiant
        $infos = $bd->prepare(
            "SELECT e.email_institutionnel, CONCAT(e.prenom, ' ', e.nom) AS etudiant, r.objet, r.numero_suivi
               FROM reclamation r
               JOIN demande d  ON d.numero_suivi = r.numero_suivi
               JOIN etudiant e ON e.numero_apogee = d.numero_apogee
              WHERE r.numero = ?"
        );
        $infos->execute([$numero]);
        $l = $infos->fetch();

        $html = Mailer::gabarit(
            'Réponse à votre réclamation',
            '<p>Bonjour ' . e($l['etudiant']) . ',</p>'
            . '<p>Le service a répondu à votre réclamation <strong>' . e($numero) . '</strong>'
            . ' (« ' . e($l['objet']) . ' », demande ' . e($l['numero_suivi']) . ') :</p>'
            . '<blockquote style="margin:16px 0;padding:12px 16px;background:#f3f6fc;border-left:4px solid #1e40af;">'
            . nl2br(e($reponse)) . '</blockquote>'
            . '<p>Vous pouvez suivre votre demande en ligne avec votre email et votre numéro de suivi.</p>'
        );
        $envoye = Mailer::envoyer($l['email_institutionnel'], 'Réponse à votre réclamation ' . $numero, $html);

        $bd->prepare('UPDATE reclamation SET email_envoye = ? WHERE numero = ?')->execute([$envoye ? 1 : 0, $numero]);
        return ['emailEnvoye' => $envoye];
    }
    /**
     * Demandes en attente du service de l'agent, regroupées par type par la page (ESCO-14 — étape 9).
     * Il ne voit que les documents de son service (RG-16) ; les relancées d'abord, puis les plus anciennes.
     */
    public function consulterDemandes(): array
    {
        return Demande::enAttente($this->codeService);
    }

    /** RG-16 : un agent ne traite que les documents de son service */
    public function peutTraiter(Demande $demande): bool
    {
        $type = TypeDocument::trouver($demande->codeTypeDocument);
        return $type !== null && $type->codeService === $this->codeService;
    }

    /**
     * Chemin du PDF généré, pour que l'agent le vérifie avant de décider (étape 10).
     * @return string|null null si la demande n'est pas de son service ou si le PDF ne peut pas être produit
     */
    public function telechargerDocument(Demande $demande): ?string
    {
        return $this->peutTraiter($demande) ? $demande->fichierPdf() : null;
    }

    /**
     * Valide une demande (étape 11, RG-06, RG-10, RG-17, RG-19, RG-25) : statut ACCEPTEE, PDF régénéré
     * avec le cachet et la signature, envoyé à l'étudiant par email, action inscrite au journal.
     * La décision reste enregistrée même si l'email échoue (email_envoye = 0).
     *
     * @return array ['decision' => bool, 'email' => bool]
     *               decision = false : la demande n'était plus en attente (déjà traitée)
     */
    public function valider(Demande $demande): array
    {
        $this->exigerService($demande);

        $bd = Database::getConnexion();
        $requete = $bd->prepare(
            "UPDATE demande SET statut = 'ACCEPTEE', date_decision = NOW(), id_agent_decision = ?
             WHERE numero_suivi = ? AND statut = 'EN_ATTENTE'"
        );
        $requete->execute([$this->id, $demande->numeroSuivi]);
        if ($requete->rowCount() === 0) {
            return ['decision' => false, 'email' => false];
        }
        $demande->statut       = 'ACCEPTEE';
        $demande->dateDecision = date('Y-m-d H:i:s');
        JournalAction::enregistrer($this, 'VALIDATION', $demande->numeroSuivi);

        $envoye = $this->envoyerDecision($demande);
        $this->noterEmail($demande, $envoye);
        return ['decision' => true, 'email' => $envoye];
    }

    /**
     * Refuse une demande (étape 11, RG-11, RG-19) : le motif et le message sont obligatoires ;
     * statut REFUSEE, email à l'étudiant avec le motif, action inscrite au journal.
     *
     * @throws InvalidArgumentException si le motif ou le message manque (RG-11)
     * @return array ['decision' => bool, 'email' => bool]
     */
    public function refuser(Demande $demande, int $idMotif, string $message): array
    {
        $this->exigerService($demande);

        $message = trim($message);
        $motif   = MotifRefus::trouver($idMotif);
        if ($motif === null || !$motif->actif || $message === '') {
            throw new InvalidArgumentException('Le motif et le message du refus sont obligatoires.');
        }

        $bd = Database::getConnexion();
        $requete = $bd->prepare(
            "UPDATE demande SET statut = 'REFUSEE', date_decision = NOW(), id_motif_refus = ?,
                    message_refus = ?, id_agent_decision = ?
             WHERE numero_suivi = ? AND statut = 'EN_ATTENTE'"
        );
        $requete->execute([$motif->id, $message, $this->id, $demande->numeroSuivi]);
        if ($requete->rowCount() === 0) {
            return ['decision' => false, 'email' => false];
        }
        $demande->statut       = 'REFUSEE';
        $demande->idMotifRefus = $motif->id;
        $demande->messageRefus = $message;
        JournalAction::enregistrer($this, 'REFUS', $demande->numeroSuivi);

        $envoye = $this->envoyerDecision($demande);
        $this->noterEmail($demande, $envoye);
        return ['decision' => true, 'email' => $envoye];
    }

    /**
     * Renvoie l'email d'une décision quand le premier envoi a échoué (email_envoye = 0).
     * La décision ne change pas. Un envoi réussi est inscrit au journal (RG-19).
     *
     * @return bool|null null : rien à renvoyer (demande en attente, ou email déjà reçu)
     */
    public function renvoyerEmail(Demande $demande): ?bool
    {
        $this->exigerService($demande);
        if (!$demande->emailARenvoyer()) {
            return null;
        }

        $envoye = $this->envoyerDecision($demande);
        $this->noterEmail($demande, $envoye);
        if ($envoye) {
            JournalAction::enregistrer($this, 'RENVOI_EMAIL', $demande->numeroSuivi);
        }
        return $envoye;
    }

    /** Envoie à l'étudiant l'email de la décision : le PDF si elle est acceptée, le motif si elle est refusée */
    private function envoyerDecision(Demande $demande): bool
    {
        $etudiant = Etudiant::trouver($demande->numeroApogee);
        if ($etudiant === null) {
            return false;
        }
        $document = $demande->getLibelleDocument();
        $debut    = '<p>Bonjour ' . e($etudiant->prenom) . ',</p>'
                  . '<p>Votre demande <strong>' . e($demande->numeroSuivi) . '</strong> (' . e($document) . ')';

        if ($demande->statut === 'ACCEPTEE') {
            $chemin = $demande->documentCachete();
            if ($chemin === null) {
                return false;
            }
            $html = Mailer::gabarit('Votre document est prêt',
                $debut . ' a été acceptée.</p>'
                . '<p>Vous trouverez votre document en pièce jointe.</p>');
            return Mailer::envoyer($etudiant->emailInstitutionnel, 'Votre document est prêt : ' . $document, $html, $chemin);
        }

        $motif = MotifRefus::trouver((int) $demande->idMotifRefus);
        $html  = Mailer::gabarit('Votre demande a été refusée',
            $debut . ' a été refusée.</p>'
            . '<p><strong>Motif :</strong> ' . e($motif?->libelle) . '</p>'
            . '<p>' . nl2br(e($demande->messageRefus)) . '</p>'
            . '<p>Si vous pensez que cette décision est une erreur, vous pouvez déposer une réclamation '
            . 'depuis la page « Suivre ma demande ».</p>');
        return Mailer::envoyer($etudiant->emailInstitutionnel, 'Votre demande a été refusée : ' . $document, $html);
    }

    /** Refuse (exception) toute action sur un document d'un autre service (RG-16) */
    private function exigerService(Demande $demande): void
    {
        if (!$this->peutTraiter($demande)) {
            throw new RuntimeException('Cette demande n’appartient pas au service de l’agent.');
        }
    }

    /** Enregistre si l'étudiant a bien reçu l'email de la décision */
    private function noterEmail(Demande $demande, bool $envoye): void
    {
        Database::getConnexion()
            ->prepare('UPDATE demande SET email_envoye = ? WHERE numero_suivi = ?')
            ->execute([$envoye ? 1 : 0, $demande->numeroSuivi]);
        $demande->emailEnvoye = $envoye;
    }
}
