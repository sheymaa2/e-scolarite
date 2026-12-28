<?php
/**
 * Gestion des agents par l'administrateur :
 * - Créer un agent (nom, email, login, mot de passe provisoire, service)
 * - Modifier un agent (y compris changer son service)
 * - Désactiver / réactiver un agent au lieu de le supprimer (RG-23)
 * Chaque création/modification est inscrite dans le journal (MODIF_COMPTE).
 */
require_once __DIR__ . '/../config/init.php';

$moi = Personnel::exigerConnexion(Personnel::PROFIL_ADMIN);
$admin = Administrateur::depuisLigne([
    'id'                      => $moi['id'],
    'nom'                     => $moi['nom'],
    'email_professionnel'     => '',
    'login'                   => $moi['login'],
    'mot_de_passe_hache'      => '',
    'actif'                   => 1,
    'mot_de_passe_provisoire' => 0,
    'nb_echecs'               => 0,
    'bloque_jusqua'           => null,
]);

if (empty($_SESSION['csrf_agents'])) {
    $_SESSION['csrf_agents'] = bin2hex(random_bytes(32));
}

$succes = null;
$erreur = null;

// Traitement des formulaires POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_agents'], (string) ($_POST['csrf'] ?? ''))) {
        $erreur = 'La session du formulaire a expiré. Rechargez la page et réessayez.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'creer') {
            $nom     = trim($_POST['nom'] ?? '');
            $email   = trim($_POST['email'] ?? '');
            $login   = trim($_POST['login'] ?? '');
            $mdp     = $_POST['mot_de_passe'] ?? '';
            $service = trim($_POST['code_service'] ?? '');

            if ($nom === '' || $email === '' || $login === '' || $mdp === '' || $service === '') {
                $erreur = 'Tous les champs sont obligatoires pour créer un agent.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $erreur = 'Veuillez saisir une adresse email valide.';
            } elseif ($admin->creerAgent($nom, $email, $login, $mdp, $service, $msgErr)) {
                $succes = 'L’agent ' . $nom . ' a été créé et affecté au service ' . $service . '.';
            } else {
                $erreur = $msgErr;
            }
        } elseif ($action === 'modifier') {
            $idAgent = (int) ($_POST['id_agent'] ?? 0);
            $nom     = trim($_POST['nom'] ?? '');
            $email   = trim($_POST['email'] ?? '');
            $login   = trim($_POST['login'] ?? '');
            $mdp     = $_POST['mot_de_passe'] ?? '';
            $service = trim($_POST['code_service'] ?? '');

            if ($idAgent <= 0 || $nom === '' || $email === '' || $login === '' || $service === '') {
                $erreur = 'Veuillez remplir tous les champs obligatoires.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $erreur = 'Veuillez saisir une adresse email valide.';
            } elseif ($admin->modifierAgent($idAgent, $nom, $email, $login, $service, $mdp, $msgErr)) {
                $succes = 'Le compte de ' . $nom . ' a été mis à jour.';
            } else {
                $erreur = $msgErr;
            }
        } elseif ($action === 'statut') {
            $idAgent = (int) ($_POST['id_agent'] ?? 0);
            $actif   = ($_POST['actif'] ?? '0') === '1';

            if ($idAgent > 0 && $admin->changerStatutAgent($idAgent, $actif)) {
                $succes = $actif ? 'Le compte agent a été réactivé.' : 'Le compte agent a été désactivé (son historique reste conservé).';
            } else {
                $erreur = 'Impossible de modifier le statut de cet agent.';
            }
        }
    }
}

$services = Administrateur::listerServices();
$agents   = Administrateur::listerAgents();

// Une création ou une modification refusée : le panneau se rouvre avec l'erreur et les valeurs saisies
$saisie = $erreur !== null && in_array($_POST['action'] ?? '', ['creer', 'modifier'], true) ? $_POST : null;

// Si l'admin clique sur "Modifier", on charge l'agent concerné dans le formulaire
$agentEnEdition = null;
$idEdit = (int) ($saisie['id_agent'] ?? $_GET['modifier'] ?? 0);
if ($idEdit > 0) {
    foreach ($agents as $ag) {
        if ((int) $ag['id'] === $idEdit) {
            $agentEnEdition = $ag;
            break;
        }
    }
}

