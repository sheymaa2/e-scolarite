<?php
/**
 * Administrateur — superviseur de la plateforme (spécialisation de Personnel).
 *
 * Diagramme de classes : Administrateur (hérite de Personnel). Son seul rôle est de superviser :
 * il ne valide, ne refuse et ne répond à aucune demande (RG-18).
 *
 * Les opérations du diagramme sont ajoutées par les tickets concernés
 * (consulterTableauDeBord : ESCO-17 ; relancer : ESCO-20 ; exporterStatistiques : ESCO-22).
 */
class Administrateur extends Personnel
{
    public static function depuisLigne(array $l): Administrateur
    {
        $admin = new Administrateur();
        $admin->remplir($l);
        return $admin;
    }

    public function getProfil(): string
    {
        return self::PROFIL_ADMIN;
    }

    public function getCodeService(): ?string
    {
        return null;
    }
}
