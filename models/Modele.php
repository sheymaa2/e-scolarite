<?php
/**
 * Modele — modèle d'un document (section 10 de la spécification, RG-09).
 *
 * Diagramme de classes : Modele
 *   version, texte, entete, imageCachet, imageSignature, signataire, actif, dateMiseAJour
 *   produirePdf(d : Demande) : String
 *
 * modele.texte contient le chemin du fichier HTML du document
 * (templates/documents/...). Ce fichier contient des repères {{nom}},
 * remplacés par les données de la base au moment de la génération.
 *
 *   $modele = TypeDocument::trouver($codeType)->getModeleActif();
 *   $chemin = $modele->produirePdf($demande);   // 'storage/documents/....pdf'
 */
class Modele
{
    public string $codeTypeDocument;
    public int $version;
    public string $texte;
    public string $entete;
    public ?string $imageCachet;
    public ?string $imageSignature;
    public string $signataire;
    public bool $actif;
    public string $dateMiseAJour;

    private const NOMS_FICHIERS = [
        'ATTESTATION_SCOLARITE' => 'Attestation_de_scolarite',
        'ATTESTATION_REUSSITE'  => 'Attestation_de_reussite',
        'RELEVE_NOTES'          => 'Releve_de_notes',
        'CONVENTION_STAGE'      => 'Convention_de_stage',
    ];

    public static function depuisLigne(array $l): Modele
    {
        $m = new Modele();
        $m->codeTypeDocument = $l['code_type_document'];
        $m->version          = (int) $l['version'];
        $m->texte            = $l['texte'];
        $m->entete           = $l['entete'];
        $m->imageCachet      = $l['image_cachet'];
        $m->imageSignature   = $l['image_signature'];
        $m->signataire       = $l['signataire'];
        $m->actif            = (bool) $l['actif'];
        $m->dateMiseAJour    = $l['date_mise_a_jour'];
        return $m;
    }

    /**
     * Produit le PDF d'une demande et renvoie son chemin (à mettre dans demande.chemin_pdf).
     *
     * @param Demande|object|string $d la demande (objet avec la propriété numeroSuivi)
     *                                 ou directement son numéro de suivi
     */
    public function produirePdf($d): string
    {
        $numeroSuivi = is_string($d) ? $d : $d->numeroSuivi;
        $donnees = $this->donnees($numeroSuivi);

        $fichierModele = __DIR__ . '/../' . $this->texte;
        if (!is_file($fichierModele)) {
            throw new RuntimeException('Modèle introuvable : ' . $this->texte);
        }
        $html = file_get_contents($fichierModele);

        // Les valeurs sont échappées ; seules les clés finissant par _html contiennent du HTML préparé ici
        $html = preg_replace_callback('/\{\{(\w+)\}\}/', function ($m) use ($donnees) {
            $valeur = $donnees[$m[1]] ?? '';
            return str_ends_with($m[1], '_html') ? $valeur : e((string) $valeur);
        }, $html);

        $nom = (self::NOMS_FICHIERS[$this->codeTypeDocument] ?? 'Document') . '_' . substr($numeroSuivi, 0, 13) . '.pdf';
        return PdfGenerator::generer($html, $nom);
    }