// Valeur d'un champ : ce qui vient d'être saisi, sinon l'agent à modifier, sinon vide
$valeur = fn(string $champ, string $colonne): string => (string) ($saisie[$champ] ?? $agentEnEdition[$colonne] ?? '');

// Le panneau est déjà ouvert à l'arrivée sur la page dans ces trois cas
$fenetreOuverte = $saisie !== null || $agentEnEdition !== null || isset($_GET['creer']);

$titre  = 'Gestion des agents';
$espace = 'admin';
require __DIR__ . '/../templates/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="titre-page mb-1">Gestion des agents</h1>
        <p class="mb-0" style="color: var(--esco-gris);">
            Créez des comptes agents, affectez leur service ou désactivez un compte sans supprimer son historique.
        </p>
    </div>
    <a href="<?= url('admin/journal.php') ?>" class="btn btn-contour"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i>Voir le journal</a>
</div>

<?php if ($succes): ?>
    <div class="alert alert-success" role="status"><?= e($succes) ?></div>
<?php endif; ?>
<?php if ($erreur && $saisie === null): ?>
    <div class="alert alert-danger" role="alert"><?= e($erreur) ?></div>
<?php endif; ?>

<!-- Tableau des agents -->
<div class="panneau">
    <div class="panneau-tete">
        <h2><i class="fa-solid fa-users me-2 icone-titre" aria-hidden="true"></i>Liste des agents (<?= count($agents) ?>)</h2>
        <a href="<?= url('admin/agents.php?creer=1') ?>" class="btn btn-primary" data-fenetre-agent><i class="fa-solid fa-user-plus me-2" aria-hidden="true"></i>Créer un agent</a>
    </div>
    <div class="table-responsive tableau">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Agent</th>
                    <th>Identifiant</th>
                    <th>Service</th>
                    <th>Statut</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$agents): ?>
                    <tr>
                        <td colspan="5" class="text-center py-4" style="color: var(--esco-gris);">
                            Aucun agent enregistré.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($agents as $ag): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold text-nowrap"><?= e($ag['nom']) ?></div>
                                <div class="small" style="color: var(--esco-gris);">
                                    <?= e($ag['email_professionnel']) ?>
                                </div>
                            </td>
                            <td><code><?= e($ag['login']) ?></code></td>
                            <td>
                                <span class="badge marque-neutre"><i class="fa-solid fa-building-columns" aria-hidden="true"></i>
                                    <?= e($ag['code_service']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ((int) $ag['actif'] === 1): ?>
                                    <span class="badge marque-actif"><i class="fa-solid fa-circle-check" aria-hidden="true"></i>Actif</span>
                                <?php else: ?>
                                    <span class="badge marque-neutre"><i class="fa-solid fa-ban" aria-hidden="true"></i>Désactivé</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-2">
                                    <a href="<?= url('admin/agents.php?modifier=' . (int) $ag['id']) ?>"
                                       class="btn btn-sm btn-contour" data-fenetre-agent><i class="fa-solid fa-pen" aria-hidden="true"></i>Modifier</a>

                                    <form action="<?= url('admin/agents.php') ?>" method="post" class="d-inline"
                                          onsubmit="return confirm('Confirmer le changement de statut de cet agent ?');">
                                        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_agents']) ?>">
                                        <input type="hidden" name="action" value="statut">
                                        <input type="hidden" name="id_agent" value="<?= (int) $ag['id'] ?>">
                                        <input type="hidden" name="actif" value="<?= (int) $ag['actif'] === 1 ? '0' : '1' ?>">
                                        <?php if ((int) $ag['actif'] === 1): ?>
                                            <button type="submit" class="btn btn-sm btn-contour btn-danger-discret"><i class="fa-solid fa-user-slash" aria-hidden="true"></i>Désactiver</button>
                                        <?php else: ?>
                                            <button type="submit" class="btn btn-sm btn-contour btn-succes-discret"><i class="fa-solid fa-user-check" aria-hidden="true"></i>Réactiver</button>
                                        <?php endif; ?>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Panneau « Créer un agent » / « Modifier un agent » : il glisse depuis la droite,
     le tableau reste visible à côté (ouvert par assets/js/agents.js) -->
<div class="offcanvas offcanvas-end panneau-agent<?= $fenetreOuverte ? ' a-ouvrir' : '' ?>" id="fenetreAgent" tabindex="-1" aria-labelledby="titreAgent" data-bs-backdrop="static">
    <form action="<?= url('admin/agents.php') ?>" method="post">
        <div class="offcanvas-header">
            <span class="panneau-agent-icone"><i class="fa-solid fa-<?= $agentEnEdition ? 'user-pen' : 'user-plus' ?>" aria-hidden="true"></i></span>
            <h2 id="titreAgent"><?= $agentEnEdition ? 'Modifier un agent' : 'Créer un agent' ?></h2>
            <a href="<?= url('admin/agents.php') ?>" class="btn-close" data-bs-dismiss="offcanvas" role="button" aria-label="Fermer"></a>
        </div>

        <div class="offcanvas-body">
            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_agents']) ?>">
            <input type="hidden" name="action" value="<?= $agentEnEdition ? 'modifier' : 'creer' ?>">
            <?php if ($agentEnEdition): ?>
                <input type="hidden" name="id_agent" value="<?= (int) $agentEnEdition['id'] ?>">
            <?php endif; ?>

            <?php if ($saisie !== null): ?>
                <div class="alert alert-danger" role="alert"><?= e($erreur) ?></div>
            <?php endif; ?>

            <!-- L'agent -->
            <div class="mb-3">
                <label for="nom" class="form-label">Nom complet</label>
                <div class="champ-icone">
                    <i class="fa-solid fa-user" aria-hidden="true"></i>
                    <input type="text" class="form-control" id="nom" name="nom"
                           value="<?= e($valeur('nom', 'nom')) ?>" required>
                </div>
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">Email professionnel</label>
                <div class="champ-icone">
                    <i class="fa-solid fa-envelope" aria-hidden="true"></i>
                    <input type="email" class="form-control" id="email" name="email"
                           value="<?= e($valeur('email', 'email_professionnel')) ?>" required>
                </div>
            </div>

            <!-- Son service : une carte par service, le nom complet reste lisible -->
            <fieldset class="panneau-agent-groupe">
                <legend class="form-label">Service affecté</legend>
                <?php foreach ($services as $s): ?>
                    <label class="carte-choix">
                        <input type="radio" class="form-check-input" name="code_service" value="<?= e($s['code']) ?>"
                               <?= $valeur('code_service', 'code_service') === $s['code'] ? 'checked' : '' ?> required>
                        <span><?= e($s['nom']) ?> <small>(<?= e($s['code']) ?>)</small></span>
                    </label>
                <?php endforeach; ?>
            </fieldset>

            <!-- Sa connexion -->
            <div class="panneau-agent-groupe">
                <div class="mb-3">
                    <label for="login" class="form-label">Identifiant (login)</label>
                    <div class="champ-icone">
                        <i class="fa-solid fa-id-badge" aria-hidden="true"></i>
                        <input type="text" class="form-control" id="login" name="login"
                               value="<?= e($valeur('login', 'login')) ?>" required>
                    </div>
                </div>
                <div>
                    <label for="mot_de_passe" class="form-label">
                        <?= $agentEnEdition ? 'Nouveau mot de passe provisoire (optionnel)' : 'Mot de passe provisoire' ?>
                    </label>
                    <div class="champ-icone">
                        <i class="fa-solid fa-lock" aria-hidden="true"></i>
                        <input type="password" class="form-control" id="mot_de_passe" name="mot_de_passe" autocomplete="new-password"
                               <?= $agentEnEdition ? '' : 'required' ?>>
                    </div>
                    <?php if ($agentEnEdition): ?>
                        <div class="form-text">Laissez vide pour conserver le mot de passe actuel.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Toujours visible en bas du panneau -->
        <div class="panneau-agent-actions">
            <a href="<?= url('admin/agents.php') ?>" class="btn btn-contour" data-bs-dismiss="offcanvas" role="button">Annuler</a>
            <button type="submit" class="btn btn-primary"><?= $agentEnEdition ? 'Enregistrer' : 'Créer l’agent' ?></button>
        </div>
    </form>
</div>

<script defer src="<?= url('assets/js/agents.js') ?>"></script>

<?php require __DIR__ . '/../templates/footer.php'; ?>