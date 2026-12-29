<?php
/**
 * Dashboard (ESCO-17 — étapes 13 et 14 de la spécification ; test T14).
 * L'administrateur voit l'activité de tous les services, l'agent celle de son service (RG-16).
 */
class DashboardController extends Controller
{
    public function index(): void
    {
        $moi = $this->exigerConnexion();

        $this->afficher('dashboard/index', [
            'titre'             => 'Dashboard',
            'espace'            => 'admin',
            'estAdministrateur' => $moi['profil'] === Personnel::PROFIL_ADMIN,
        ] + Statistiques::calculer($moi['service']));   // service null = tous les services
    }
}
