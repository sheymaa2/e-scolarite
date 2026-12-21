<?php
/**
 * Personnel — compte d'un membre du personnel (classe abstraite).
 *
 * Diagramme de classes : Personnel
 *   id, nom, emailProfessionnel, login, motDePasseHache, actif,
 *   motDePasseProvisoire, nbEchecs, bloqueJusqua
 *   seConnecter(login, motDePasse) : boolean ; seDeconnecter() : void ;
 *   changerMotDePasse(nouveau) : void
 * Spécialisations : Agent (un service) et Administrateur.
 *
 * Remarque : seConnecter() et seDeconnecter() sont des méthodes STATIQUES, car aucun
 * objet Personnel n'existe avant que la connexion ait réussi (séquence « Connexion du
 * personnel »). À signaler à la mêlée pour mettre le diagramme à jour (méthodes soulignées).
 *
 * Utilisation dans une page de l'espace administration (ESCO-13) :
 *
 *   require_once __DIR__ . '/../config/init.php';
 *   $moi = Personnel::exigerConnexion();                         // tout le personnel
 *   $moi = Personnel::exigerConnexion(Personnel::PROFIL_AGENT);  // agents seulement
 *   $moi = Personnel::exigerConnexion(Personnel::PROFIL_ADMIN);  // administrateur seulement
 *   // $moi['id'], $moi['nom'], $moi['profil'], $moi['service'] (code SAE / STAGES, null pour l'admin)
 *
 * L'identifiant est aussi disponible dans $_SESSION['personnel']['id'] (journal, ESCO-6).
 *
 * ESCO-21 : blocage après 5 échecs pendant 15 minutes (RG-03) implémenté.
 * (La fermeture de session après 30 minutes d'inactivité n'est pas activée.)
 */
abstract class Personnel
{
    public const PROFIL_AGENT = 'AGENT';
    public const PROFIL_ADMIN = 'ADMIN';

    /** Message unique en cas d'échec : il ne dit jamais quelle donnée est fausse (RG-02) */
    public const MESSAGE_ECHEC = 'Identifiant ou mot de passe incorrect. Vérifiez vos informations puis réessayez.';

    /** Hash factice : password_verify est toujours exécuté, même si le login n'existe pas */
    private const HASH_FACTICE = '$2y$10$nWVtYlM4159p7rCl/5eCw.8QHzU3aOXo.Yah4HowX1QCy2foPD7o.';

    /** Nombre maximal d'échecs avant blocage (RG-03) */
    private const MAX_ECHECS = 5;

    /** Durée du blocage en minutes après 5 échecs (RG-03) */
    private const DUREE_BLOCAGE_MINUTES = 15;

    public int $id;
    public string $nom;
    public string $emailProfessionnel;
    public string $login;
    public string $motDePasseHache;
    public bool $actif;
    public bool $motDePasseProvisoire;
    public int $nbEchecs;
    public ?string $bloqueJusqua;

    /** PROFIL_AGENT ou PROFIL_ADMIN */
    abstract public function getProfil(): string;

    /** Code du service (SAE, STAGES) pour un agent ; null pour l'administrateur */
    abstract public function getCodeService(): ?string;

    /** Remplit les propriétés communes à partir d'une ligne de la table personnel */
    protected function remplir(array $l): static
    {
        $this->id                   = (int) $l['id'];
        $this->nom                  = $l['nom'];
        $this->emailProfessionnel   = $l['email_professionnel'];
        $this->login                = $l['login'];
        $this->motDePasseHache      = $l['mot_de_passe_hache'];
        $this->actif                = (bool) $l['actif'];
        $this->motDePasseProvisoire = (bool) $l['mot_de_passe_provisoire'];
        $this->nbEchecs             = (int) $l['nb_echecs'];
        $this->bloqueJusqua         = $l['bloque_jusqua'];
        return $this;
    }

    /** Indique si le compte est actuellement bloqué (RG-03) */
    public function estBloque(): bool
    {
        if (empty($this->bloqueJusqua)) {
            return false;
        }
        return strtotime($this->bloqueJusqua) > time();
    }

    /** Cherche un compte par son login : renvoie un Agent, un Administrateur ou null */
    public static function trouverParLogin(string $login): ?Personnel
    {
        $requete = Database::getConnexion()->prepare(
            'SELECT p.*, a.code_service, (ad.id_personnel IS NOT NULL) AS est_admin
             FROM personnel p
             LEFT JOIN agent a ON a.id_personnel = p.id
             LEFT JOIN administrateur ad ON ad.id_personnel = p.id
             WHERE p.login = ?'
        );
        $requete->execute([$login]);
        $ligne = $requete->fetch();
        if (!$ligne) {
            return null;
        }
        if ($ligne['code_service'] !== null) {
            return Agent::depuisLigne($ligne);
        }
        if ((int) $ligne['est_admin'] === 1) {
            return Administrateur::depuisLigne($ligne);
        }
        return null; // compte sans profil : refusé
    }

