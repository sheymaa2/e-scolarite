<?php
/**
 * Agent — agent d'un service de l'école (spécialisation de Personnel).
 *
 * Diagramme de classes : Agent (hérite de Personnel), rattaché à un Service (SAE ou STAGES, RG-16).
 *
 * Les opérations du diagramme sont ajoutées par les tickets concernés :
 *   consulterDemandes : ESCO-14 (fait) ; consulterTableauDeBord : ESCO-17
 *   telechargerDocument, valider, refuser : ESCO-15 (fait) ; renvoyerEmail, relancerGeneration : ESCO-21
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
        $demande->statut = 'ACCEPTEE';
        JournalAction::enregistrer($this, 'VALIDATION', $demande->numeroSuivi);

        // Le PDF est regénéré maintenant que la demande est acceptée : le cachet apparaît (RG-25)
        $chemin   = $demande->genererDocument();
        $etudiant = Etudiant::trouver($demande->numeroApogee);
        $envoye   = false;
        if ($chemin !== null && $etudiant !== null) {
            $document = $demande->getLibelleDocument();
            $html = Mailer::gabarit('Votre document est prêt',
                '<p>Bonjour ' . e($etudiant->prenom) . ',</p>'
                . '<p>Votre demande <strong>' . e($demande->numeroSuivi) . '</strong> (' . e($document) . ') a été acceptée.</p>'
                . '<p>Vous trouverez votre document en pièce jointe.</p>');
            $envoye = Mailer::envoyer($etudiant->emailInstitutionnel, 'Votre document est prêt : ' . $document, $html, $chemin);
        }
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
        $demande->statut = 'REFUSEE';
        JournalAction::enregistrer($this, 'REFUS', $demande->numeroSuivi);

        $etudiant = Etudiant::trouver($demande->numeroApogee);
        $envoye   = false;
        if ($etudiant !== null) {
            $document = $demande->getLibelleDocument();
            $html = Mailer::gabarit('Votre demande a été refusée',
                '<p>Bonjour ' . e($etudiant->prenom) . ',</p>'
                . '<p>Votre demande <strong>' . e($demande->numeroSuivi) . '</strong> (' . e($document) . ') a été refusée.</p>'
                . '<p><strong>Motif :</strong> ' . e($motif->libelle) . '</p>'
                . '<p>' . nl2br(e($message)) . '</p>'
                . '<p>Si vous pensez que cette décision est une erreur, vous pouvez déposer une réclamation '
                . 'depuis la page « Suivre ma demande ».</p>');
            $envoye = Mailer::envoyer($etudiant->emailInstitutionnel, 'Votre demande a été refusée : ' . $document, $html);
        }
        $this->noterEmail($demande, $envoye);
        return ['decision' => true, 'email' => $envoye];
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
