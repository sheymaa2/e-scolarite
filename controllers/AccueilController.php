<?php
/** Page d'accueil (étape 1 de la spécification) : l'étudiant choisit directement son action. */
class AccueilController extends Controller
{
    public function index(): void
    {
        $this->afficher('accueil/index', [
            'titre'         => 'Accueil',
            'menu'          => '',
            'pleineLargeur' => true,                    // le bandeau bleu occupe toute la largeur
            'csrf'          => $this->jeton('suivi'),   // le formulaire de suivi est envoyé à demande/suivre
            'documents'     => ['Attestation de scolarité', 'Attestation de réussite', 'Relevé de notes', 'Convention de stage'],
        ]);
    }
}
