<?php
/**
 * Agent — agent d'un service de l'école (spécialisation de Personnel).
 *
 * Diagramme de classes : Agent (hérite de Personnel), rattaché à un Service (SAE ou STAGES, RG-16).
 *
 * Les opérations du diagramme sont ajoutées par les tickets concernés :
 *   consulterDemandes : ESCO-14 (fait) ; consulterTableauDeBord : ESCO-17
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
     * Demandes en attente du service de l'agent, regroupées par type par la page (ESCO-14 — étape 9).
     * Il ne voit que les documents de son service (RG-16) ; les relancées d'abord, puis les plus anciennes.
     */
    public function consulterDemandes(): array
    {
        return Demande::enAttente($this->codeService);
    }
}
