<?php
/** Journal des actions, en lecture seule (ESCO-20 — étape 15, RG-19). */
class JournalController extends Controller
{
    public function liste(): void
    {
        $this->exigerConnexion(Personnel::PROFIL_ADMIN);

        $this->afficher('journal/liste', [
            'titre'  => 'Journal des actions',
            'espace' => 'admin',
            'lignes' => JournalAction::lister(300),
        ]);
    }
}
