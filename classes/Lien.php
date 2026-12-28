<?php
/**
 * Lien — lien à usage unique envoyé par email (ESCO-9 — étapes 4 et 5 de la spécification).
 *
 * Diagramme de classes : Lien
 *   jeton, type : TypeLien, dateCreation, dateExpiration, utilise, donneesDemande
 *   envoyer() ; estValide() : boolean ; confirmer() : Demande
 *
 * Une demande n'existe dans la base qu'après le clic sur le lien de confirmation (RG-04).
 * En attendant, les données du formulaire sont gardées dans lien.donnees_demande (JSON).
 * Le lien est valable DELAI_CONFIRMATION_HEURES heures (24 h, table parametre) et ne sert
 * qu'une fois.
 *
 * Utilisation :
 *
 *   // etudiant/demande.php, après les contrôles RG-01 à RG-08
 *   $envoye = Lien::envoyer($etudiant, $donnees);
 *
 *   // etudiant/confirmer.php?jeton=...
 *   $lien = Lien::trouver($_GET['jeton']);
 *   if ($lien && $lien->estValide()) {
 *       $demande = $lien->confirmer();          // crée la demande, son numéro de suivi, le PDF
 *   }
 *
 * Le type HISTORIQUE (historique de l'étudiant par lien, ESCO-19) utilisera la même table.
 */
class Lien
{
    public const TYPE_CONFIRMATION = 'CONFIRMATION';
    public const TYPE_HISTORIQUE   = 'HISTORIQUE';

    public string $jeton;
    public int $numeroApogee;
    public string $type;
    public string $dateCreation;
    public string $dateExpiration;
    public bool $utilise;
    public ?array $donneesDemande;

    /**
     * Crée un lien de confirmation et l'envoie par email à l'étudiant (étape 4).
     *
     * @param Etudiant $etudiant l'étudiant reconnu par Etudiant::verifierIdentite
     * @param array    $donnees  le document et ses champs propres (formulaire de demande)
     * @return bool true si l'email est parti ; false sinon (le lien reste inutilisé)
     */
    public static function envoyer(Etudiant $etudiant, array $donnees): bool
    {
        $heures = (int) Parametre::get('DELAI_CONFIRMATION_HEURES', '24');
        $jeton  = bin2hex(random_bytes(32));   // 64 caractères, impossible à deviner

        $requete = Database::getConnexion()->prepare(
            'INSERT INTO lien (jeton, numero_apogee, type, date_creation, date_expiration, utilise, donnees_demande)
             VALUES (?, ?, ?, NOW(), NOW() + INTERVAL ? HOUR, 0, ?)'
        );
        $requete->execute([
            $jeton, $etudiant->numeroApogee, self::TYPE_CONFIRMATION, $heures,
            json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),   // jamais de données perdues en silence
        ]);

        $adresse  = self::adresseAbsolue('etudiant/confirmer.php?jeton=' . $jeton);
        $document = TypeDocument::trouver($donnees['code_type_document'])->libelle;

        $html = Mailer::gabarit('Confirmez votre demande',
            '<p>Bonjour ' . e($etudiant->prenom) . ',</p>'
            . '<p>Vous avez demandé un document sur la plateforme e-Scolarité : <strong>' . e($document) . '</strong>.</p>'
            . '<p>Pour envoyer cette demande au service, cliquez sur le bouton ci-dessous. '
            . 'Le lien est valable ' . $heures . ' heures et ne peut servir qu’une fois.</p>'
            . '<p style="margin:24px 0;"><a href="' . e($adresse) . '" style="background:#1e40af;color:#ffffff;'
            . 'padding:12px 20px;border-radius:10px;text-decoration:none;font-weight:bold;">Confirmer ma demande</a></p>'
            . '<p style="font-size:13px;color:#5b6478;">Si le bouton ne fonctionne pas, copiez cette adresse dans votre navigateur :<br>'
            . e($adresse) . '</p>'
            . '<p style="font-size:13px;color:#5b6478;">Vous n’avez rien demandé ? Ignorez cet email : sans confirmation, aucune demande n’est créée.</p>'
        );

