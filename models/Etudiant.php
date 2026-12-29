<?php
/**
 * Etudiant — étudiant inscrit à l'École (ESCO-8 — étape 3 de la spécification).
 *
 * Diagramme de classes : Etudiant
 *   numeroApogee, cin, cne, nom, prenom, emailInstitutionnel, dateNaissance,
 *   lieuNaissance, filiere, cycle, anneeEtudes, diplome
 *   verifierIdentite(email, apogee, cin) : Etudiant
 *
 * Utilisation (FormulaireDemande) :
 *
 *   $etudiant = Etudiant::verifierIdentite($email, $apogee, $cin);
 *   if ($etudiant === null) {
 *       $message = Etudiant::MESSAGE_IDENTITE;            // RG-02 : message neutre
 *   } elseif ($etudiant->aUneDemandeEnAttente($type)) {   // RG-07
 *       ...
 *   } elseif (!$etudiant->aDesResultats($annee, $semestres)) {   // RG-08
 *       ...
 *   }
 *
 * Remarque : aUneDemandeEnAttente(), aDesResultats() et semestresSansResultat() ne sont pas dans le diagramme ;
 * elles regroupent les contrôles RG-07 et RG-08 de la séquence « Déposer une demande ».
 * À signaler à la mêlée pour mettre le diagramme à jour.
 */
class Etudiant
{
    /**
     * Message unique quand l'identité n'est pas reconnue (RG-02) : il ne dit jamais
     * laquelle des trois données est fausse.
     */
    public const MESSAGE_IDENTITE = 'Ces informations ne correspondent à aucun étudiant. '
                                  . 'Vérifiez votre email institutionnel, votre N° Apogée et votre CIN.';

    public int $numeroApogee;
    public string $cin;
    public string $cne;
    public string $nom;
    public string $prenom;
    public string $emailInstitutionnel;
    public string $dateNaissance;
    public string $lieuNaissance;
    public string $filiere;
    public string $cycle;
    public string $anneeEtudes;
    public string $diplome;

    /** Contrôle la forme des trois données d'identité. Renvoie les erreurs par champ, [] si tout est correct. */
    public static function erreursIdentite(string $email, string $apogee, string $cin): array
    {
        $erreurs = [];
        if ($email === '') {
            $erreurs['email'] = 'Ce champ est obligatoire.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
            $erreurs['email'] = 'Saisissez une adresse email valide, par exemple prenom.nom@etu.uae.ac.ma.';
        }
        if ($apogee === '') {
            $erreurs['numero_apogee'] = 'Ce champ est obligatoire.';
        } elseif (!preg_match('/^\d{4,12}$/', $apogee)) {
            $erreurs['numero_apogee'] = 'Le N° Apogée ne contient que des chiffres.';
        }
        if ($cin === '') {
            $erreurs['cin'] = 'Ce champ est obligatoire.';
        } elseif (!preg_match('/^[A-Z]{1,2}\d{3,8}$/', $cin)) {
            $erreurs['cin'] = 'La CIN commence par une ou deux lettres suivies de chiffres, par exemple ZT123456.';
        }
        return $erreurs;
    }

    /**
     * Vérifie les trois données ENSEMBLE (RG-01) : l'étudiant n'est reconnu que si
     * l'email, le N° Apogée et la CIN appartiennent au même étudiant.
     * Une seule requête : la réponse est la même quelle que soit la donnée fausse (RG-02).
     *
     * @return Etudiant|null l'étudiant reconnu, ou null
     */
    public static function verifierIdentite(string $email, string $apogee, string $cin): ?Etudiant
    {
        if (!ctype_digit($apogee)) {
            return null;
        }
        $requete = Database::getConnexion()->prepare(
            'SELECT * FROM etudiant
             WHERE LOWER(email_institutionnel) = LOWER(?) AND numero_apogee = ? AND UPPER(cin) = UPPER(?)'
        );
        $requete->execute([trim($email), (int) $apogee, trim($cin)]);
        $ligne = $requete->fetch();
        return $ligne ? self::depuisLigne($ligne) : null;
    }

    /**
     * RG-07 : l'étudiant a-t-il déjà une demande EN_ATTENTE pour ce document ?
     * Si oui, une deuxième demande du même document est refusée.
     */
    public function aUneDemandeEnAttente(string $codeTypeDocument): bool
    {
        $requete = Database::getConnexion()->prepare(
            "SELECT COUNT(*) FROM demande
             WHERE numero_apogee = ? AND code_type_document = ? AND statut = 'EN_ATTENTE'"
        );
        $requete->execute([$this->numeroApogee, $codeTypeDocument]);
        return (int) $requete->fetchColumn() > 0;
    }

