<?php
/**
 * Historique de l'étudiant par lien email (ESCO-19 — étape 6 de la spécification ;
 * séquence « Consulter l'historique », RG-01, RG-02, RG-03, RG-20).
 *
 * Une seule page, deux états :
 *  - sans jeton : formulaire « Voir toutes mes demandes » (email, N° Apogée, CIN). La réponse est
 *    TOUJOURS la même, que l'identité soit reconnue ou non ; le lien (valable 24 h) n'est envoyé
 *    que si elle l'est (RG-02) ;
 *  - avec ?jeton=… : si le lien est valide, la liste des demandes de l'étudiant ; sinon le message
 *    « Ce lien n'est plus valide » et le formulaire.
 */
require_once __DIR__ . '/../config/init.php';

// Le jeton est dans l'adresse de la page : pas de cache, et l'adresse n'est jamais transmise à un autre site
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');

$heures = (int) Parametre::get('DELAI_CONFIRMATION_HEURES', '24');

// ---------- 1. Lien reçu par email ----------
$jeton    = (string) ($_GET['jeton'] ?? '');
$etudiant = null;
$demandes = [];
$expire   = false;

if ($jeton !== '') {
    $lien = Lien::trouver($jeton);
    if ($lien !== null && $lien->type === Lien::TYPE_HISTORIQUE && $lien->estValide()) {
        $etudiant = Etudiant::trouver($lien->numeroApogee);
        $demandes = $etudiant ? $etudiant->consulterHistorique() : [];
    }
    $expire = ($etudiant === null);
}

// ---------- 2. Formulaire « Voir toutes mes demandes » ----------
// Jeton anti-CSRF (section 15 de la spécification)
if (empty($_SESSION['csrf_historique'])) {
    $_SESSION['csrf_historique'] = bin2hex(random_bytes(32));
}

$envoye  = $_SESSION['succes_historique'] ?? null;
unset($_SESSION['succes_historique']);
$valeurs = [];
$erreurs = [];
$echec   = null;

if ($etudiant === null && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $email  = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
    $apogee = trim((string) ($_POST['numero_apogee'] ?? ''));
    $cin    = strtoupper(str_replace(' ', '', trim((string) ($_POST['cin'] ?? ''))));
    $valeurs = ['email' => $email, 'numero_apogee' => $apogee, 'cin' => $cin];

    if (!hash_equals($_SESSION['csrf_historique'], (string) ($_POST['csrf'] ?? ''))) {
        $echec = 'La page a expiré. Réessayez.';
    } else {
        if ($email === '') {
            $erreurs['email'] = 'Ce champ est obligatoire.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
            $erreurs['email'] = 'Saisissez une adresse email valide, par exemple prenom.nom@etu.uae.ac.ma.';
        }
        if ($apogee === '') {
            $erreurs['numero_apogee'] = 'Ce champ est obligatoire.';
        } elseif (!preg_match('/^\d{4,12}$/', $apogee)) {
            $erreurs['numero_apogee'] = 'Le N° Apogée ne contient que des chiffres.';
        }
        if ($cin === '') {
            $erreurs['cin'] = 'Ce champ est obligatoire.';
        } elseif (!preg_match('/^[A-Z]{1,2}\d{3,8}$/', $cin)) {
            $erreurs['cin'] = 'La CIN commence par une ou deux lettres suivies de chiffres, par exemple ZT123456.';
        }

        if (!$erreurs) {
            // RG-01 / RG-02 : les trois données ensemble ; on n'envoie le lien que si l'identité est reconnue,
            // mais la réponse affichée est la même dans tous les cas
            $reconnu = Etudiant::verifierIdentite($email, $apogee, $cin);
            if ($reconnu !== null) {
                Lien::envoyerHistorique($reconnu);
            }
            $_SESSION['succes_historique'] = 'Si ces informations sont correctes, un lien vient d’être envoyé '
                . 'à votre adresse institutionnelle. Il est valable ' . $heures . ' heures.';
            header('Location: ' . url('etudiant/historique.php'));   // évite un second envoi en rechargeant
            exit;
        }
    }
}

/** Classe Bootstrap d'un champ en erreur, et message sous le champ */
$invalide = fn(string $nom): string => isset($erreurs[$nom]) ? ' is-invalid' : '';
$erreur   = fn(string $nom): string => isset($erreurs[$nom])
    ? '<div class="invalid-feedback d-block">' . e($erreurs[$nom]) . '</div>' : '';
$valeur   = fn(string $nom): string => e($valeurs[$nom] ?? '');

