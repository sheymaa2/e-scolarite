<?php
/**
 * Gestion des agents par l'administrateur (ESCO-39).
 * Un agent n'est jamais supprimé : il est désactivé (RG-23). Chaque changement est inscrit au journal.
 */
class AgentController extends Controller
{
    public function liste(): void
    {
        $this->exigerConnexion(Personnel::PROFIL_ADMIN);
        $this->afficherListe();
    }

    /** GET : la liste avec le panneau « Créer un agent » ouvert ; POST : crée l'agent */
    public function creer(): void
    {
        $admin = $this->administrateur();
        if (!$this->estPost()) {
            $this->afficherListe(ouvert: true);
            return;
        }

        $saisie = $this->saisie();
        $erreur = $this->erreurDeSaisie($saisie, 'Tous les champs sont obligatoires pour créer un agent.', $saisie['mot_de_passe'] === '');
        if ($erreur === null && $admin->creerAgent($saisie['nom'], $saisie['email'], $saisie['login'], $saisie['mot_de_passe'], $saisie['code_service'], $erreur)) {
            $this->terminer('success', 'L’agent ' . $saisie['nom'] . ' a été créé et affecté au service ' . $saisie['code_service'] . '.');
        }
        $this->afficherListe($saisie, $erreur, ouvert: true);
    }

    /** GET : la liste avec le panneau « Modifier un agent » ouvert ; POST : enregistre les changements */
    public function modifier(): void
    {
        $admin = $this->administrateur();
        if (!$this->estPost()) {
            $this->afficherListe(idAgent: (int) $this->get('id'));
            return;
        }

        $saisie  = $this->saisie();
        $idAgent = (int) $this->post('id_agent');
        $erreur  = $this->erreurDeSaisie($saisie, 'Veuillez remplir tous les champs obligatoires.', $idAgent <= 0);
        if ($erreur === null && $admin->modifierAgent($idAgent, $saisie['nom'], $saisie['email'], $saisie['login'], $saisie['code_service'], $saisie['mot_de_passe'], $erreur)) {
            $this->terminer('success', 'Le compte de ' . $saisie['nom'] . ' a été mis à jour.');
        }
        $this->afficherListe($saisie, $erreur, $idAgent, ouvert: true);
    }

    /** Désactive ou réactive un compte */
    public function statut(): void
    {
        $admin = $this->administrateur();
        if (!$this->estPost()) {
            $this->rediriger('agent/liste');
        }
        if (!$this->jetonValide('agents')) {
            $this->terminer('danger', self::PAGE_EXPIREE);
        }

        $idAgent = (int) $this->post('id_agent');
        $actif   = $this->post('actif') === '1';
        if ($idAgent <= 0 || !$admin->changerStatutAgent($idAgent, $actif)) {
            $this->terminer('danger', 'Impossible de modifier le statut de cet agent.');
        }
        $this->terminer('success', $actif ? 'Le compte agent a été réactivé.' : 'Le compte agent a été désactivé (son historique reste conservé).');
    }

    private const PAGE_EXPIREE = 'La session du formulaire a expiré. Rechargez la page et réessayez.';

    private function administrateur(): Administrateur
    {
        $moi   = $this->exigerConnexion(Personnel::PROFIL_ADMIN);
        $admin = Personnel::trouverParLogin($moi['login']);
        return $admin instanceof Administrateur ? $admin : $this->rediriger('personnel/deconnexion');
    }

    /** Champs du panneau ; le mot de passe est gardé exactement comme il a été tapé */
    private function saisie(): array
    {
        $saisie = [];
        foreach (['nom', 'email', 'login', 'code_service'] as $champ) {
            $saisie[$champ] = $this->post($champ);
        }
        $saisie['mot_de_passe'] = is_string($_POST['mot_de_passe'] ?? null) ? $_POST['mot_de_passe'] : '';
        return $saisie;
    }

    private function erreurDeSaisie(array $saisie, string $champManquant, bool $autreManque): ?string
    {
        if (!$this->jetonValide('agents')) {
            return self::PAGE_EXPIREE;
        }
        if ($autreManque || $saisie['nom'] === '' || $saisie['email'] === '' || $saisie['login'] === '' || $saisie['code_service'] === '') {
            return $champManquant;
        }
        return filter_var($saisie['email'], FILTER_VALIDATE_EMAIL) ? null : 'Veuillez saisir une adresse email valide.';
    }

    /** Revient à la liste avec un message : un rafraîchissement ne rejoue pas l'action */
    private function terminer(string $type, string $texte): void
    {
        $_SESSION['message_agents'] = [$type, $texte];
        $this->rediriger('agent/liste');
    }

    /** Affiche la liste. Après une erreur, le panneau se rouvre avec le message et les valeurs saisies. */
    private function afficherListe(?array $saisie = null, ?string $erreur = null, int $idAgent = 0, bool $ouvert = false): void
    {
        $agents         = Administrateur::listerAgents();
        $agentEnEdition = null;
        foreach ($agents as $agent) {
            if ((int) $agent['id'] === $idAgent) {
                $agentEnEdition = $agent;
            }
        }

        $this->afficher('agent/liste', [
            'titre'          => 'Gestion des agents',
            'espace'         => 'admin',
            'menu'           => 'agent/liste',
            'services'       => Administrateur::listerServices(),
            'message'        => $this->lireMessage('message_agents'),
            'fenetreOuverte' => $ouvert || $agentEnEdition !== null,
            'csrf'           => $this->jeton('agents'),
        ] + compact('agents', 'agentEnEdition', 'saisie', 'erreur'));
    }
}
