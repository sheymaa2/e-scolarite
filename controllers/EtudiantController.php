<?php
/** Historique de l'étudiant par lien email (ESCO-19 — étape 6 ; RG-01, RG-02, RG-03, RG-20). */
class EtudiantController extends Controller
{
    /**
     * Une seule page, deux états :
     *  - sans jeton : formulaire « Voir toutes mes demandes ». La réponse est TOUJOURS la même, que
     *    l'identité soit reconnue ou non ; le lien n'est envoyé que si elle l'est (RG-02) ;
     *  - avec ?jeton=… : si le lien est valide, la liste des demandes ; sinon un message et le formulaire.
     */
    public function historique(): void
    {
        // Le jeton est dans l'adresse : pas de cache, et l'adresse n'est jamais transmise à un autre site
        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');

        $heures   = (int) Parametre::get('DELAI_CONFIRMATION_HEURES', '24');
        $jeton    = $this->get('jeton');
        $etudiant = null;
        if ($jeton !== '') {
            $lien = Lien::trouver($jeton);
            if ($lien !== null && $lien->type === Lien::TYPE_HISTORIQUE && $lien->estValide()) {
                $etudiant = Etudiant::trouver($lien->numeroApogee);
            }
        }

        $envoye  = $this->lireMessage('succes_historique');
        $valeurs = [];
        $erreurs = [];
        $echec   = null;

        if ($etudiant === null && $this->estPost()) {
            $valeurs = [
                'email'         => mb_strtolower($this->post('email')),
                'numero_apogee' => $this->post('numero_apogee'),
                'cin'           => strtoupper(str_replace(' ', '', $this->post('cin'))),
            ];
            if (!$this->jetonValide('historique')) {
                $echec = 'La page a expiré. Réessayez.';
            } else {
                $erreurs = Etudiant::erreursIdentite(...array_values($valeurs));
                if (!$erreurs) {
                    $reconnu = Etudiant::verifierIdentite(...array_values($valeurs));
                    if ($reconnu !== null) {
                        Lien::envoyerHistorique($reconnu);
                    }
                    $_SESSION['succes_historique'] = 'Si ces informations sont correctes, un lien vient d’être envoyé '
                        . 'à votre adresse institutionnelle. Il est valable ' . $heures . ' heures.';
                    $this->rediriger('etudiant/historique');   // évite un second envoi en rechargeant
                }
            }
        }

        $this->afficher('etudiant/historique', [
            'titre'    => $etudiant ? 'Mes demandes' : 'Voir toutes mes demandes',
            'demandes' => $etudiant ? $etudiant->consulterHistorique() : [],
            'expire'   => $jeton !== '' && $etudiant === null,
            'csrf'     => $this->jeton('historique'),
        ] + compact('etudiant', 'heures', 'envoye', 'valeurs', 'erreurs', 'echec'));
    }
}