    /**
     * RG-08 : des résultats sont-ils publiés pour cette année universitaire
     * (relevé de notes et attestation de réussite) ?
     *
     * @param string $anneeUniversitaire ex. '2025-2026'
     * @param array  $semestres          ex. ['S1', 'S2'] : chaque semestre doit avoir des résultats ;
     *                                   vide = au moins un résultat sur l'année
     * @return array les semestres demandés SANS résultat (vide si tout est publié) ;
     *               sans semestre demandé : [$anneeUniversitaire] si l'année n'a aucun résultat
     */
    public function semestresSansResultat(string $anneeUniversitaire, array $semestres = []): array
    {
        $requete = Database::getConnexion()->prepare(
            'SELECT DISTINCT semestre FROM resultat WHERE numero_apogee = ? AND annee_universitaire = ?'
        );
        $requete->execute([$this->numeroApogee, $anneeUniversitaire]);
        $publies = $requete->fetchAll(PDO::FETCH_COLUMN);

        if (!$semestres) {
            return $publies ? [] : [$anneeUniversitaire];
        }
        return array_values(array_diff($semestres, $publies));
    }

    /** RG-08 en une question : tous les résultats demandés sont-ils publiés ? */
    public function aDesResultats(string $anneeUniversitaire, array $semestres = []): bool
    {
        return $this->semestresSansResultat($anneeUniversitaire, $semestres) === [];
    }
        /**
     * ESCO-11 — Suivre ma demande : retrouve une demande à partir de l'email et du numéro de suivi.
     * Même réponse (null) quelle que soit la donnée fausse (RG-02).
     *
     * @return array|null numero_suivi, statut, date_depot, date_decision, message_refus,
     *                    type_document, service, motif_refus
     */
    public static function suivreDemande(string $email, string $numeroSuivi): ?array
    {
        $requete = Database::getConnexion()->prepare(
            'SELECT d.numero_suivi, d.statut, d.date_depot, d.date_decision, d.message_refus,
                    t.libelle AS type_document, s.nom AS service, m.libelle AS motif_refus
               FROM demande d
               JOIN etudiant e      ON e.numero_apogee = d.numero_apogee
               JOIN type_document t ON t.code = d.code_type_document
               JOIN service s       ON s.code = t.code_service
          LEFT JOIN motif_refus m   ON m.id = d.id_motif_refus
              WHERE d.numero_suivi = ? AND LOWER(e.email_institutionnel) = LOWER(?)'
        );
        $requete->execute([strtoupper(trim($numeroSuivi)), trim($email)]);
        return $requete->fetch() ?: null;
    }
        /**
     * ESCO-12 — Déposer une réclamation (séquence « Déposer une réclamation », RG-13 à RG-15).
     * La demande doit être celle de cet étudiant et permettre une réclamation.
     *
     * @throws RuntimeException si la réclamation n'est pas possible
     */
    public function deposerReclamation(Demande $demande, string $objet, string $message): Reclamation
    {
        if ($demande->numeroApogee !== $this->numeroApogee) {
            throw new RuntimeException('Cette demande n’appartient pas à cet étudiant.');
        }
        $raison = $demande->motifReclamationImpossible();
        if ($raison !== null) {
            throw new RuntimeException($raison);
        }
        return Reclamation::creer($demande->numeroSuivi, $objet, $message);
    }

        /**
     * ESCO-19 — Consulter l'historique : toutes les demandes de l'étudiant, de la plus récente à la
     * plus ancienne, avec leur statut et leurs dates (étape 6, séquence « Consulter l'historique »).
     *
     * @return array lignes : numero_suivi, statut, date_depot, date_decision, type_document, service, motif_refus
     */
    public function consulterHistorique(): array
    {
        $requete = Database::getConnexion()->prepare(
            'SELECT d.numero_suivi, d.statut, d.date_depot, d.date_decision,
                    t.libelle AS type_document, s.nom AS service, m.libelle AS motif_refus
               FROM demande d
               JOIN type_document t ON t.code = d.code_type_document
               JOIN service s       ON s.code = t.code_service
          LEFT JOIN motif_refus m   ON m.id = d.id_motif_refus
              WHERE d.numero_apogee = ?
              ORDER BY d.date_depot DESC, d.numero_suivi DESC'
        );
        $requete->execute([$this->numeroApogee]);
        return $requete->fetchAll();
    }

    /** Un étudiant par son N° Apogée (ex. au clic sur le lien de confirmation), ou null */
    public static function trouver(int $numeroApogee): ?Etudiant
    {
        $requete = Database::getConnexion()->prepare('SELECT * FROM etudiant WHERE numero_apogee = ?');
        $requete->execute([$numeroApogee]);
        $ligne = $requete->fetch();
        return $ligne ? self::depuisLigne($ligne) : null;
    }

    public static function depuisLigne(array $l): Etudiant
    {
        $e = new Etudiant();
        $e->numeroApogee        = (int) $l['numero_apogee'];
        $e->cin                 = $l['cin'];
        $e->cne                 = $l['cne'];
        $e->nom                 = $l['nom'];
        $e->prenom              = $l['prenom'];
        $e->emailInstitutionnel = $l['email_institutionnel'];
        $e->dateNaissance       = $l['date_naissance'];
        $e->lieuNaissance       = $l['lieu_naissance'];
        $e->filiere             = $l['filiere'];
        $e->cycle               = $l['cycle'];
        $e->anneeEtudes         = $l['annee_etudes'];
        $e->diplome             = $l['diplome'];
        return $e;
    }
}
