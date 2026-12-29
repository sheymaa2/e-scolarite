<?php
/**
 * Demandes de documents.
 *  - Étudiant : creer, confirmer, suivre (aucune connexion, l'identité est vérifiée à chaque fois).
 *  - Personnel : liste, historique, detail, telecharger ; agent du service : valider, refuser, renvoyer.
 */
class DemandeController extends Controller
{
    private const PAR_PAGE = 20;   // lignes par page de l'historique

    // ==================== Étudiant ====================

    /**
     * Faire une demande (ESCO-7 — étape 2). La demande n'existe dans la base qu'après le clic sur le
     * lien de confirmation envoyé par email (RG-04).
     */
    public function creer(): void
    {
        $formulaire = new FormulaireDemande();
        $echec      = null;   // message général (page expirée, identité non reconnue…)

        if ($this->estPost()) {
            $formulaire->remplir($_POST);
            if (!$this->jetonValide('demande')) {
                $echec = 'La page a expiré. Réessayez.';
            } elseif (!$formulaire->verifier()) {
                $echec = $formulaire->echec;
            } elseif (Lien::envoyer($formulaire->etudiant, $formulaire->donnees)) {
                $_SESSION['succes_demande'] = 'Un email de confirmation vient d’être envoyé à '
                    . $formulaire->etudiant->emailInstitutionnel . '. Cliquez sur le lien qu’il contient dans les '
                    . Parametre::get('DELAI_CONFIRMATION_HEURES', '24') . ' heures pour envoyer votre demande au service.';
                $this->rediriger('demande/creer');   // évite un second envoi en rechargeant
            } else {
                $echec = 'L’email de confirmation n’a pas pu être envoyé. Réessayez dans quelques minutes.';
            }
        }

        $this->afficher('demande/creer', [
            'titre'          => 'Faire une demande',
            'documents'      => $formulaire->documents,
            'anneeEnCours'   => $formulaire->anneeEnCours,
            'anneesReleve'   => $formulaire->anneesReleve,
            'anneesReussite' => $formulaire->anneesReussite,
            'valeurs'        => $formulaire->valeurs,
            'erreurs'        => $formulaire->erreurs,
            'echec'          => $echec,
            'succes'         => $this->lireMessage('succes_demande'),
            'csrf'           => $this->jeton('demande'),
        ]);
    }

    /**
     * Clic sur le lien reçu par email (ESCO-9 — étape 5, RG-04) : demande/confirmer?jeton=…
     * La demande est créée EN_ATTENTE, son numéro de suivi est affiché et envoyé par email.
     */
    public function confirmer(): void
    {
        $lien    = Lien::trouver($this->get('jeton'));
        $demande = null;

        if ($lien === null || $lien->type !== Lien::TYPE_CONFIRMATION) {
            $etat = 'invalide';
        } elseif ($lien->utilise) {
            // Deuxième clic sur le même lien : on rappelle simplement le numéro de suivi
            $demande = $lien->getDemande();
            $etat    = 'deja_utilise';
        } elseif ($lien->estExpire()) {
            $etat = 'expire';
        } else {
            try {
                $demande = $lien->confirmer();
                $etat    = 'confirmee';
                $demande->envoyerNumeroSuivi();   // un échec de l'email ne remet pas la demande en cause
            } catch (RuntimeException $exception) {
                // Lien utilisé entre-temps (double clic), expiré, ou demande déjà en attente pour ce document (RG-07)
                $etat = $exception->getMessage() === 'RG-07' ? 'en_attente_rg07' : 'invalide';
                if ($etat === 'invalide' && ($demande = $lien->getDemande())) {
                    $etat = 'deja_utilise';
                }
            }
        }

        $this->afficher('demande/confirmer', ['titre' => 'Confirmer ma demande'] + compact('etat', 'demande'));
    }

