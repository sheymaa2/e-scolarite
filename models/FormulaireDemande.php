<?php
/**
 * FormulaireDemande — contrôle du formulaire « Faire une demande » (ESCO-7, ESCO-8 ; tableau 7 de la spécification).
 *
 *   $formulaire = new FormulaireDemande();
 *   $formulaire->remplir($_POST);
 *   if ($formulaire->verifier()) {
 *       Lien::envoyer($formulaire->etudiant, $formulaire->donnees);
 *   }
 *   // sinon : $formulaire->erreurs (par champ) et $formulaire->echec (message général)
 */
class FormulaireDemande
{
    // Les 4 documents (RG-16), dans l'ordre du menu
    private const CODES_DOCUMENTS = ['ATTESTATION_SCOLARITE', 'ATTESTATION_REUSSITE', 'RELEVE_NOTES', 'CONVENTION_STAGE'];

    public const MOTIFS_SCOLARITE = [
        'bourse' => 'Bourse',
        'visa'   => 'Visa',
        'CNSS'   => 'CNSS',
        'banque' => 'Banque',
        'autre'  => 'Autre',
    ];

    public const SEMESTRES = ['S1' => 'Semestre 1', 'S2' => 'Semestre 2'];

    public const TYPES_STAGE = [
        'OBSERVATION' => 'Stage d’observation',
        'PFA'         => 'Projet de fin d’année (PFA)',
        'PFE'         => 'Projet de fin d’études (PFE)',
    ];

    /** Code du document => libellé */
    public array $documents = [];

    public string $anneeEnCours;
    public array $anneesReleve;     // en cours + 4 précédentes
    public array $anneesReussite;   // années terminées

    /** Valeurs saisies, réaffichées en cas d'erreur */
    public array $valeurs = [];

    /** Erreurs par champ, affichées sous le champ */
    public array $erreurs = [];

    /** Message général (identité non reconnue) */
    public ?string $echec = null;

    /** Étudiant reconnu, et données de la demande à garder dans lien.donnees_demande */
    public ?Etudiant $etudiant = null;
    public array $donnees = [];

    public function __construct()
    {
        foreach (self::CODES_DOCUMENTS as $code) {
            $this->documents[$code] = TypeDocument::trouver($code)->libelle;
        }
        $this->anneeEnCours   = Parametre::get('ANNEE_UNIVERSITAIRE', date('Y') . '-' . (date('Y') + 1));
        $this->anneesReleve   = $this->annees(5);
        $this->anneesReussite = array_slice($this->annees(6), 1);
    }

    /** Reçoit les valeurs du formulaire */
    public function remplir(array $post): void
    {
        $this->valeurs = array_map(fn($v) => is_array($v) ? $v : trim((string) $v), $post);
    }

    /** Contrôle les champs, puis l'identité, puis les règles RG-07 et RG-08 */
    public function verifier(): bool
    {
        $email  = mb_strtolower($this->champ('email'));
        $apogee = $this->champ('numero_apogee');
        $cin    = strtoupper(str_replace(' ', '', $this->champ('cin')));
        $this->valeurs['email'] = $email;
        $this->valeurs['cin']   = $cin;

        $this->erreurs = Etudiant::erreursIdentite($email, $apogee, $cin);
        $this->verifierDocument();
        if ($this->erreurs) {
            return false;
        }

        // RG-01 / RG-02 : les trois données ensemble, message neutre si elles ne correspondent pas
        $this->etudiant = Etudiant::verifierIdentite($email, $apogee, $cin);
        if ($this->etudiant === null) {
            $this->echec = Etudiant::MESSAGE_IDENTITE;
            $this->erreurs['identite'] = true;   // les trois champs passent en rouge, sans dire lequel est faux
            return false;
        }

        $this->verifierRegles();
        return !$this->erreurs;
    }

    /** Document choisi et ses champs propres (tableau 7) */
    private function verifierDocument(): void
    {
        $type          = $this->champ('type_document');
        $this->donnees = ['code_type_document' => $type];

        switch ($type) {
            case 'ATTESTATION_SCOLARITE':
                // Toujours pour l'année en cours ; le motif est facultatif
                $motif = $this->champ('motif');
                if ($motif !== '' && !isset(self::MOTIFS_SCOLARITE[$motif])) {
                    $this->erreurs['motif'] = 'Choisissez un motif dans la liste.';
                }
                $this->donnees += ['annee_universitaire' => $this->anneeEnCours, 'motif' => $motif !== '' ? $motif : null];
                break;

            case 'ATTESTATION_REUSSITE':
                $annee = $this->champ('annee_reussite');
                if (!in_array($annee, $this->anneesReussite, true)) {
                    $this->erreurs['annee_reussite'] = 'Choisissez l’année universitaire.';
                }
                $this->donnees += ['annee_universitaire' => $annee];
                break;

            case 'RELEVE_NOTES':
                $annee     = $this->champ('annee_releve');
                $semestres = array_values(array_intersect(array_keys(self::SEMESTRES), (array) ($this->valeurs['semestres'] ?? [])));
                if (!in_array($annee, $this->anneesReleve, true)) {
                    $this->erreurs['annee_releve'] = 'Choisissez l’année universitaire.';
                }
                if (!$semestres) {
                    $this->erreurs['semestres'] = 'Cochez au moins un semestre.';
                }
                $this->donnees += ['annee_universitaire' => $annee, 'semestres' => $semestres];
                break;

            case 'CONVENTION_STAGE':
                $this->donnees += $this->verifierConvention();
                break;

            default:
                $this->erreurs['type_document'] = 'Choisissez le document demandé.';
        }
    }

