<?php
/**
 * Controller — base de tous les contrôleurs.
 *
 * Un contrôleur lit la requête, demande le travail aux modèles, puis affiche une vue ou redirige.
 * Il ne contient ni SQL (dans models/) ni HTML (dans views/).
 */
abstract class Controller
{
    /** @param string $route adresse demandée, ex. « demande/liste » */
    public function __construct(protected string $route)
    {
    }

    /**
     * Affiche une vue entre l'en-tête et le pied de page communs.
     *
     * @param string $vue     fichier de views/ sans l'extension, ex. 'demande/liste'
     * @param array  $donnees variables de la vue. L'en-tête utilise aussi :
     *                        'titre' (titre de l'onglet), 'espace' => 'admin' (menu du personnel),
     *                        'pleineLargeur' => true, 'menu' (lien du menu à mettre en évidence)
     */
    protected function afficher(string $vue, array $donnees = []): void
    {
        $donnees += ['menu' => $this->route];
        (static function (string $__vue, array $__donnees): void {
            extract($__donnees);
            require __DIR__ . '/../views/gabarit/entete.php';
            require __DIR__ . '/../views/' . $__vue . '.php';
            require __DIR__ . '/../views/gabarit/pied.php';
        })($vue, $donnees);
    }

    /** Page « introuvable » (404) */
    public function introuvable(): void
    {
        http_response_code(404);
        $this->afficher('erreur/introuvable', ['titre' => 'Page introuvable']);
    }

    /** Redirige vers une adresse de l'application et arrête le script */
    protected function rediriger(string $chemin): void
    {
        header('Location: ' . url($chemin));
        exit;
    }

    // ---------- Requête ----------

    protected function estPost(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    /** Texte envoyé par un formulaire, sans espaces autour ; '' s'il manque ou s'il est mal encodé */
    protected function post(string $nom): string
    {
        return self::texte($_POST[$nom] ?? '');
    }

    /** Paramètre de l'adresse (?nom=…), sans espaces autour ; '' s'il manque */
    protected function get(string $nom): string
    {
        return self::texte($_GET[$nom] ?? '');
    }

    private static function texte(mixed $valeur): string
    {
        return is_string($valeur) && mb_check_encoding($valeur, 'UTF-8') ? trim($valeur) : '';
    }

    // ---------- Jeton anti-CSRF (section 15 de la spécification) ----------

    /** Jeton d'un formulaire, créé à la première demande et gardé en session */
    protected function jeton(string $formulaire): string
    {
        return $_SESSION['csrf_' . $formulaire] ??= bin2hex(random_bytes(32));
    }

    /** Le formulaire reçu contient-il le bon jeton ? */
    protected function jetonValide(string $formulaire): bool
    {
        return hash_equals($this->jeton($formulaire), $this->post('csrf'));
    }

    // ---------- Messages gardés en session jusqu'à la page suivante ----------

    /** Lit un message laissé par la page précédente, puis l'oublie */
    protected function lireMessage(string $cle): mixed
    {
        $message = $_SESSION[$cle] ?? null;
        unset($_SESSION[$cle]);
        return $message;
    }

    // ---------- Accès à l'espace du personnel ----------

    /**
     * Protège une action de l'espace administration : à appeler en premier.
     * Sans session, renvoie vers la connexion. Avec un mauvais profil, renvoie vers
     * l'espace du membre connecté.
     *
     * @param string|null $profil Personnel::PROFIL_AGENT, PROFIL_ADMIN, ou null pour tout le personnel
     * @return array le membre connecté (id, nom, login, profil, service)
     */
    protected function exigerConnexion(?string $profil = null): array
    {
        $moi = Personnel::courant();
        if ($moi === null) {
            $this->rediriger('personnel/connexion');
        }
        if (!Personnel::compteActif((int) $moi['id'])) {   // compte désactivé pendant la session
            Personnel::seDeconnecter();
            $this->rediriger('personnel/connexion');
        }
        if ($profil !== null && $moi['profil'] !== $profil) {
            $this->rediriger($this->espaceDe($moi));
        }
        return $moi;
    }

    /** Première page du membre : le dashboard pour l'administrateur, ses demandes pour un agent */
    protected function espaceDe(array $moi): string
    {
        return $moi['profil'] === Personnel::PROFIL_ADMIN ? 'dashboard/index' : 'demande/liste';
    }
}
