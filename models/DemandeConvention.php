<?php
/**
 * DemandeConvention — demande de convention de stage (ESCO-9), traitée par le service des stages (RG-16).
 * Diagramme de classes : spécialisation de Demande ; entreprise, adresseEntreprise, villeEntreprise,
 * telephoneEntreprise, emailEntreprise, encadrantEntreprise, encadrantPedagogique, typeStage,
 * theme, dateDebut, dateFin.
 * Table : demande_convention.
 */
class DemandeConvention extends Demande
{
    /** Propriété (camelCase) => colonne de demande_convention */
    private const COLONNES = [
        'entreprise'           => 'entreprise',
        'adresseEntreprise'    => 'adresse_entreprise',
        'villeEntreprise'      => 'ville_entreprise',
        'telephoneEntreprise'  => 'telephone_entreprise',
        'emailEntreprise'      => 'email_entreprise',
        'encadrantEntreprise'  => 'encadrant_entreprise',
        'encadrantPedagogique' => 'encadrant_pedagogique',
        'typeStage'            => 'type_stage',
        'theme'                => 'theme',
        'dateDebut'            => 'date_debut',
        'dateFin'              => 'date_fin',
    ];

    public string $entreprise;
    public string $adresseEntreprise;
    public string $villeEntreprise;
    public string $telephoneEntreprise;
    public string $emailEntreprise;
    public string $encadrantEntreprise;
    public string $encadrantPedagogique;
    public string $typeStage;   // OBSERVATION, PFA ou PFE
    public string $theme;
    public string $dateDebut;
    public string $dateFin;

    protected function enregistrerDetails(array $donnees): void
    {
        $valeurs = [$this->numeroSuivi];
        foreach (self::COLONNES as $propriete => $colonne) {
            $this->$propriete = (string) $donnees[$colonne];
            $valeurs[] = $this->$propriete;
        }
        $colonnes = implode(', ', self::COLONNES);
        $marques  = implode(', ', array_fill(0, count(self::COLONNES) + 1, '?'));
        Database::getConnexion()
            ->prepare("INSERT INTO demande_convention (numero_suivi, $colonnes) VALUES ($marques)")
            ->execute($valeurs);
    }

    protected function chargerDetails(): void
    {
        $requete = Database::getConnexion()->prepare('SELECT * FROM demande_convention WHERE numero_suivi = ?');
        $requete->execute([$this->numeroSuivi]);
        $l = $requete->fetch() ?: [];
        foreach (self::COLONNES as $propriete => $colonne) {
            $this->$propriete = (string) ($l[$colonne] ?? '');
        }
    }

    /** Champs propres au document, pour la page de détail : libellé => valeur */
    public function details(): array
    {
        return parent::details() + [
            'Entreprise'             => $this->entreprise . ' · ' . $this->villeEntreprise,
            'Adresse'                => $this->adresseEntreprise,
            'Téléphone / email'      => $this->telephoneEntreprise . ' · ' . $this->emailEntreprise,
            'Encadrant entreprise'   => $this->encadrantEntreprise,
            'Encadrant pédagogique'  => $this->encadrantPedagogique,
            'Type de stage'          => $this->typeStage,
            'Thème'                  => $this->theme,
            'Période'                => date('d/m/Y', strtotime($this->dateDebut)) . ' au ' . date('d/m/Y', strtotime($this->dateFin)),
        ];
    }
}