    /** Suivre ma demande (ESCO-11) : email + numéro de suivi */
    public function suivre(): void
    {
        $succes  = $this->lireMessage('succes_reclamation');   // message laissé par reclamation/creer
        $email   = '';
        $numero  = '';
        $erreurs = [];
        $neutre  = null;
        $demande = null;

        if ($this->estPost()) {
            if (!$this->jetonValide('suivi')) {
                $neutre = 'La page a expiré. Réessayez.';
            } else {
                $email  = $this->post('email');
                $numero = strtoupper($this->post('numero_suivi'));

                if ($email === '')  { $erreurs['email']  = 'Veuillez saisir votre adresse email.'; }
                if ($numero === '') { $erreurs['numero'] = 'Veuillez saisir votre numéro de suivi.'; }

                if (!$erreurs) {
                    $demande = Etudiant::suivreDemande($email, $numero);
                    if ($demande === null) {
                        unset($_SESSION['suivi']);
                        $neutre = 'Aucune demande ne correspond à ces informations.';   // RG-02
                    }
                }
            }
        } elseif ($succes && !empty($_SESSION['suivi'])) {
            // Retour après une réclamation : on réaffiche la demande, sans ressaisie
            ['email' => $email, 'numero' => $numero] = $_SESSION['suivi'];
            $demande = Etudiant::suivreDemande($email, $numero);
        }

        // Bouton « Réclamer » : actif ou grisé avec son message (RG-13, RG-15)
        $raison  = null;
        $ouverte = null;
        if ($demande) {
            $_SESSION['suivi'] = ['email' => $email, 'numero' => $demande['numero_suivi']];
            $objetDemande = Demande::trouver($demande['numero_suivi']);
            $raison  = $objetDemande
                ? $objetDemande->motifReclamationImpossible()
                : 'Une réclamation n’est pas possible sur cette demande.';
            $ouverte = Reclamation::ouverteDeLaDemande($demande['numero_suivi']);
        }

        $this->afficher('demande/suivre', [
            'titre' => 'Suivre ma demande',
            'csrf'  => $this->jeton('suivi'),
        ] + compact('succes', 'email', 'numero', 'erreurs', 'neutre', 'demande', 'raison', 'ouverte'));
    }

    // ==================== Personnel ====================

    /**
     * Demandes en attente (ESCO-14 — étape 9), un onglet par type de document.
     * Un agent ne voit que les documents de son service (RG-16) ; l'administrateur voit tout.
     */
    public function liste(): void
    {
        $moi    = $this->exigerConnexion();
        $types  = TypeDocument::duService($moi['service']);
        $toutes = Demande::enAttente($moi['service']);

        // Nombre de demandes en attente de chaque onglet
        $compteurs = array_fill_keys(array_keys($types), 0);
        foreach ($toutes as $l) {
            $compteurs[$l['code_type_document']]++;
        }

        // Onglet choisi dans l'adresse ; par défaut le premier
        $onglet = $this->get('type');
        if (!isset($types[$onglet])) {
            $onglet = (string) array_key_first($types);
        }

        $this->afficher('demande/liste', [
            'titre'   => 'Demandes',
            'espace'  => 'admin',
            'lignes'  => array_values(array_filter($toutes, fn(array $l): bool => $l['code_type_document'] === $onglet)),
            'message' => $this->lireMessage('message_decision'),   // après une décision (maquette 4e)
        ] + compact('moi', 'types', 'compteurs', 'onglet'));
    }

