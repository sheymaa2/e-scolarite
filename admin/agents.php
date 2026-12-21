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

// Si l'admin clique sur "Modifier", on charge l'agent concerné dans le formulaire
$agentEnEdition = null;
if (isset($_GET['modifier'])) {
    $idEdit = (int) $_GET['modifier'];
    foreach ($agents as $ag) {
        if ((int) $ag['id'] === $idEdit) {
            $agentEnEdition = $ag;
            break;
        }
    }
}

$titre  = 'Gestion des agents';
$espace = 'admin';
require __DIR__ . '/../templates/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1 fw-bold">Gestion des agents</h1>
        <p class="mb-0" style="color: var(--esco-gris);">
            Créez des comptes agents, affectez leur service ou désactivez un compte sans supprimer son historique.
        </p>
    </div>
    <a href="<?= url('admin/journal.php') ?>" class="btn btn-contour">Voir le journal</a>
</div>

<?php if ($succes): ?>
    <div class="alert alert-success" role="status"><?= e($succes) ?></div>
<?php endif; ?>
<?php if ($erreur): ?>
    <div class="alert alert-danger" role="alert"><?= e($erreur) ?></div>
<?php endif; ?>

<div class="row g-4">
    <!-- Formulaire Création / Modification -->
    <div class="col-lg-4">
        <div class="carte">
            <h2 class="h5 fw-bold mb-3">
                <?= $agentEnEdition ? 'Modifier un agent' : 'Créer un agent' ?>
            </h2>
            <form action="<?= url('admin/agents.php') ?>" method="post">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_agents']) ?>">
                <input type="hidden" name="action" value="<?= $agentEnEdition ? 'modifier' : 'creer' ?>">
                <?php if ($agentEnEdition): ?>
                    <input type="hidden" name="id_agent" value="<?= (int) $agentEnEdition['id'] ?>">
                <?php endif; ?>

                <div class="mb-3">
                    <label for="nom" class="form-label">Nom complet</label>
                    <input type="text" class="form-control" id="nom" name="nom"
                           value="<?= e($agentEnEdition['nom'] ?? '') ?>" required>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Email professionnel</label>
                    <input type="email" class="form-control" id="email" name="email"
                           value="<?= e($agentEnEdition['email_professionnel'] ?? '') ?>" required>
                </div>

                <div class="mb-3">
                    <label for="login" class="form-label">Identifiant (login)</label>
                    <input type="text" class="form-control" id="login" name="login"
                           value="<?= e($agentEnEdition['login'] ?? '') ?>" required>
                </div>

                <div class="mb-3">
                    <label for="code_service" class="form-label">Service affecté</label>
                    <select class="form-select" id="code_service" name="code_service" required>
                        <option value="">Choisir un service...</option>
                        <?php foreach ($services as $s): ?>
                            <option value="<?= e($s['code']) ?>"
                                <?= (($agentEnEdition['code_service'] ?? '') === $s['code']) ? 'selected' : '' ?>>
                                <?= e($s['nom']) ?> (<?= e($s['code']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-4">
                    <label for="mot_de_passe" class="form-label">
                        <?= $agentEnEdition ? 'Nouveau mot de passe provisoire (optionnel)' : 'Mot de passe provisoire' ?>
                    </label>
                    <input type="password" class="form-control" id="mot_de_passe" name="mot_de_passe"
                           <?= $agentEnEdition ? '' : 'required' ?>>
                    <?php if ($agentEnEdition): ?>
                        <div class="form-text">Laissez vide pour conserver le mot de passe actuel.</div>
                    <?php endif; ?>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">
                        <?= $agentEnEdition ? 'Enregistrer' : 'Créer l’agent' ?>
                    </button>
                    <?php if ($agentEnEdition): ?>
                        <a href="<?= url('admin/agents.php') ?>" class="btn btn-contour">Annuler</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Tableau des agents -->
    <div class="col-lg-8">
        <div class="carte">
            <h2 class="h5 fw-bold mb-3">Liste des agents (<?= count($agents) ?>)</h2>
            <div class="table-responsive">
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
                                        <div class="fw-semibold"><?= e($ag['nom']) ?></div>
                                        <div class="small" style="color: var(--esco-gris);">
                                            <?= e($ag['email_professionnel']) ?>
                                        </div>
                                    </td>
                                    <td><code><?= e($ag['login']) ?></code></td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            <?= e($ag['code_service']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ((int) $ag['actif'] === 1): ?>
                                            <span class="badge bg-success-subtle text-success">Actif</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary">Désactivé</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-2">
                                            <a href="<?= url('admin/agents.php?modifier=' . (int) $ag['id']) ?>"
                                               class="btn btn-sm btn-contour">Modifier</a>

                                            <form action="<?= url('admin/agents.php') ?>" method="post" class="d-inline"
                                                  onsubmit="return confirm('Confirmer le changement de statut de cet agent ?');">
                                                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_agents']) ?>">
                                                <input type="hidden" name="action" value="statut">
                                                <input type="hidden" name="id_agent" value="<?= (int) $ag['id'] ?>">
                                                <input type="hidden" name="actif" value="<?= (int) $ag['actif'] === 1 ? '0' : '1' ?>">
                                                <?php if ((int) $ag['actif'] === 1): ?>
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Désactiver</button>
                                                <?php else: ?>
                                                    <button type="submit" class="btn btn-sm btn-outline-success">Réactiver</button>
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
    </div>
</div>

<?php require __DIR__ . '/../templates/footer.php'; ?>