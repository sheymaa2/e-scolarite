<?php
/**
 * DemandeAttestationScolarite — demande d'attestation de scolarité (ESCO-9).
 * Diagramme de classes : spécialisation de Demande ; anneeUniversitaire, motif.
 * Table : demande_attestation_scolarite.
 */
class DemandeAttestationScolarite extends Demande
{
    public string $anneeUniversitaire;
    public ?string $motif = null;   // facultatif : bourse, visa, CNSS…

    protected function enregistrerDetails(array $donnees): void
    {
        $this->anneeUniversitaire = $donnees['annee_universitaire'];
        $this->motif              = $donnees['motif'] ?? null;
        Database::getConnexion()->prepare(
            'INSERT INTO demande_attestation_scolarite (numero_suivi, annee_universitaire, motif) VALUES (?, ?, ?)'
        )->execute([$this->numeroSuivi, $this->anneeUniversitaire, $this->motif]);
    }

    protected function chargerDetails(): void
    {
        $requete = Database::getConnexion()->prepare(
            'SELECT annee_universitaire, motif FROM demande_attestation_scolarite WHERE numero_suivi = ?'
        );
        $requete->execute([$this->numeroSuivi]);
        $l = $requete->fetch();
        $this->anneeUniversitaire = $l['annee_universitaire'] ?? '';
        $this->motif              = $l['motif'] ?? null;
    }

    /** Champs propres au document, pour la page de détail : libellé => valeur */
    public function details(): array
    {
        return parent::details() + [
            'Année universitaire' => $this->anneeUniversitaire,
            'Motif de la demande' => $this->motif ?: '—',
        ];
    }
}