$titre = $etudiant ? 'Mes demandes' : 'Voir toutes mes demandes';
require __DIR__ . '/../templates/header.php';
?>

<div class="row justify-content-center py-lg-3">
    <div class="col-lg-10 col-xl-9">
<?php if ($etudiant): ?>
        <div class="carte">
            <h1 class="carte-titre">Vos demandes</h1>
            <p class="carte-texte">
                Bonjour <?= e($etudiant->prenom) ?>, voici toutes vos demandes, de la plus récente à la plus ancienne.
            </p>

            <?php if (!$demandes): ?>
                <p class="mb-4">Vous n’avez encore fait aucune demande.</p>
            <?php else: ?>
                <div class="table-responsive tableau mb-4">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr><th>N° de suivi</th><th>Document</th><th>Statut</th><th>Déposée le</th><th>Traitée le</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($demandes as $d): ?>
                                <tr>
                                    <td class="text-nowrap"><strong><?= e($d['numero_suivi']) ?></strong></td>
                                    <td><?= e($d['type_document']) ?></td>
                                    <td>
                                        <span class="badge statut statut-<?= e(strtolower(str_replace('_', '-', $d['statut']))) ?>">
                                            <?= e(Demande::LIBELLES_STATUTS[$d['statut']] ?? $d['statut']) ?>
                                        </span>
                                        <?php if ($d['statut'] === 'REFUSEE' && !empty($d['motif_refus'])): ?>
                                            <div class="small text-secondary"><?= e($d['motif_refus']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= e(date('d/m/Y', strtotime($d['date_depot']))) ?></td>
                                    <td><?= $d['date_decision'] ? e(date('d/m/Y', strtotime($d['date_decision']))) : '—' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <div class="d-flex flex-wrap gap-2">
                <a href="<?= url('etudiant/suivi.php') ?>" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass me-2" aria-hidden="true"></i>Suivre une demande</a>
                <a href="<?= url('index.php') ?>" class="btn btn-contour">Retour à l’accueil</a>
            </div>
        </div>
<?php else: ?>
        <div class="carte">
            <h1 class="carte-titre">Voir toutes mes demandes</h1>
            <p class="carte-texte">
                Saisissez votre email institutionnel, votre N° Apogée et votre CIN. Si ces informations sont correctes,
                vous recevrez par email un lien, valable <?= $heures ?> heures, qui ouvre la liste de vos demandes.
            </p>

            <?php if ($expire): ?>
                <div class="alert alert-warning" role="alert">Ce lien n’est plus valide. Demandez-en un nouveau ci-dessous.</div>
            <?php endif; ?>
            <?php if ($envoye): ?>
                <div class="alert alert-success" role="status"><?= e($envoye) ?></div>
            <?php endif; ?>
            <?php if ($echec): ?>
                <div class="alert alert-danger" role="alert"><?= e($echec) ?></div>
            <?php endif; ?>

            <form action="<?= url('etudiant/historique.php') ?>" method="post" novalidate>
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_historique']) ?>">
                <div class="row g-3">
                    <div class="col-12">
                        <label for="email" class="form-label">Email institutionnel</label>
                        <input type="email" class="form-control<?= $invalide('email') ?>" id="email" name="email"
                               value="<?= $valeur('email') ?>" placeholder="prenom.nom@etu.uae.ac.ma"
                               autocomplete="email" maxlength="150" required>
                        <?= $erreur('email') ?>
                    </div>
                    <div class="col-sm-6">
                        <label for="numero_apogee" class="form-label">N° Apogée</label>
                        <input type="text" class="form-control<?= $invalide('numero_apogee') ?>" id="numero_apogee"
                               name="numero_apogee" value="<?= $valeur('numero_apogee') ?>" placeholder="Ex. 22000101"
                               inputmode="numeric" maxlength="12" required>
                        <?= $erreur('numero_apogee') ?>
                    </div>
                    <div class="col-sm-6">
                        <label for="cin" class="form-label">CIN</label>
                        <input type="text" class="form-control<?= $invalide('cin') ?>" id="cin" name="cin"
                               value="<?= $valeur('cin') ?>" placeholder="Ex. ZT123456" maxlength="20"
                               autocapitalize="characters" required>
                        <?= $erreur('cin') ?>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <button type="submit" class="btn btn-primary">Recevoir le lien</button>
                    <a href="<?= url('etudiant/suivi.php') ?>" class="btn btn-contour">Retour au suivi</a>
                </div>
            </form>
        </div>
<?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../templates/footer.php'; ?>