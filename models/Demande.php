<?php
/**
 * Demande — demande d'un document par un étudiant (classe abstraite, ESCO-9).
 *
 * Diagramme de classes : Demande
 *   numeroSuivi, dateDepot, statut : StatutDemande, cheminPdf, dateGeneration,
 *   dateDecision, messageRefus, relancee, emailEnvoye
 *   genererDocument() : String
 * Spécialisations (une table chacune) : DemandeAttestationScolarite,
 * DemandeAttestationReussite, DemandeReleveNotes, DemandeConvention.
 *
 * Une demande est créée UNIQUEMENT par Lien::confirmer() (RG-04), au clic sur le lien
 * de confirmation. Elle part au statut EN_ATTENTE.
 *
 *   $demande = Demande::trouver('DEM-2026-0042-K7Q');   // objet de la bonne sous-classe
 *   $demande->numeroSuivi; $demande->statut; $demande->cheminPdf;
 *
 * Les autres opérations du diagramme sont ajoutées par les tickets concernés
 * (estEnRetard : ESCO-14, fait ; peutReclamer : ESCO-12).
 */
abstract class Demande
{
    /** Sous-classe de chaque type de document (RG-16) */
    public const CLASSES = [
        'ATTESTATION_SCOLARITE' => DemandeAttestationScolarite::class,
        'ATTESTATION_REUSSITE'  => DemandeAttestationReussite::class,
        'RELEVE_NOTES'          => DemandeReleveNotes::class,
        'CONVENTION_STAGE'      => DemandeConvention::class,
    ];

    /** Libellés des statuts, affichés toujours avec leur couleur (classes CSS statut-…) */
    public const LIBELLES_STATUTS = [
        'EN_ATTENTE' => 'En attente',
        'ACCEPTEE'   => 'Acceptée',
        'REFUSEE'    => 'Refusée',
    ];

    public string $numeroSuivi;
    public int $numeroApogee;
    public string $jetonConfirmation;
    public string $codeTypeDocument;
    public int $versionModele;
    public string $dateDepot;
    public string $statut;
    public ?string $cheminPdf = null;
    public ?string $dateGeneration = null;
    public ?string $dateDecision = null;
    public ?int $idMotifRefus = null;
    public ?string $messageRefus = null;
    public ?int $idAgentDecision = null;
    public bool $relancee = false;
    public bool $emailEnvoye = false;

    /** Enregistre les champs propres au document dans la table de la sous-classe */
    abstract protected function enregistrerDetails(array $donnees): void;

    /** Charge les champs propres au document depuis la table de la sous-classe */
    abstract protected function chargerDetails(): void;

    /**
     * Crée la demande EN_ATTENTE et son numéro de suivi (appelée par Lien::confirmer,
     * dans sa transaction). La demande garde la version du modèle actif à ce moment-là.
     *
     * @param array $donnees le document et ses champs propres (lien.donnees_demande)
     */
    public static function creer(Etudiant $etudiant, array $donnees, string $jetonConfirmation): Demande
    {
        $code   = $donnees['code_type_document'];
        $classe = self::CLASSES[$code] ?? null;
        $modele = TypeDocument::trouver($code)?->getModeleActif();
        if ($classe === null || $modele === null) {
            throw new RuntimeException('Document inconnu ou sans modèle actif : ' . $code);
        }

        /** @var Demande $demande */
        $demande = new $classe();
        $demande->numeroSuivi       = self::nouveauNumeroSuivi();
        $demande->numeroApogee      = $etudiant->numeroApogee;
        $demande->jetonConfirmation = $jetonConfirmation;
        $demande->codeTypeDocument  = $code;
        $demande->versionModele     = $modele->version;
        $demande->dateDepot         = date('Y-m-d H:i:s');
        $demande->statut            = 'EN_ATTENTE';

        $requete = Database::getConnexion()->prepare(
            "INSERT INTO demande (numero_suivi, numero_apogee, jeton_confirmation, code_type_document,
                                  version_modele, date_depot, statut)
             VALUES (?, ?, ?, ?, ?, ?, 'EN_ATTENTE')"
        );
        $requete->execute([
            $demande->numeroSuivi, $demande->numeroApogee, $demande->jetonConfirmation,
            $demande->codeTypeDocument, $demande->versionModele, $demande->dateDepot,
        ]);