    /** Champs de la convention de stage */
    private function verifierConvention(): array
    {
        $d = [];

        // Champs texte obligatoires => longueur maximale (colonnes de demande_convention)
        $textes = [
            'entreprise'            => 150,
            'adresse_entreprise'    => 255,
            'ville_entreprise'      => 100,
            'encadrant_entreprise'  => 150,
            'encadrant_pedagogique' => 150,
            'theme'                 => 255,
        ];
        foreach ($textes as $nom => $max) {
            $d[$nom] = $this->champ($nom);
            if ($d[$nom] === '') {
                $this->erreurs[$nom] = 'Ce champ est obligatoire.';
            } elseif (mb_strlen($d[$nom]) > $max) {
                $this->erreurs[$nom] = "Ce champ ne doit pas dépasser $max caractères.";
            }
        }

        $d['telephone_entreprise'] = $this->champ('telephone_entreprise');
        if ($d['telephone_entreprise'] === '') {
            $this->erreurs['telephone_entreprise'] = 'Ce champ est obligatoire.';
        } elseif (!preg_match('/^\+?[0-9 .\-]{8,20}$/', $d['telephone_entreprise'])) {
            $this->erreurs['telephone_entreprise'] = 'Saisissez un numéro de téléphone valide, par exemple 0539 00 00 00.';
        }

        $d['email_entreprise'] = mb_strtolower($this->champ('email_entreprise'));
        if ($d['email_entreprise'] === '') {
            $this->erreurs['email_entreprise'] = 'Ce champ est obligatoire.';
        } elseif (!filter_var($d['email_entreprise'], FILTER_VALIDATE_EMAIL) || mb_strlen($d['email_entreprise']) > 150) {
            $this->erreurs['email_entreprise'] = 'Saisissez une adresse email valide.';
        }

        $d['type_stage'] = $this->champ('type_stage');
        if (!isset(self::TYPES_STAGE[$d['type_stage']])) {
            $this->erreurs['type_stage'] = 'Choisissez le type de stage.';
        }

        $d['date_debut'] = $this->champ('date_debut');
        $d['date_fin']   = $this->champ('date_fin');
        if (!dateValide($d['date_debut'])) {
            $this->erreurs['date_debut'] = 'Saisissez la date de début.';
        } elseif ($d['date_debut'] < date('Y-m-d')) {
            $this->erreurs['date_debut'] = 'La date de début ne peut pas être passée.';
        }
        if (!dateValide($d['date_fin'])) {
            $this->erreurs['date_fin'] = 'Saisissez la date de fin.';
        } elseif (!isset($this->erreurs['date_debut']) && $d['date_fin'] <= $d['date_debut']) {
            $this->erreurs['date_fin'] = 'La date de fin doit être après la date de début.';
        }
        return $d;
    }

    /** RG-07 et RG-08, une fois l'étudiant reconnu */
    private function verifierRegles(): void
    {
        $type = $this->donnees['code_type_document'];

        // RG-07 : une seule demande en attente par document
        if ($this->etudiant->aUneDemandeEnAttente($type)) {
            $this->erreurs['type_document'] = 'Vous avez déjà une demande en attente pour ce document. '
                                      . 'Vous pourrez en faire une nouvelle quand elle aura été traitée.';
        }

        // RG-08 : relevé de notes et attestation de réussite seulement si des résultats sont publiés
        if ($type === 'ATTESTATION_REUSSITE' && !$this->etudiant->aDesResultats($this->donnees['annee_universitaire'])) {
            $this->erreurs['annee_reussite'] = 'Aucun résultat n’est publié pour l’année '
                                       . $this->donnees['annee_universitaire'] . '.';
        }
        if ($type === 'RELEVE_NOTES') {
            $manquants = $this->etudiant->semestresSansResultat($this->donnees['annee_universitaire'], $this->donnees['semestres']);
            if ($manquants) {
                $this->erreurs['semestres'] = 'Aucun résultat n’est publié pour '
                    . (count($manquants) > 1 ? 'les semestres ' : 'le semestre ')
                    . implode(' et ', $manquants) . ' de l’année ' . $this->donnees['annee_universitaire'] . '.';
            }
        }
    }

    /** Texte saisi ; un texte mal encodé (pas en UTF-8) est ignoré */
    private function champ(string $nom): string
    {
        $texte = $this->valeurs[$nom] ?? '';
        return is_string($texte) && mb_check_encoding($texte, 'UTF-8') ? $texte : '';
    }

    /** L'année en cours puis les précédentes ('2026-2027', '2025-2026'…) */
    private function annees(int $nombre): array
    {
        $debut  = (int) substr($this->anneeEnCours, 0, 4);
        $annees = [];
        for ($i = 0; $i < $nombre; $i++) {
            $annees[] = ($debut - $i) . '-' . ($debut - $i + 1);
        }
        return $annees;
    }
}
