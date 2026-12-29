# e-Scolarité

Plateforme de services pour les étudiants de l'ENSA de Tétouan : demande et suivi en ligne des documents administratifs (attestation de scolarité, attestation de réussite, relevé de notes, convention de stage).

Projet du module **Méthodologies et Génie Logiciel** — Génie Informatique, 2e année.
Équipe : Amal MNAHAJ, Chaimaa RACILE, Farah BEL AALI, Omar EL HORRE, Souraya LAZAAR.
Encadrant : Pr. Mohamed Yassin CHKOURI.

Les règles de travail de l'équipe sont dans le **cahier des charges du livrable 3**. Les noms des classes, des méthodes et des tables suivent le **document de conception**.

## Technologies

PHP 8 (sans framework) · MySQL · Bootstrap 5 · Dompdf (PDF) · PHPMailer + Mailtrap (emails) · XAMPP

## Installation (une seule fois)

1. Installer **XAMPP**, démarrer **Apache** et **MySQL**.
   Activer l'extension GD (nécessaire aux PDF) : XAMPP → Apache → Config → PHP (php.ini), enlever le `;` devant `extension=gd`, enregistrer, puis Stop/Start Apache.
2. Cloner le dépôt dans le dossier de XAMPP :
   ```
   cd C:/xampp/htdocs
   git clone https://github.com/sheymaa2/e-scolarite.git
   cd e-scolarite
   git checkout develop
   ```
3. Dans **phpMyAdmin** (`http://localhost/phpmyadmin`), importer `database/schema.sql` puis `database/seed.sql`.
   Ces fichiers créent la base `escolarite` et la remplissent avec des données de test fictives.
4. Copier `config/config.example.php` en `config/config.php`, puis y mettre ses identifiants Mailtrap.
   `config/config.php` n'est jamais envoyé sur GitHub.
5. Ouvrir **http://localhost/e-scolarite** : la page d'accueil doit s'afficher.

Les bibliothèques Dompdf et PHPMailer sont déjà dans `vendor/` : rien à installer.

## Architecture MVC

Toutes les pages passent par `index.php`. L'adresse a la forme **controller/action** :

```
/e-scolarite/demande/creer              =>  DemandeController::creer()
/e-scolarite/demande/detail?numero=…    =>  DemandeController::detail()
/e-scolarite/                           =>  AccueilController::index()
```

```
e-scolarite/
  index.php      contrôleur frontal : lit l'adresse et appelle l'action
  .htaccess      envoie les adresses à index.php, interdit l'accès direct aux dossiers internes
  controllers/   un contrôleur par sujet ; Controller.php contient les méthodes communes
  models/        une classe par classe du diagramme + FormulaireDemande, Database, Mailer, PdfGenerator
  views/         <controller>/<action>.php ; gabarit/ (en-tête, pied) ; partiels/ (dessins, étapes)
  templates/     documents/ : modèles HTML des 4 PDF (chemins enregistrés dans la base)
  config/        config.example.php, init.php (config.php : local, ignoré)
  database/      schema.sql, seed.sql
  assets/        css/, js/, img/
  storage/       documents/ (PDF générés, ignorés par Git)
  vendor/        Dompdf et PHPMailer
```

| Adresse | Page | Accès |
|---|---|---|
| `accueil/index` | Accueil | tous |
| `demande/creer`, `demande/confirmer`, `demande/suivre` | Faire, confirmer et suivre une demande | étudiant |
| `etudiant/historique` | Voir toutes mes demandes | étudiant |
| `reclamation/creer` | Déposer une réclamation | étudiant |
| `personnel/connexion`, `personnel/deconnexion` | Connexion du personnel | personnel |
| `dashboard/index` | Dashboard | personnel |
| `demande/liste`, `demande/historique`, `demande/detail`, `demande/telecharger` | Demandes et PDF | personnel |
| `demande/valider`, `demande/refuser`, `demande/renvoyer` | Décision et renvoi de l'email | agent |
| `reclamation/liste`, `reclamation/repondre` | Réclamations | agent |
| `relance/liste`, `relance/envoyer` | Relances | administrateur |
| `agent/liste`, `agent/creer`, `agent/modifier`, `agent/statut` | Comptes des agents | administrateur |
| `journal/liste` | Journal des actions | administrateur |

