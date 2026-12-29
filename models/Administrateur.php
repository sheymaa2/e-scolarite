<?php
/**
 * Administrateur — superviseur de la plateforme (spécialisation de Personnel).
 *
 * Diagramme de classes : Administrateur (hérite de Personnel). Son seul rôle est de superviser :
 * il ne valide, ne refuse et ne répond à aucune demande (RG-18).
 *
 * Les opérations du diagramme sont ajoutées par les tickets concernés
 * (consulterTableauDeBord : ESCO-17 ; relancer : ESCO-20).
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

    /**
     * Relance un service (ESCO-20 — étape 16, diagramme de séquence 7 « Supervision : relancer un service »).
     *
     * $numero est soit un numéro de suivi de demande (DEM-…), soit un numéro de réclamation (REC-…).
     *  - Demande : relancée seulement si elle est encore EN_ATTENTE et en retard (RG-12).
     *  - Réclamation : relancée seulement si elle est encore OUVERTE.
     * La relance met « relancee » à 1 : l'élément remonte en tête de la liste du service avec la
     * mention « relancée ». Elle ne change aucun statut (RG-18) et est inscrite au journal (RG-19).
     *
     * @return bool true si la relance est enregistrée, false si elle n'est plus possible
     *              (la demande ou la réclamation a déjà été traitée entre-temps)
     */
    public function relancer(string $numero): bool
    {
        $bd = Database::getConnexion();

        if (str_starts_with($numero, 'REC-')) {
            // estOuverte()
            $requete = $bd->prepare("UPDATE reclamation SET relancee = 1 WHERE numero = ? AND statut = 'OUVERTE'");
            $requete->execute([$numero]);
            $relancee = $requete->rowCount() > 0;
        } else {
            // estEnRetard()
            $requete = $bd->prepare("SELECT date_depot FROM demande WHERE numero_suivi = ? AND statut = 'EN_ATTENTE'");
            $requete->execute([$numero]);
            $dateDepot = $requete->fetchColumn();
            $relancee  = $dateDepot !== false && self::estEnRetard($dateDepot);
            if ($relancee) {
                $bd->prepare('UPDATE demande SET relancee = 1 WHERE numero_suivi = ?')->execute([$numero]);
            }
        }

        if ($relancee) {
            JournalAction::enregistrer($this, 'RELANCE', $numero);
        }
        return $relancee;
    }

    /** Demandes EN_ATTENTE en retard (RG-12), de la plus ancienne à la plus récente */
    public static function demandesEnRetard(): array
    {
        $lignes = Database::getConnexion()->query(
            "SELECT d.numero_suivi, d.date_depot, d.relancee, t.libelle AS type_document,
                    s.nom AS service, CONCAT(e.prenom, ' ', e.nom) AS etudiant
             FROM demande d
             JOIN type_document t ON t.code = d.code_type_document
             JOIN service s ON s.code = t.code_service
             JOIN etudiant e ON e.numero_apogee = d.numero_apogee
             WHERE d.statut = 'EN_ATTENTE'
             ORDER BY d.date_depot"
        )->fetchAll();
        return array_values(array_filter($lignes, fn(array $l): bool => self::estEnRetard($l['date_depot'])));
    }

    /** Réclamations encore OUVERTES, de la plus ancienne à la plus récente */
    public static function reclamationsOuvertes(): array
    {
        return Database::getConnexion()->query(
            "SELECT r.numero, r.numero_suivi, r.objet, r.date_depot, r.relancee, s.nom AS service
             FROM reclamation r
             JOIN demande d ON d.numero_suivi = r.numero_suivi
             JOIN type_document t ON t.code = d.code_type_document
             JOIN service s ON s.code = t.code_service
             WHERE r.statut = 'OUVERTE'
             ORDER BY r.date_depot"
        )->fetchAll();
    }

    /**
     * RG-12 : une demande est en retard quand elle attend depuis plus de DELAI_RETARD_JOURS
     * jours ouvrables. Le calcul est fait par Demande::estEnRetard() (diagramme de classes).
     */
    public static function estEnRetard(string $dateDepot): bool
    {
        return Demande::estEnRetard($dateDepot);
    }

    /** Liste les services disponibles (SAE, STAGES) */
    public static function listerServices(): array
    {
        return Database::getConnexion()
            ->query('SELECT code, nom FROM service ORDER BY nom')
            ->fetchAll();
    }

    /** Liste tous les agents avec leur service et leur statut */
    public static function listerAgents(): array
    {
        return Database::getConnexion()->query(
            'SELECT p.id, p.nom, p.email_professionnel, p.login, p.actif,
                    p.mot_de_passe_provisoire, a.code_service, s.nom AS nom_service
             FROM personnel p
             JOIN agent a ON a.id_personnel = p.id
             JOIN service s ON s.code = a.code_service
             ORDER BY p.actif DESC, p.nom ASC'
        )->fetchAll();
    }

    /** Vérifie si un login ou un email existe déjà dans personnel */
    private static function loginOuEmailExiste(string $login, string $email, ?int $exclureId = null): bool
    {
        $sql = 'SELECT 1 FROM personnel WHERE (login = ? OR email_professionnel = ?)';
        $params = [$login, $email];
        if ($exclureId !== null) {
            $sql .= ' AND id != ?';
            $params[] = $exclureId;
        }
        $req = Database::getConnexion()->prepare($sql);
        $req->execute($params);
        return (bool) $req->fetchColumn();
    }

    /**
     * Crée un compte agent et l'affecte à un service.
     * Journalise l'action MODIF_COMPTE.
     */
    public function creerAgent(
        string $nom,
        string $email,
        string $login,
        string $motDePasseProvisoire,
        string $codeService,
        ?string &$erreur = null
    ): bool {
        if (self::loginOuEmailExiste($login, $email)) {
            $erreur = 'Cet identifiant ou cet email professionnel est déjà utilisé.';
            return false;
        }

        $bd = Database::getConnexion();
        $bd->beginTransaction();
        try {
            $req = $bd->prepare(
                'INSERT INTO personnel (nom, email_professionnel, login, mot_de_passe_hache, actif, mot_de_passe_provisoire, nb_echecs, bloque_jusqua)
                 VALUES (?, ?, ?, ?, 1, 1, 0, NULL)'
            );
            $req->execute([
                $nom,
                $email,
                $login,
                password_hash($motDePasseProvisoire, PASSWORD_DEFAULT),
            ]);
            $idAgent = (int) $bd->lastInsertId();

            $reqAgent = $bd->prepare('INSERT INTO agent (id_personnel, code_service) VALUES (?, ?)');
            $reqAgent->execute([$idAgent, $codeService]);

            JournalAction::enregistrer($this, 'MODIF_COMPTE', 'AGENT-' . $idAgent . ' (' . $login . ')');
            $bd->commit();
            return true;
        } catch (Throwable $e) {
            $bd->rollBack();
            $erreur = 'Erreur lors de la création de l’agent.';
            return false;
        }
    }

    /**
     * Modifie un agent existant (y compris son service).
     * Le mot de passe est mis à jour uniquement si $nouveauMdp est non vide.
     */
    public function modifierAgent(
        int $idAgent,
        string $nom,
        string $email,
        string $login,
        string $codeService,
        string $nouveauMdp = '',
        ?string &$erreur = null
    ): bool {
        if (self::loginOuEmailExiste($login, $email, $idAgent)) {
            $erreur = 'Cet identifiant ou cet email professionnel est déjà utilisé par un autre compte.';
            return false;
        }

        $bd = Database::getConnexion();
        $bd->beginTransaction();
        try {
            if ($nouveauMdp !== '') {
                $req = $bd->prepare(
                    'UPDATE personnel
                     SET nom = ?, email_professionnel = ?, login = ?, mot_de_passe_hache = ?, mot_de_passe_provisoire = 1
                     WHERE id = ?'
                );
                $req->execute([$nom, $email, $login, password_hash($nouveauMdp, PASSWORD_DEFAULT), $idAgent]);
            } else {
                $req = $bd->prepare(
                    'UPDATE personnel SET nom = ?, email_professionnel = ?, login = ? WHERE id = ?'
                );
                $req->execute([$nom, $email, $login, $idAgent]);
            }

            $reqService = $bd->prepare('UPDATE agent SET code_service = ? WHERE id_personnel = ?');
            $reqService->execute([$codeService, $idAgent]);

            JournalAction::enregistrer($this, 'MODIF_COMPTE', 'AGENT-' . $idAgent . ' (' . $login . ')');
            $bd->commit();
            return true;
        } catch (Throwable $e) {
            $bd->rollBack();
            $erreur = 'Erreur lors de la modification de l’agent.';
            return false;
        }
    }

    /**
     * Désactive (actif = false) ou réactive (actif = true) un compte agent
     * sans le supprimer, afin de préserver ses actions dans le Journal et l'Historique (RG-23).
     */
    public function changerStatutAgent(int $idAgent, bool $actif): bool
    {
        $bd = Database::getConnexion();
        $req = $bd->prepare(
            'UPDATE personnel p
             JOIN agent a ON a.id_personnel = p.id
             SET p.actif = ?
             WHERE p.id = ?'
        );
        $req->execute([$actif ? 1 : 0, $idAgent]);

        if ($req->rowCount() > 0) {
            $statutTexte = $actif ? 'REACTIVATION' : 'DESACTIVATION';
            JournalAction::enregistrer($this, 'MODIF_COMPTE', 'AGENT-' . $idAgent . ' (' . $statutTexte . ')');
            return true;
        }
        return false;
    }
}
