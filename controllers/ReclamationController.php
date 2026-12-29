<?php
/**
 * Réclamations : dépôt par l'étudiant (ESCO-12, étape 7), réponse par l'agent (ESCO-16, étape 12).
 */
class ReclamationController extends Controller
{
    // ---------- Étudiant ----------

    /**
     * Déposer une réclamation (RG-13 à RG-15). L'étudiant arrive depuis « Suivre ma demande », qui garde
     * en session son email et le numéro de suivi ; ils sont revérifiés ici à chaque affichage.
     */
    public function creer(): void
    {
        $acces    = $_SESSION['suivi'] ?? null;
        $demande  = null;
        $etudiant = null;
        if ($acces && Etudiant::suivreDemande($acces['email'], $acces['numero']) !== null) {
            $demande  = Demande::trouver($acces['numero']);
            $etudiant = $demande ? Etudiant::trouver($demande->numeroApogee) : null;
        }
        if (!$demande || !$etudiant) {
            $this->rediriger('demande/suivre');
        }

        $raison  = $demande->motifReclamationImpossible();   // null = réclamation possible
        $erreurs = [];
        $echec   = null;
        $objet   = '';
        $message = '';

        if ($raison === null && $this->estPost()) {
            $objet   = $this->post('objet');
            $message = $this->post('message');

            if (!$this->jetonValide('reclamation')) {
                $echec = 'La page a expiré. Réessayez.';
            } else {
                if ($objet === '') {
                    $erreurs['objet'] = 'Veuillez saisir l’objet de votre réclamation.';
                } elseif (mb_strlen($objet) > 100) {
                    $erreurs['objet'] = 'L’objet ne doit pas dépasser 100 caractères.';
                }
                if ($message === '') {
                    $erreurs['message'] = 'Veuillez saisir votre message.';
                } elseif (mb_strlen($message) > 1000) {
                    $erreurs['message'] = 'Le message ne doit pas dépasser 1000 caractères.';
                }
                if (!$erreurs) {
                    try {
                        $reclamation = $etudiant->deposerReclamation($demande, $objet, $message);
                        $_SESSION['succes_reclamation'] = 'Votre réclamation a été envoyée. Son numéro est ' . $reclamation->numero . '.';
                        $this->rediriger('demande/suivre');   // évite un second envoi en rechargeant
                    } catch (RuntimeException $exception) {
                        $echec  = $exception->getMessage();
                        $raison = $demande->motifReclamationImpossible();
                    }
                }
            }
        }

        $this->afficher('reclamation/creer', [
            'titre' => 'Déposer une réclamation',
            'csrf'  => $this->jeton('reclamation'),
        ] + compact('demande', 'raison', 'erreurs', 'echec', 'objet', 'message'));
    }

    // ---------- Agent ----------

    /** Réclamations du service ; ?numero=… ouvre le détail d'une réclamation */
    public function liste(): void
    {
        $this->afficherListe($this->agent(), $this->get('numero'));
    }

    /** Réponse à une réclamation (RG-17) : statut TRAITEE, journal, email à l'étudiant */
    public function repondre(): void
    {
        $agent = $this->agent();
        if (!$this->estPost()) {
            $this->rediriger('reclamation/liste');
        }

        $numero        = $this->post('numero');
        $reponse       = $this->post('reponse');
        $echec         = null;
        $erreurReponse = null;

        if (!$this->jetonValide('reclamations')) {
            $echec = 'La page a expiré. Réessayez.';
        } elseif ($reponse === '') {
            $erreurReponse = 'Veuillez saisir votre réponse.';
        } elseif (mb_strlen($reponse) > 2000) {
            $erreurReponse = 'La réponse ne doit pas dépasser 2000 caractères.';
        } else {
            $resultat = $agent->repondre($numero, $reponse);
            $_SESSION['message_reclamation'] = match ($resultat['emailEnvoye'] ?? null) {
                null  => ['info', 'Cette réclamation a déjà été traitée ou n’appartient pas à votre service.'],
                true  => ['success', 'Votre réponse a été envoyée à l’étudiant. La réclamation ' . $numero . ' est traitée.'],
                false => ['warning', 'Votre réponse est enregistrée, mais l’email n’a pas pu être envoyé à l’étudiant.'],
            };
            $this->rediriger('reclamation/liste?numero=' . rawurlencode($numero));   // évite un second envoi
        }
        $this->afficherListe($agent, $numero, $reponse, $echec, $erreurReponse);
    }

    private function agent(): Agent
    {
        $moi   = $this->exigerConnexion(Personnel::PROFIL_AGENT);
        $agent = Personnel::trouverParLogin($moi['login']);
        return $agent instanceof Agent ? $agent : $this->rediriger('demande/liste');
    }

    private function afficherListe(Agent $agent, string $numero, string $reponse = '', ?string $echec = null, ?string $erreurReponse = null): void
    {
        $liste = $agent->reclamationsDuService();
        if ($numero === '' && $liste) {
            $numero = $liste[0]['numero'];   // la première est ouverte par défaut
        }

        $this->afficher('reclamation/liste', [
            'titre'  => 'Réclamations',
            'espace' => 'admin',
            'menu'   => 'reclamation/liste',
            'service' => $agent->codeService,
            'detail' => $numero !== '' ? $agent->detailReclamation($numero) : null,
            'retour' => $this->lireMessage('message_reclamation'),   // [type, texte] laissé après une réponse
            'csrf'   => $this->jeton('reclamations'),
        ] + compact('liste', 'reponse', 'echec', 'erreurReponse'));
    }
}