Les adresses utilisent le module `rewrite` d'Apache, déjà activé dans XAMPP. Si l'accueil s'affiche mais que les autres pages donnent « Not Found », vérifier dans `httpd.conf` que la ligne `LoadModule rewrite_module` n'a pas de `#` et que `AllowOverride All` est présent pour `htdocs`.

## Écrire une page

1. **Le modèle** (`models/`) contient les requêtes SQL et les règles de gestion.
2. **Le contrôleur** (`controllers/`) lit la requête, appelle le modèle, puis affiche une vue :

```php
class JournalController extends Controller
{
    public function liste(): void                       // adresse : journal/liste
    {
        $this->exigerConnexion(Personnel::PROFIL_ADMIN);

        $this->afficher('journal/liste', [              // views/journal/liste.php
            'titre'  => 'Journal des actions',
            'espace' => 'admin',
            'lignes' => JournalAction::lister(300),     // $lignes dans la vue
        ]);
    }
}
```

3. **La vue** (`views/`) affiche seulement les variables reçues. L'en-tête et le pied sont ajoutés par `afficher()`.

Un nom d'action s'écrit en minuscules, en un seul mot. Une méthode qui n'est pas une page est `private`.

Règles à respecter partout :

- base de données : uniquement `Database::getConnexion()` et des **requêtes préparées**, dans `models/` ;
- affichage : tout texte venant d'un formulaire ou de la base passe par `e($texte)` ;
- adresses internes : `url('demande/suivre')` ;
- formulaire POST : `$this->jeton('nom')` transmis à la vue (`$csrf`), `$this->jetonValide('nom')` à la réception ;
- statuts : `EN_ATTENTE`, `ACCEPTEE`, `REFUSEE`, `OUVERTE`, `TRAITEE`, avec les classes CSS `statut-en-attente`, `statut-acceptee`, etc.

## Travailler avec Git

On ne travaille **jamais** sur `main` ni sur `develop`. Une branche par ticket Jira :

```
git checkout develop
git pull
git checkout -b feature/ESCO-7-formulaire
# ... travail, commits fréquents : "ESCO-7 ajoute les champs de la convention"
git push -u origin feature/ESCO-7-formulaire
```

Puis une **pull request vers `develop`** sur GitHub. `develop` est fusionnée dans `main` à la fin de chaque sprint (v0.1, v0.2, v1.0).

Avant le premier commit, chacun configure Git avec l'email de son compte GitHub :

```
git config --global user.name "Prénom Nom"
git config --global user.email "email-du-compte-github"
```

## Comptes de test

Créés par `database/seed.sql` (données fictives, mot de passe de test uniquement) :

| Login | Rôle | Mot de passe |
|---|---|---|
| `agent.sae` | Agent du service des affaires estudiantines | `Test1234!` |
| `agent.stages` | Agent du service des stages | `Test1234!` |
| `admin` | Administrateur | `Test1234!` |

Demandes utiles pour les tests (email + numéro de suivi dans « Suivre ma demande ») :

| Étudiant (email) | Numéro de suivi | Situation |
|---|---|---|
| sara.alami@etu.uae.ac.ma | DEM-2026-0042-K7Q | Refusée, réclamation ouverte |
| imane.berrada@etu.uae.ac.ma | DEM-2026-0029-T8R | Acceptée |
| hajar.idrissi@etu.uae.ac.ma | DEM-2026-0033-W5N | En attente, en retard (RG-12) |
| youssef.benani@etu.uae.ac.ma | DEM-2026-0038-M2X | En retard, réclamation ouverte |
| mehdi.chraibi@etu.uae.ac.ma | DEM-2026-0046-H2D | En attente récente ; aucun résultat publié (RG-08) |

Pour remettre la base à zéro : réimporter `schema.sql` puis `seed.sql`.