    /**
     * Connecte un membre du personnel (étape 8 de la spécification, séquence « Connexion »).
     * Bloque l'accès 15 minutes après 5 échecs consécutifs (RG-03).
     * Si le login et le mot de passe sont corrects et le compte actif, ouvre la session
     * et renvoie true. Sinon renvoie false et place dans $message le message à afficher.
     */
    public static function seConnecter(string $login, string $motDePasse, ?string &$message = null): bool
    {
        $bd = Database::getConnexion();
        $personnel = self::trouverParLogin(trim($login));

        // Toujours vérifier un mot de passe, pour ne rien révéler sur l'existence du login
        $motDePasseCorrect = password_verify($motDePasse, $personnel->motDePasseHache ?? self::HASH_FACTICE);

        if ($personnel === null || !$personnel->actif) {
            $message = self::MESSAGE_ECHEC;
            return false;
        }

        // Vérifier si le compte est temporairement bloqué (RG-03)
        if ($personnel->estBloque()) {
            $minutesRestantes = max(1, (int) ceil((strtotime($personnel->bloqueJusqua) - time()) / 60));
            $message = "Trop de tentatives échouées. Votre accès est temporairement bloqué (réessayez dans {$minutesRestantes} minute(s)).";
            return false;
        }

        // Mauvais mot de passe : on réinitialise le compteur si un précédent blocage a expiré
        if (!$motDePasseCorrect) {
            $nouveauxEchecs = ($personnel->bloqueJusqua !== null ? 0 : $personnel->nbEchecs) + 1;

            if ($nouveauxEchecs >= self::MAX_ECHECS) {
                $bloqueJusqua = date('Y-m-d H:i:s', time() + self::DUREE_BLOCAGE_MINUTES * 60);
                $bd->prepare('UPDATE personnel SET nb_echecs = ?, bloque_jusqua = ? WHERE id = ?')
                   ->execute([$nouveauxEchecs, $bloqueJusqua, $personnel->id]);
                $message = 'Trop de tentatives échouées (5). Votre accès est bloqué pendant ' . self::DUREE_BLOCAGE_MINUTES . ' minutes.';
            } else {
                $bd->prepare('UPDATE personnel SET nb_echecs = ?, bloque_jusqua = NULL WHERE id = ?')
                   ->execute([$nouveauxEchecs, $personnel->id]);
                $message = self::MESSAGE_ECHEC;
            }
            return false;
        }

        // Connexion réussie : remise à zéro du compteur et du blocage
        $bd->prepare('UPDATE personnel SET nb_echecs = 0, bloque_jusqua = NULL WHERE id = ?')
           ->execute([$personnel->id]);

        // Nouvelle session : empêche la fixation de session
        session_regenerate_id(true);
        $_SESSION['personnel'] = [
            'id'      => $personnel->id,
            'nom'     => $personnel->nom,
            'login'   => $personnel->login,
            'profil'  => $personnel->getProfil(),
            'service' => $personnel->getCodeService(),
        ];
        return true;
    }

    /** Ferme la session du personnel (bouton « Déconnexion ») */
    public static function seDeconnecter(): void
    {
        unset($_SESSION['personnel']);
        session_regenerate_id(true);
    }

    /** Remplace le mot de passe et lève l'indicateur « mot de passe provisoire » */
    public function changerMotDePasse(string $nouveau): void
    {
        $requete = Database::getConnexion()->prepare(
            'UPDATE personnel SET mot_de_passe_hache = ?, mot_de_passe_provisoire = 0 WHERE id = ?'
        );
        $requete->execute([password_hash($nouveau, PASSWORD_DEFAULT), $this->id]);
    }

    /** Le membre du personnel connecté (tableau de la session), ou null */
    public static function courant(): ?array
    {
        return !empty($_SESSION['personnel']) ? $_SESSION['personnel'] : null;
    }

    /**
     * Protège une page de l'espace administration : à appeler AVANT tout affichage.
     * Sans session, renvoie vers la connexion. Avec un mauvais profil, renvoie vers
     * l'espace du membre connecté.
     *
     * @param string|null $profil PROFIL_AGENT, PROFIL_ADMIN, ou null pour tout le personnel
     * @return array le membre connecté (id, nom, login, profil, service)
     */
    public static function exigerConnexion(?string $profil = null): array
    {
        $moi = self::courant();
        if ($moi === null) {
            self::rediriger('admin/login.php');
        }
        $requete = Database::getConnexion()->prepare('SELECT actif FROM personnel WHERE id = ?');
        $requete->execute([$moi['id']]);
        if (!$requete->fetchColumn()) {   // compte désactivé pendant la session
            self::seDeconnecter();
            self::rediriger('admin/login.php');
        }
        if ($profil !== null && $moi['profil'] !== $profil) {
            self::rediriger(self::pageAccueil($moi));
        }
        return $moi;
    }

    /**
     * Première page de l'espace du membre : les agents arrivent sur leurs demandes,
     * l'administrateur sur le dashboard (ou sur les demandes tant que le dashboard n'existe pas).
     */
    public static function pageAccueil(array $moi): string
    {
        if ($moi['profil'] === self::PROFIL_ADMIN && file_exists(__DIR__ . '/../admin/dashboard.php')) {
            return 'admin/dashboard.php';
        }
        return 'admin/demandes.php';
    }

    /** Redirige vers une page de l'application et arrête le script */
    public static function rediriger(string $chemin): void
    {
        header('Location: ' . url($chemin));
        exit;
    }
}