        return Mailer::envoyer($etudiant->emailInstitutionnel, 'Confirmez votre demande — e-Scolarité', $html);
    }

        /**
     * ESCO-19 — Crée un lien d'historique et l'envoie par email à l'étudiant (étape 6, séquence
     * « Consulter l'historique »). Même durée de validité que le lien de confirmation (24 h).
     * Contrairement à la confirmation, ce lien n'est pas marqué « utilisé » quand on l'ouvre :
     * l'étudiant peut recharger la liste tant que le lien est valable.
     *
     * @param Etudiant $etudiant l'étudiant reconnu par Etudiant::verifierIdentite
     * @return bool true si l'email est parti ; false sinon
     */
    public static function envoyerHistorique(Etudiant $etudiant): bool
    {
        $heures = (int) Parametre::get('DELAI_CONFIRMATION_HEURES', '24');
        $jeton  = bin2hex(random_bytes(32));   // 64 caractères, impossible à deviner

        $requete = Database::getConnexion()->prepare(
            'INSERT INTO lien (jeton, numero_apogee, type, date_creation, date_expiration, utilise, donnees_demande)
             VALUES (?, ?, ?, NOW(), NOW() + INTERVAL ? HOUR, 0, NULL)'
        );
        $requete->execute([$jeton, $etudiant->numeroApogee, self::TYPE_HISTORIQUE, $heures]);

        $adresse = self::adresseAbsolue('etudiant/historique.php?jeton=' . $jeton);

        $html = Mailer::gabarit('Vos demandes',
            '<p>Bonjour ' . e($etudiant->prenom) . ',</p>'
            . '<p>Vous avez demandé à consulter la liste de vos demandes sur la plateforme e-Scolarité.</p>'
            . '<p>Cliquez sur le bouton ci-dessous pour les voir. Le lien est valable ' . $heures . ' heures.</p>'
            . '<p style="margin:24px 0;"><a href="' . e($adresse) . '" style="background:#1e40af;color:#ffffff;'
            . 'padding:12px 20px;border-radius:10px;text-decoration:none;font-weight:bold;">Voir mes demandes</a></p>'
            . '<p style="font-size:13px;color:#5b6478;">Si le bouton ne fonctionne pas, copiez cette adresse dans votre navigateur :<br>'
            . e($adresse) . '</p>'
            . '<p style="font-size:13px;color:#5b6478;">Vous n’avez rien demandé ? Ignorez cet email.</p>'
        );

        return Mailer::envoyer($etudiant->emailInstitutionnel, 'Vos demandes — e-Scolarité', $html);
    }

    /** Cherche un lien par son jeton ; null si le jeton n'existe pas */
    public static function trouver(string $jeton): ?Lien
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $jeton)) {
            return null;
        }
        $requete = Database::getConnexion()->prepare('SELECT * FROM lien WHERE jeton = ?');
        $requete->execute([$jeton]);
        $ligne = $requete->fetch();
        return $ligne ? self::depuisLigne($ligne) : null;
    }

    /** Le lien sert encore : pas utilisé et pas expiré (RG-04) */
    public function estValide(): bool
    {
        return !$this->utilise && strtotime($this->dateExpiration) > time();
    }

    /** Le lien a expiré sans avoir été utilisé */
    public function estExpire(): bool
    {
        return !$this->utilise && strtotime($this->dateExpiration) <= time();
    }

    /**
     * Confirme la demande (étape 5) : marque le lien comme utilisé, crée la demande
     * EN_ATTENTE avec son numéro de suivi, l'inscrit au journal, puis produit le PDF.
     *
     * Le lien est verrouillé pendant l'opération : deux clics rapprochés ne créent
     * jamais deux demandes. RG-07 est revérifiée, car l'étudiant a pu confirmer entre-temps
     * un autre lien pour le même document.
     *
     * @return Demande la demande créée
     * @throws RuntimeException si le lien n'est plus valide, ou si RG-07 s'y oppose
     */
    public function confirmer(): Demande
    {
        $bd = Database::getConnexion();
        $bd->beginTransaction();
        try {
            $verrou = $bd->prepare('SELECT utilise, date_expiration > NOW() AS actif FROM lien WHERE jeton = ? FOR UPDATE');
            $verrou->execute([$this->jeton]);
            $etat = $verrou->fetch();
            if (!$etat || $etat['utilise'] || !$etat['actif']) {
                throw new RuntimeException('Lien plus valide');
            }

            $etudiant = Etudiant::trouver($this->numeroApogee);
            if ($etudiant->aUneDemandeEnAttente($this->donneesDemande['code_type_document'])) {
                throw new RuntimeException('RG-07');
            }

            $bd->prepare('UPDATE lien SET utilise = 1 WHERE jeton = ?')->execute([$this->jeton]);
            $demande = Demande::creer($etudiant, $this->donneesDemande, $this->jeton);
            JournalAction::enregistrer(null, 'CONFIRMATION', $demande->numeroSuivi);

            $bd->commit();
        } catch (Throwable $erreur) {
            $bd->rollBack();
            throw $erreur;
        }
        $this->utilise = true;

        // Le PDF est produit après l'enregistrement : s'il échoue, la demande existe quand même
        $demande->genererDocument();
        return $demande;
    }

    /** La demande créée par ce lien (après confirmation), ou null */
    public function getDemande(): ?Demande
    {
        $requete = Database::getConnexion()->prepare('SELECT numero_suivi FROM demande WHERE jeton_confirmation = ?');
        $requete->execute([$this->jeton]);
        $numero = $requete->fetchColumn();
        return $numero ? Demande::trouver($numero) : null;
    }

    public static function depuisLigne(array $l): Lien
    {
        $lien = new Lien();
        $lien->jeton          = $l['jeton'];
        $lien->numeroApogee   = (int) $l['numero_apogee'];
        $lien->type           = $l['type'];
        $lien->dateCreation   = $l['date_creation'];
        $lien->dateExpiration = $l['date_expiration'];
        $lien->utilise        = (bool) $l['utilise'];
        $lien->donneesDemande = $l['donnees_demande'] !== null ? json_decode($l['donnees_demande'], true) : null;
        return $lien;
    }

    /** Adresse complète (http://serveur/…) : un lien dans un email ne peut pas être relatif */
    private static function adresseAbsolue(string $chemin): string
    {
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $hote  = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return ($https ? 'https' : 'http') . '://' . $hote . url($chemin);
    }
}
