<?php
/** Connexion et déconnexion du personnel (ESCO-13 — étape 8 de la spécification). */
class PersonnelController extends Controller
{
    /** Agents et administrateur se connectent ici ; le profil détermine l'espace ouvert */
    public function connexion(): void
    {
        // Déjà connecté : directement vers son espace
        if ($moi = Personnel::courant()) {
            $this->rediriger($this->espaceDe($moi));
        }

        $info    = $this->lireMessage('info_connexion');   // ex. « Vous avez été déconnecté. »
        $login   = $this->post('login');
        $erreurs = [];      // erreurs par champ, affichées sous le champ
        $echec   = null;    // message général

        if ($this->estPost()) {
            $motDePasse = is_string($_POST['mot_de_passe'] ?? null) ? $_POST['mot_de_passe'] : '';

            if (!$this->jetonValide('connexion')) {
                $echec = 'La page a expiré. Réessayez.';
            } else {
                if ($login === '') {
                    $erreurs['login'] = 'Ce champ est obligatoire.';
                }
                if ($motDePasse === '') {
                    $erreurs['mot_de_passe'] = 'Ce champ est obligatoire.';
                }
                if (!$erreurs) {
                    if (Personnel::seConnecter($login, $motDePasse, $message)) {
                        $this->rediriger($this->espaceDe(Personnel::courant()));
                    }
                    $echec = $message;   // l'identifiant reste affiché, le mot de passe est effacé (RG-02)
                }
            }
        }

        $this->afficher('personnel/connexion', [
            'titre' => 'Connexion',
            'csrf'  => $this->jeton('connexion'),
        ] + compact('info', 'login', 'erreurs', 'echec'));
    }

    public function deconnexion(): void
    {
        Personnel::seDeconnecter();
        $_SESSION['info_connexion'] = 'Vous avez été déconnecté.';
        $this->rediriger('personnel/connexion');
    }
}