    /** Rassemble toutes les données à placer dans le document */
    private function donnees(string $numeroSuivi): array
    {
        $bd = Database::getConnexion();

        $requete = $bd->prepare(
            'SELECT d.*, e.*, t.libelle AS libelle_document, s.nom AS nom_service
             FROM demande d
             JOIN etudiant e ON e.numero_apogee = d.numero_apogee
             JOIN type_document t ON t.code = d.code_type_document
             JOIN service s ON s.code = t.code_service
             WHERE d.numero_suivi = ?'
        );
        $requete->execute([$numeroSuivi]);
        $l = $requete->fetch();
        if (!$l) {
            throw new RuntimeException('Demande introuvable : ' . $numeroSuivi);
        }

        $p = Parametre::tous();
        $donnees = [
            'entete'               => $this->entete,
            'logo_html'            => '<img class="logo" src="' . PdfGenerator::image('assets/img/logo-ensa.png') . '" alt="">',
            'ecole_nom'            => $p['ECOLE_NOM'] ?? '',
            'ecole_adresse'        => $p['ECOLE_ADRESSE'] ?? '',
            'ecole_telephone'      => $p['ECOLE_TELEPHONE'] ?? '',
            'ecole_email'          => $p['ECOLE_EMAIL'] ?? '',
            'ecole_site_web'       => $p['ECOLE_SITE_WEB'] ?? '',
            'nom_directeur'        => $p['NOM_DIRECTEUR'] ?? '',
            'signataire'           => $this->signataire,
            'reference'            => substr($numeroSuivi, 0, 13),
            'date_delivrance'      => date('d/m/Y'),
            'nom'                  => mb_strtoupper($l['nom']),
            'prenom'               => $l['prenom'],
            'cin'                  => $l['cin'],
            'cne'                  => $l['cne'],
            'numero_apogee'        => $l['numero_apogee'],
            'date_naissance'       => date('d/m/Y', strtotime($l['date_naissance'])),
            'lieu_naissance'       => $l['lieu_naissance'],
            'filiere'              => $l['filiere'],
            'cycle'                => $l['cycle'],
            'annee_etudes'         => $l['annee_etudes'],
            'diplome'              => $l['diplome'],
            'nom_service'          => $l['nom_service'],
            'cachet_signature_html'=> $this->cachetSignature($l['statut'] === 'ACCEPTEE'),
        ];

        switch ($l['code_type_document']) {
            case 'ATTESTATION_SCOLARITE':
                $donnees += $this->ligne('SELECT * FROM demande_attestation_scolarite WHERE numero_suivi = ?', $numeroSuivi);
                break;

            case 'ATTESTATION_REUSSITE':
                $donnees += $this->ligne('SELECT * FROM demande_attestation_reussite WHERE numero_suivi = ?', $numeroSuivi);
                $donnees['moyenne'] = $this->moyenne($l['numero_apogee'], $donnees['annee_universitaire'] ?? '', null);
                break;

            case 'RELEVE_NOTES':
                $donnees += $this->ligne('SELECT * FROM demande_releve_notes WHERE numero_suivi = ?', $numeroSuivi);
                $sem = $bd->prepare('SELECT semestre FROM demande_releve_notes_semestre WHERE numero_suivi = ? ORDER BY semestre');
                $sem->execute([$numeroSuivi]);
                $semestres = $sem->fetchAll(PDO::FETCH_COLUMN);
                $donnees['semestres']         = implode(', ', $semestres);
                $donnees['lignes_notes_html'] = $this->lignesNotes($l['numero_apogee'], $donnees['annee_universitaire'], $semestres);
                $donnees['moyenne']           = $this->moyenne($l['numero_apogee'], $donnees['annee_universitaire'], $semestres);
                break;

            case 'CONVENTION_STAGE':
                $donnees += $this->ligne('SELECT * FROM demande_convention WHERE numero_suivi = ?', $numeroSuivi);
                $donnees['type_stage'] = ['OBSERVATION' => 'Stage d’observation', 'PFA' => 'Projet de fin d’année (PFA)', 'PFE' => 'Projet de fin d’études (PFE)'][$donnees['type_stage']] ?? $donnees['type_stage'];
                $donnees['date_debut'] = date('d/m/Y', strtotime($donnees['date_debut']));
                $donnees['date_fin']   = date('d/m/Y', strtotime($donnees['date_fin']));
                break;
        }
        return $donnees;
    }

    private function ligne(string $sql, string $numeroSuivi): array
    {
        $requete = Database::getConnexion()->prepare($sql);
        $requete->execute([$numeroSuivi]);
        return $requete->fetch() ?: [];
    }

    /** Lignes du tableau des notes, seulement pour les semestres demandés */
    private function lignesNotes(int $apogee, string $annee, array $semestres): string
    {
        if (!$semestres) {
            return '';
        }
        $marques = implode(',', array_fill(0, count($semestres), '?'));
        $requete = Database::getConnexion()->prepare(
            "SELECT semestre, module, note, resultat, session FROM resultat
             WHERE numero_apogee = ? AND annee_universitaire = ? AND semestre IN ($marques)
             ORDER BY semestre, module"
        );
        $requete->execute(array_merge([$apogee, $annee], $semestres));

        $libelles = ['VALIDE' => 'Validé', 'ACQUIS' => 'Acquis par compensation', 'NON_VALIDE' => 'Non validé'];
        $html = '';
        foreach ($requete->fetchAll() as $r) {
            $html .= '<tr><td>' . e($r['semestre']) . '</td><td>' . e($r['module']) . '</td>'
                   . '<td class="num">' . number_format((float) $r['note'], 2, ',', '') . '</td>'
                   . '<td>' . e($libelles[$r['resultat']] ?? $r['resultat']) . '</td>'
                   . '<td>' . e($r['session']) . '</td></tr>';
        }
        return $html;
    }

    private function moyenne(int $apogee, string $annee, ?array $semestres): string
    {
        $sql = 'SELECT AVG(note + points_jury) FROM resultat WHERE numero_apogee = ? AND annee_universitaire = ?';
        $params = [$apogee, $annee];
        if ($semestres) {
            $sql .= ' AND semestre IN (' . implode(',', array_fill(0, count($semestres), '?')) . ')';
            $params = array_merge($params, $semestres);
        }
        $requete = Database::getConnexion()->prepare($sql);
        $requete->execute($params);
        $m = $requete->fetchColumn();
        return $m === null ? '' : number_format((float) $m, 2, ',', '') . ' / 20';
    }

    /**
     * Bloc signature (RG-25) : le cachet de l'École et la signature du responsable
     * ne sont apposés que sur une demande validée (statut ACCEPTEE).
     * Avant la validation, le PDF sert seulement à la vérification par l'agent.
     */
    private function cachetSignature(bool $valide): string
    {
        $directeur = Parametre::get('NOM_DIRECTEUR', '');
        $html = '<div class="signature"><p>' . e($this->signataire)
              . ($directeur !== '' ? '<br><b>' . e($directeur) . '</b>' : '') . '</p>';
        if (!$valide) {
            return $html . '<p class="attente">Document en attente de validation</p></div>';
        }
        if ($this->imageCachet) {
            $html .= '<img class="cachet" src="' . PdfGenerator::image($this->imageCachet) . '" alt="">';
        }
        if ($this->imageSignature) {
            $html .= '<img class="sign" src="' . PdfGenerator::image($this->imageSignature) . '" alt="">';
        }
        return $html . '</div>';
    }
}