    /**
     * Demandes traitées, avec filtres (ESCO-18 — étape 15 ; test T13).
     * Les filtres passent dans l'adresse : une recherche peut être rechargée ou partagée.
     */
    public function historique(): void
    {
        $moi     = $this->exigerConnexion();
        $types   = TypeDocument::duService($moi['service']);
        $statuts = ['ACCEPTEE' => 'Acceptée', 'REFUSEE' => 'Refusée'];

        // Une valeur inconnue est simplement ignorée
        $filtres = [
            'type'     => isset($types[$this->get('type')]) ? $this->get('type') : '',
            'statut'   => isset($statuts[$this->get('statut')]) ? $this->get('statut') : '',
            'du'       => dateValide($this->get('du')) ? $this->get('du') : '',
            'au'       => dateValide($this->get('au')) ? $this->get('au') : '',
            'etudiant' => mb_substr($this->get('etudiant'), 0, 100),
        ];
        $filtreActif   = array_filter($filtres, fn($v) => $v !== '') !== [];
        $erreurPeriode = $filtres['du'] !== '' && $filtres['au'] !== '' && $filtres['du'] > $filtres['au']
            ? 'La date de début doit précéder la date de fin.'
            : null;

        $page     = max(1, (int) $this->get('page'));
        $resultat = $erreurPeriode
            ? ['lignes' => [], 'total' => 0]
            : Demande::historique($filtres, $moi['service'], $page, self::PAR_PAGE);
        $pages = max(1, (int) ceil($resultat['total'] / self::PAR_PAGE));
        if ($page > $pages) {
            $page     = $pages;
            $resultat = Demande::historique($filtres, $moi['service'], $page, self::PAR_PAGE);
        }

        $this->afficher('demande/historique', ['titre' => 'Historique', 'espace' => 'admin']
            + compact('moi', 'types', 'statuts', 'filtres', 'filtreActif', 'erreurPeriode', 'resultat', 'page', 'pages'));
    }

    /**
     * Détail d'une demande (ESCO-15 — étape 10). L'administrateur consulte en lecture seule.
     * Ouverte depuis l'historique ou le dashboard, la page propose d'y revenir (ESCO-41, ESCO-40).
     */
    public function detail(): void
    {
        [$agent, $demande] = $this->demandeDemandee();
        $peutDecider = $agent !== null && $demande->statut === 'EN_ATTENTE';
        $fichierPdf  = $demande->fichierPdf();   // le PDF est produit s'il n'existe pas encore

        $this->afficher('demande/detail', [
            'titre'      => 'Demande',
            'espace'     => 'admin',
            'retour'     => $this->lienRetour(),
            'etudiant'   => Etudiant::trouver($demande->numeroApogee),
            'service'    => TypeDocument::trouver($demande->codeTypeDocument),
            'motifs'     => $peutDecider ? MotifRefus::actifs() : [],
            'motifRefus' => $demande->idMotifRefus !== null ? MotifRefus::trouver($demande->idMotifRefus) : null,
            'fichierPdf' => $fichierPdf !== null ? basename($fichierPdf) : null,
            'message'    => $this->lireMessage('message_decision'),
            'csrf'       => $this->jeton('decision'),
        ] + compact('agent', 'demande', 'peutDecider'));
    }

