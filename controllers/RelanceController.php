<?php
/**
 * Relances par l'administrateur (ESCO-20 — étape 16, diagramme de séquence 7).
 * Une relance ne change aucun statut (RG-18) et est inscrite au journal (RG-19).
 */
class RelanceController extends Controller
{
    /** Demandes en retard (RG-12) et réclamations ouvertes, chacune avec un bouton « Relancer » */
    public function liste(): void
    {
        $this->exigerConnexion(Personnel::PROFIL_ADMIN);

        $this->afficher('relance/liste', [
            'titre'        => 'Relances',
            'espace'       => 'admin',
            'message'      => $this->lireMessage('message_relance'),
            'demandes'     => Administrateur::demandesEnRetard(),
            'reclamations' => Administrateur::reclamationsOuvertes(),
            'csrf'         => $this->jeton('admin'),
        ]);
    }

    /** Bouton « Relancer » */
    public function envoyer(): void
    {
        $moi = $this->exigerConnexion(Personnel::PROFIL_ADMIN);

        if ($this->estPost()) {
            $numero = $this->post('numero');
            $admin  = Personnel::trouverParLogin($moi['login']);
            if (!$this->jetonValide('admin')) {
                $message = ['danger', 'La page a expiré. Réessayez.'];
            } elseif ($admin instanceof Administrateur && $numero !== '' && $admin->relancer($numero)) {
                $message = ['success', 'Relance enregistrée : ' . $numero . ' apparaît en tête de la liste du service avec la mention « relancée ».'];
            } else {
                $message = ['info', 'Relance non effectuée : ' . $numero . ' a déjà été traité(e) par le service. La liste est actualisée.'];
            }
            $_SESSION['message_relance'] = $message;
        }
        $this->rediriger('relance/liste');   // un rafraîchissement ne relance pas une 2e fois
    }
}
