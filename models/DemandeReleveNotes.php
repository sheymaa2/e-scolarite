<?php
/**
 * DemandeReleveNotes — demande de relevé de notes (ESCO-9).
 * Diagramme de classes : spécialisation de Demande ; anneeUniversitaire, semestres.
 * Tables : demande_releve_notes et demande_releve_notes_semestre (un semestre par ligne).
 * Possible seulement si des résultats sont publiés pour chaque semestre (RG-08).
 */
class DemandeReleveNotes extends Demande
{
    public string $anneeUniversitaire;
    /** @var string[] ex. ['S1', 'S2'] */
    public array $semestres = [];

    protected function enregistrerDetails(array $donnees): void
    {
        $this->anneeUniversitaire = $donnees['annee_universitaire'];
        $this->semestres          = $donnees['semestres'];

        $bd = Database::getConnexion();
        $bd->prepare('INSERT INTO demande_releve_notes (numero_suivi, annee_universitaire) VALUES (?, ?)')
           ->execute([$this->numeroSuivi, $this->anneeUniversitaire]);

        $requete = $bd->prepare('INSERT INTO demande_releve_notes_semestre (numero_suivi, semestre) VALUES (?, ?)');
        foreach ($this->semestres as $semestre) {
            $requete->execute([$this->numeroSuivi, $semestre]);
        }
    }

    protected function chargerDetails(): void
    {
        $bd = Database::getConnexion();
        $requete = $bd->prepare('SELECT annee_universitaire FROM demande_releve_notes WHERE numero_suivi = ?');
        $requete->execute([$this->numeroSuivi]);
        $this->anneeUniversitaire = (string) $requete->fetchColumn();

        $requete = $bd->prepare('SELECT semestre FROM demande_releve_notes_semestre WHERE numero_suivi = ? ORDER BY semestre');
        $requete->execute([$this->numeroSuivi]);
        $this->semestres = $requete->fetchAll(PDO::FETCH_COLUMN);
    }

    /** Champs propres au document, pour la page de détail : libellé => valeur */
    public function details(): array
    {
        return parent::details() + [
            'Année universitaire' => $this->anneeUniversitaire,
            'Semestre(s)'         => implode(', ', $this->semestres),
        ];
    }
}
