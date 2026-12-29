<?php
/**
 * DemandeAttestationReussite — demande d'attestation de réussite (ESCO-9).
 * Diagramme de classes : spécialisation de Demande ; anneeUniversitaire.
 * Table : demande_attestation_reussite. Possible seulement si des résultats sont publiés (RG-08).
 */
class DemandeAttestationReussite extends Demande
{
    public string $anneeUniversitaire;

    protected function enregistrerDetails(array $donnees): void
    {
        $this->anneeUniversitaire = $donnees['annee_universitaire'];
        Database::getConnexion()->prepare(
            'INSERT INTO demande_attestation_reussite (numero_suivi, annee_universitaire) VALUES (?, ?)'
        )->execute([$this->numeroSuivi, $this->anneeUniversitaire]);
    }

    protected function chargerDetails(): void
    {
        $requete = Database::getConnexion()->prepare(
            'SELECT annee_universitaire FROM demande_attestation_reussite WHERE numero_suivi = ?'
        );
        $requete->execute([$this->numeroSuivi]);
        $this->anneeUniversitaire = (string) $requete->fetchColumn();
    }

    /** Champs propres au document, pour la page de détail : libellé => valeur */
    public function details(): array
    {
        return parent::details() + [
            'Année universitaire' => $this->anneeUniversitaire,
        ];
    }
}