        $demande->enregistrerDetails($donnees);
        return $demande;
    }

    /** Envoie à l'étudiant son numéro de suivi, juste après la confirmation */
    public function envoyerNumeroSuivi(): bool
    {
        $etudiant = Etudiant::trouver($this->numeroApogee);
        return Mailer::envoyer(
            $etudiant->emailInstitutionnel,
            'Demande enregistrée ' . $this->numeroSuivi . ' — e-Scolarité',
            Mailer::gabarit('Votre demande est enregistrée',
                '<p>Bonjour ' . e($etudiant->prenom) . ',</p>'
                . '<p>Votre demande <strong>' . e(deDocument($this->getLibelleDocument())) . '</strong> a bien été envoyée au service. '
                . 'Elle est <strong>en attente</strong> de traitement.</p>'
                . '<p>Votre numéro de suivi : <strong style="font-size:18px;">' . e($this->numeroSuivi) . '</strong></p>'
                . '<p>Gardez-le : avec votre email, il permet de suivre la demande sur la plateforme '
                . '(« Suivre ma demande »). Vous recevrez un autre email quand le service l’aura traitée.</p>'
            )
        );
    }

    /** Une demande par son numéro de suivi, avec ses champs propres ; null si elle n'existe pas */
    public static function trouver(string $numeroSuivi): ?Demande
    {
        $requete = Database::getConnexion()->prepare('SELECT * FROM demande WHERE numero_suivi = ?');
        $requete->execute([$numeroSuivi]);
        $l = $requete->fetch();
        if (!$l || !isset(self::CLASSES[$l['code_type_document']])) {
            return null;
        }

        $classe = self::CLASSES[$l['code_type_document']];
        /** @var Demande $d */
        $d = new $classe();
        $d->numeroSuivi       = $l['numero_suivi'];
        $d->numeroApogee      = (int) $l['numero_apogee'];
        $d->jetonConfirmation = $l['jeton_confirmation'];
        $d->codeTypeDocument  = $l['code_type_document'];
        $d->versionModele     = (int) $l['version_modele'];
        $d->dateDepot         = $l['date_depot'];
        $d->statut            = $l['statut'];
        $d->cheminPdf         = $l['chemin_pdf'];
        $d->dateGeneration    = $l['date_generation'];
        $d->dateDecision      = $l['date_decision'];
        $d->idMotifRefus      = $l['id_motif_refus'] !== null ? (int) $l['id_motif_refus'] : null;
        $d->messageRefus      = $l['message_refus'];
        $d->idAgentDecision   = $l['id_agent_decision'] !== null ? (int) $l['id_agent_decision'] : null;
        $d->relancee          = (bool) $l['relancee'];
        $d->emailEnvoye       = (bool) $l['email_envoye'];
        $d->chargerDetails();
        return $d;
    }

    /**
     * Produit le PDF de la demande avec le modèle de sa version (ESCO-10, section 10) et
     * enregistre son chemin. Le PDF est produit dès la confirmation : l'agent le vérifie,
     * puis il est joint à l'email quand la demande est validée (RG-17).
     *
     * @return string|null le chemin du PDF, ou null si la génération a échoué
     *                     (la demande reste valable ; l'erreur va dans le journal PHP)
     */
    public function genererDocument(): ?string
    {
        try {
            $requete = Database::getConnexion()->prepare(
                'SELECT * FROM modele WHERE code_type_document = ? AND version = ?'
            );
            $requete->execute([$this->codeTypeDocument, $this->versionModele]);
            $chemin = Modele::depuisLigne($requete->fetch())->produirePdf($this);
        } catch (Throwable $erreur) {
            error_log('[e-Scolarité] PDF non généré pour ' . $this->numeroSuivi . ' : ' . $erreur->getMessage());
            return null;
        }

        $requete = Database::getConnexion()->prepare(
            'UPDATE demande SET chemin_pdf = ?, date_generation = NOW() WHERE numero_suivi = ?'
        );
        $requete->execute([$chemin, $this->numeroSuivi]);
        $this->cheminPdf      = $chemin;
        $this->dateGeneration = date('Y-m-d H:i:s');
        return $chemin;
    }
        /**
     * RG-13 et RG-15 : pourquoi une réclamation est-elle impossible sur cette demande ?
     * Retourne le message à afficher à l'étudiant, ou null si la réclamation est possible.
     * (Méthode d'aide, absente du diagramme : à signaler à la mêlée.)
     */
    public function motifReclamationImpossible(): ?string
    {
        // RG-15 : une seule réclamation ouverte par demande
        if (Reclamation::ouverteDeLaDemande($this->numeroSuivi) !== null) {
            return 'Une réclamation est déjà ouverte pour cette demande.';
        }
        // RG-13 : demande refusée, ou en attente et en retard (RG-12)
        // À remplacer par $this->estEnRetard() quand Demande::estEnRetard sera fusionnée (ESCO-14)
            $refusee  = $this->statut === 'REFUSEE';
             $enRetard = $this->statut === 'EN_ATTENTE' && self::estEnRetard($this->dateDepot);
        if (!$refusee && !$enRetard) {
            return 'Une réclamation n’est possible que si la demande est refusée ou en retard.';
        }
        return null;
    }

    /** RG-13, RG-15 : l'étudiant peut-il déposer une réclamation sur cette demande ? */
    public function peutReclamer(): bool
    {
        return $this->motifReclamationImpossible() === null;
    }
    /**
     * Chemin absolu du PDF de la demande, prêt à être téléchargé (ESCO-15 — étape 10).
     * Si le PDF n'existe pas encore (ou plus), il est produit à la demande.
     *
     * @return string|null null si le PDF ne peut pas être produit
     */
    public function fichierPdf(): ?string
    {
        $chemin = $this->cheminPdf !== null ? __DIR__ . '/../' . $this->cheminPdf : null;
        if ($chemin === null || !is_file($chemin)) {
            if ($this->genererDocument() === null) {
                return null;
            }
            $chemin = __DIR__ . '/../' . $this->cheminPdf;
        }
        return is_file($chemin) ? $chemin : null;
    }

    /**
     * PDF avec le cachet et la signature, joint à l'email d'acceptation (RG-25). Le PDF produit avant
     * la décision n'a pas de cachet : il est refait. Celui produit après la décision est gardé tel quel.
     *
     * @return string|null null si le PDF ne peut pas être produit
     */
    public function documentCachete(): ?string
    {
        $fait = $this->dateGeneration !== null && $this->dateDecision !== null && $this->dateGeneration > $this->dateDecision
            && $this->cheminPdf !== null && is_file(__DIR__ . '/../' . $this->cheminPdf);
        return $fait ? $this->cheminPdf : $this->genererDocument();
    }

    /** L'email de la décision n'est pas parti : l'agent peut le renvoyer */
    public function emailARenvoyer(): bool
    {
        return $this->statut !== 'EN_ATTENTE' && !$this->emailEnvoye;
    }

    /**
     * Historique des demandes TRAITÉES (acceptées ou refusées), avec filtres (ESCO-18 — étape 15).
     * Les plus récemment traitées d'abord.
     *
     * @param array       $filtres      clés facultatives :
     *                                  'type'     code du document (ex. 'RELEVE_NOTES')
     *                                  'statut'   'ACCEPTEE' ou 'REFUSEE'
     *                                  'du', 'au' période de la décision (AAAA-MM-JJ, bornes incluses)
     *                                  'etudiant' nom, prénom, N° Apogée ou email (recherche partielle)
     * @param string|null $codeService  service de l'agent connecté : il ne voit que ses documents
     *                                  (RG-16) ; null pour l'administrateur (tous les services)
     * @return array ['lignes' => [...], 'total' => nombre de demandes trouvées]
     */
    public static function historique(array $filtres, ?string $codeService, int $page = 1, int $parPage = 20): array
    {
        $conditions = ["d.statut IN ('ACCEPTEE', 'REFUSEE')"];
        $parametres = [];

        if ($codeService !== null) {
            $conditions[] = 't.code_service = ?';
            $parametres[] = $codeService;
        }
        if (!empty($filtres['type'])) {
            $conditions[] = 'd.code_type_document = ?';
            $parametres[] = $filtres['type'];
        }
        if (!empty($filtres['statut'])) {
            $conditions[] = 'd.statut = ?';
            $parametres[] = $filtres['statut'];
        }
        if (!empty($filtres['du'])) {
            $conditions[] = 'd.date_decision >= ?';
            $parametres[] = $filtres['du'] . ' 00:00:00';
        }
        if (!empty($filtres['au'])) {
            $conditions[] = 'd.date_decision < ? + INTERVAL 1 DAY';   // le jour « au » est inclus
            $parametres[] = $filtres['au'];
        }
        if (!empty($filtres['etudiant'])) {
            // % et _ tapés par l'utilisateur sont cherchés tels quels
            $motif = '%' . addcslashes($filtres['etudiant'], '%_\\') . '%';
            $conditions[] = "(CONCAT(e.prenom, ' ', e.nom) LIKE ? OR CONCAT(e.nom, ' ', e.prenom) LIKE ?
                              OR e.email_institutionnel LIKE ? OR CAST(e.numero_apogee AS CHAR) LIKE ?)";
            array_push($parametres, $motif, $motif, $motif, $motif);
        }

        $depuis = 'FROM demande d
                   JOIN etudiant e ON e.numero_apogee = d.numero_apogee
                   JOIN type_document t ON t.code = d.code_type_document
                   JOIN service s ON s.code = t.code_service
                   LEFT JOIN personnel p ON p.id = d.id_agent_decision
                   LEFT JOIN motif_refus m ON m.id = d.id_motif_refus
                   WHERE ' . implode(' AND ', $conditions);

        $bd = Database::getConnexion();
        $compte = $bd->prepare("SELECT COUNT(*) $depuis");
        $compte->execute($parametres);
        $total = (int) $compte->fetchColumn();

        $requete = $bd->prepare(
            "SELECT d.numero_suivi, d.statut, d.date_depot, d.date_decision, d.code_type_document, d.email_envoye,
                    t.libelle AS type_document, s.nom AS service,
                    e.numero_apogee, CONCAT(e.prenom, ' ', e.nom) AS etudiant,
                    p.nom AS agent, m.libelle AS motif_refus
             $depuis
             ORDER BY d.date_decision DESC, d.numero_suivi DESC
             LIMIT ? OFFSET ?"
        );
        foreach ($parametres as $i => $valeur) {
            $requete->bindValue($i + 1, $valeur);
        }
        $requete->bindValue(count($parametres) + 1, $parPage, PDO::PARAM_INT);
        $requete->bindValue(count($parametres) + 2, ($page - 1) * $parPage, PDO::PARAM_INT);
        $requete->execute();

        return ['lignes' => $requete->fetchAll(), 'total' => $total];
    }

    /**
     * Demandes EN ATTENTE à traiter (ESCO-14 — étape 9, RG-12, RG-16).
     * Les demandes relancées par l'administrateur (ESCO-20) viennent en tête, puis les plus
     * anciennes d'abord. Chaque ligne contient en plus : jours_ouvrables et en_retard.
     *
     * @param string|null $codeService service de l'agent connecté : il ne voit que ses documents
     *                                 (RG-16) ; null pour l'administrateur (tous les services)
     * @return array lignes : numero_suivi, date_depot, relancee, code_type_document, type_document,
     *               service, numero_apogee, etudiant, reclamation_ouverte, jours_ouvrables, en_retard
     */
    public static function enAttente(?string $codeService): array
    {
        $conditions = ["d.statut = 'EN_ATTENTE'"];
        $parametres = [];
        if ($codeService !== null) {
            $conditions[] = 't.code_service = ?';
            $parametres[] = $codeService;
        }

        $requete = Database::getConnexion()->prepare(
            "SELECT d.numero_suivi, d.date_depot, d.relancee, d.code_type_document,
                    t.libelle AS type_document, s.nom AS service,
                    e.numero_apogee, CONCAT(e.prenom, ' ', e.nom) AS etudiant,
                    EXISTS (SELECT 1 FROM reclamation r
                            WHERE r.numero_suivi = d.numero_suivi AND r.statut = 'OUVERTE') AS reclamation_ouverte
             FROM demande d
             JOIN etudiant e ON e.numero_apogee = d.numero_apogee
             JOIN type_document t ON t.code = d.code_type_document
             JOIN service s ON s.code = t.code_service
             WHERE " . implode(' AND ', $conditions) . "
             ORDER BY d.relancee DESC, d.date_depot ASC, d.numero_suivi"
        );
        $requete->execute($parametres);

        $delai = self::delaiRetard();
        return array_map(function (array $l) use ($delai): array {
            $l['relancee']            = (bool) $l['relancee'];
            $l['reclamation_ouverte'] = (bool) $l['reclamation_ouverte'];
            $l['jours_ouvrables'] = self::joursOuvrables($l['date_depot']);
            $l['en_retard']       = $l['jours_ouvrables'] > $delai;
            return $l;
        }, $requete->fetchAll());
    }

    /** RG-12 : une demande est en retard quand elle attend depuis plus de DELAI_RETARD_JOURS jours ouvrables */
    public static function estEnRetard(string $dateDepot): bool
    {
        return self::joursOuvrables($dateDepot) > self::delaiRetard();
    }

    /**
     * Nombre de jours ouvrables écoulés depuis le dépôt : samedis, dimanches et JOURS_FERIES
     * (table parametre) exclus ; le jour du dépôt n'est pas compté.
     */
    public static function joursOuvrables(string $dateDepot): int
    {
        $feries = array_filter(array_map('trim', explode(',', (string) Parametre::get('JOURS_FERIES', ''))));

        $jour       = new DateTime(substr($dateDepot, 0, 10));
        $aujourdhui = new DateTime('today');
        $nombre     = 0;
        while ($jour < $aujourdhui) {
            $jour->modify('+1 day');
            if ((int) $jour->format('N') <= 5 && !in_array($jour->format('Y-m-d'), $feries, true)) {
                $nombre++;
            }
        }
        return $nombre;
    }

    /** Délai de retard en jours ouvrables (paramètre DELAI_RETARD_JOURS, 5 par défaut) */
    private static function delaiRetard(): int
    {
        return (int) Parametre::get('DELAI_RETARD_JOURS', '5');
    }

    /** Informations saisies par l'étudiant, pour la page de détail ; complétées par chaque type de demande */
    public function details(): array
    {
        return ['Document' => $this->getLibelleDocument()];
    }

    /** Libellé du document demandé (ex. « Relevé de notes ») */
    public function getLibelleDocument(): string
    {
        return TypeDocument::trouver($this->codeTypeDocument)->libelle;
    }

    /**
     * Nouveau numéro de suivi : DEM-<année>-<numéro d'ordre sur 4 chiffres>-<3 caractères>.
     * Ex. DEM-2026-0047-X4P. Le numéro d'ordre suit le plus grand de l'année ; les 3 caractères
     * aléatoires rendent le numéro impossible à deviner à partir d'un autre (suivi par numéro).
     * À appeler dans une transaction : FOR UPDATE évite deux fois le même numéro d'ordre.
     */
    private static function nouveauNumeroSuivi(): string
    {
        $annee   = date('Y');
        $requete = Database::getConnexion()->prepare(
            "SELECT MAX(CAST(SUBSTRING(numero_suivi, 10, 4) AS UNSIGNED))
             FROM demande WHERE numero_suivi LIKE ? FOR UPDATE"
        );
        $requete->execute(['DEM-' . $annee . '-%']);
        $ordre = (int) $requete->fetchColumn() + 1;

        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';   // sans 0/O ni 1/I, faciles à confondre
        $suffixe  = '';
        for ($i = 0; $i < 3; $i++) {
            $suffixe .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        return sprintf('DEM-%s-%04d-%s', $annee, $ordre, $suffixe);
    }
}
