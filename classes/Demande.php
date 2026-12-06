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
 * (estEnRetard : ESCO-14 ; peutReclamer : ESCO-12).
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
        $enRetard = $this->statut === 'EN_ATTENTE' && Administrateur::estEnRetard($this->dateDepot);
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