    /**
     * PDF d'une demande, relu par l'agent avant sa décision (ESCO-15 — étape 10).
     * Le PDF n'a pas d'adresse directe : il passe par cette action protégée.
     */
    public function telecharger(): void
    {
        $moi      = $this->exigerConnexion();
        $personne = Personnel::trouverParLogin($moi['login']);
        $demande  = Demande::trouver($this->get('numero'));

        $autorise = $demande !== null
            && ($personne instanceof Administrateur || ($personne instanceof Agent && $personne->peutTraiter($demande)));
        if (!$autorise) {
            http_response_code(404);
            exit('Document introuvable.');
        }

        $fichier = $demande->fichierPdf();
        if ($fichier === null) {
            http_response_code(500);
            exit('Le PDF n’a pas pu être produit. Vérifiez que l’extension GD est activée (voir le README).');
        }

        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . basename($fichier) . '"');
        header('Content-Length: ' . filesize($fichier));
        header('X-Content-Type-Options: nosniff');
        readfile($fichier);
    }

    // ---------- Décision de l'agent (étape 11 ; tests T7 et T8) ----------

    public function valider(): void
    {
        $this->decider(fn(Agent $agent, Demande $demande): array => $this->messageDecision('validée', $agent->valider($demande)));
    }

    public function refuser(): void
    {
        $this->decider(function (Agent $agent, Demande $demande): array {
            try {
                return $this->messageDecision('refusée', $agent->refuser($demande, (int) $this->post('motif'), $this->post('message')));
            } catch (InvalidArgumentException) {
                return ['danger', 'Choisissez un motif et écrivez un message pour l\'étudiant.'];   // RG-11
            }
        });
    }

    /** Renvoie l'email de la décision quand le premier envoi a échoué */
    public function renvoyer(): void
    {
        $this->decider(fn(Agent $agent, Demande $demande): array => match ($agent->renvoyerEmail($demande)) {
            true  => ['success', 'Email envoyé à l\'étudiant.'],
            false => ['warning', 'L\'email n\'a pas pu être envoyé. Réessayez dans quelques minutes.'],
            null  => ['info', 'L\'email de cette demande a déjà été envoyé.'],
        }, false);
    }

    /**
     * Partie commune des trois actions : contrôles, action, message, puis redirection
     * (un rafraîchissement ne rejoue pas la décision).
     *
     * @param callable $action    reçoit l'agent et la demande, renvoie le message [type, texte]
     * @param bool     $versListe après une décision, l'agent revient à sa liste
     */
    private function decider(callable $action, bool $versListe = true): void
    {
        [$agent, $demande] = $this->demandeDemandee();
        $detail = 'demande/detail?numero=' . urlencode($demande->numeroSuivi);
        if (!$this->estPost()) {
            $this->rediriger($detail);
        }

        if ($agent === null) {
            $message = ['danger', 'Seul un agent du service peut traiter une demande.'];
        } elseif (!$this->jetonValide('decision')) {
            $message = ['danger', 'La page a expiré. Réessayez.'];
        } else {
            $message = $action($agent, $demande);
        }
        $_SESSION['message_decision'] = $message;

        // Erreur, ou email non envoyé : on reste sur la demande (avec le bouton « Renvoyer l'email »)
        $this->rediriger($versListe && $message[0] !== 'danger' && !$demande->emailARenvoyer()
            ? 'demande/liste?type=' . urlencode($demande->codeTypeDocument)
            : $detail);
    }

    /** Message affiché après une validation ou un refus */
    private function messageDecision(string $decision, array $resultat): array
    {
        if (!$resultat['decision']) {
            return ['info', 'Cette demande a déjà été traitée.'];
        }
        return $resultat['email']
            ? ['success', 'Demande ' . $decision . ', email envoyé à l\'étudiant.']
            : ['warning', 'Demande ' . $decision . ' et enregistrée, mais l\'email n\'a pas pu être envoyé à l\'étudiant.'];
    }

    /**
     * Demande de l'adresse (?numero=…), avec l'agent connecté (null pour l'administrateur).
     * Demande inconnue ou d'un autre service : même page, sans révéler quoi que ce soit (RG-16).
     *
     * @return array{0: ?Agent, 1: Demande}
     */
    private function demandeDemandee(): array
    {
        $moi      = $this->exigerConnexion();
        $personne = Personnel::trouverParLogin($moi['login']);
        $agent    = $personne instanceof Agent ? $personne : null;
        $demande  = Demande::trouver($this->get('numero'));

        if ($demande === null || ($agent !== null && !$agent->peutTraiter($demande))) {
            http_response_code(404);
            $this->afficher('demande/introuvable', ['titre' => 'Demande', 'espace' => 'admin', 'retour' => $this->lienRetour()]);
            exit;
        }
        return [$agent, $demande];
    }

    /**
     * Lien de retour du détail : [adresse, texte]. Depuis l'historique, on y revient avec les mêmes
     * filtres : seuls les filtres connus sont repris, et le lien ne mène jamais à un autre site.
     */
    private function lienRetour(): array
    {
        if (is_string($_GET['historique'] ?? null)) {
            parse_str($_GET['historique'], $recherche);
            $recherche = array_filter(
                array_intersect_key($recherche, array_flip(['etudiant', 'type', 'statut', 'du', 'au', 'page'])),
                fn($valeur) => is_string($valeur) && $valeur !== '' && mb_strlen($valeur) <= 100
            );
            return [url('demande/historique') . ($recherche ? '?' . http_build_query($recherche) : ''), 'Retour à l\'historique'];
        }
        if ($this->get('depuis') === 'dashboard') {
            return [url('dashboard/index'), 'Retour au dashboard'];
        }
        return [url('demande/liste'), 'Retour aux demandes'];
    }
}
