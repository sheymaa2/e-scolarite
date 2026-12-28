<?php
/**
 * Réclamations du service — espace agent (ESCO-16 — étape 12, RG-16, RG-17 ; maquette 6).
 * Liste des réclamations du service (ouvertes et traitées), le détail (demande liée et zone de réponse)
 * s'ouvre sous la ligne choisie.
 */
require_once __DIR__ . '/../config/init.php';

$moi   = Personnel::exigerConnexion(Personnel::PROFIL_AGENT);
$agent = Personnel::trouverParLogin($moi['login']);
if (!$agent instanceof Agent) {
    Personnel::rediriger('admin/demandes.php');
}

// Jeton anti-CSRF (section 15 de la spécification)
if (empty($_SESSION['csrf_reclamations'])) {
    $_SESSION['csrf_reclamations'] = bin2hex(random_bytes(32));
}

$retour = $_SESSION['message_reclamation'] ?? null;   // [type, texte] laissé après une réponse
unset($_SESSION['message_reclamation']);
$echec          = null;
$erreurReponse  = null;
$reponse        = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $numero  = trim((string) ($_POST['numero'] ?? ''));
    $reponse = trim((string) ($_POST['reponse'] ?? ''));

    if (!hash_equals($_SESSION['csrf_reclamations'], (string) ($_POST['csrf'] ?? ''))) {
        $echec = 'La page a expiré. Réessayez.';
    } elseif ($reponse === '') {
        $erreurReponse = 'Veuillez saisir votre réponse.';
    } elseif (mb_strlen($reponse) > 2000) {
        $erreurReponse = 'La réponse ne doit pas dépasser 2000 caractères.';
    } else {
        // RG-17 : statut TRAITEE, date de réponse, journal, email à l'étudiant
        $resultat = $agent->repondre($numero, $reponse);
        if ($resultat === null) {
            $_SESSION['message_reclamation'] = ['info', 'Cette réclamation a déjà été traitée ou n’appartient pas à votre service.'];
        } elseif ($resultat['emailEnvoye']) {
            $_SESSION['message_reclamation'] = ['success', 'Votre réponse a été envoyée à l’étudiant. La réclamation ' . $numero . ' est traitée.'];
        } else {
            $_SESSION['message_reclamation'] = ['warning', 'Votre réponse est enregistrée, mais l’email n’a pas pu être envoyé à l’étudiant.'];
        }
        Personnel::rediriger('admin/reclamations.php?numero=' . rawurlencode($numero));   // évite un second envoi
    }
}

$liste     = $agent->reclamationsDuService();
$selection = trim((string) ($_POST['numero'] ?? $_GET['numero'] ?? ''));
if ($selection === '' && $liste) {
    $selection = $liste[0]['numero'];
}
$detail = $selection !== '' ? $agent->detailReclamation($selection) : null;

$classeStatut = fn(string $s): string => 'statut-' . str_replace('_', '-', strtolower($s));
$jour         = fn(?string $d): string => $d ? date('d/m/Y', strtotime($d)) : '';
$libelleRec   = ['OUVERTE' => 'Ouverte', 'TRAITEE' => 'Traitée'];

$titre  = 'Réclamations';
$espace = 'admin';
require __DIR__ . '/../templates/header.php';
?>

<h1 class="titre-page mb-1">Réclamations</h1>
<p class="text-secondary">Réclamations ouvertes et traitées de votre service (<?= e($moi['service']) ?>).</p>

<?php if ($retour): ?>
    <div class="alert alert-<?= e($retour[0]) ?>" role="status"><?= e($retour[1]) ?></div>
<?php endif; ?>
<?php if ($echec): ?>
    <div class="alert alert-danger" role="alert"><?= e($echec) ?></div>
<?php endif; ?>

<section class="panneau">
    <div class="table-responsive tableau">
        <table class="table align-middle mb-0">
            <thead>
                <tr><th>N° de suivi</th><th>Étudiant</th><th>Document</th><th>Objet</th><th>Date</th><th>Statut</th></tr>
            </thead>
            <tbody>
                <?php if (!$liste): ?>
                    <tr><td colspan="6" class="text-center text-secondary py-5"><i class="fa-solid fa-inbox tableau-vide" aria-hidden="true"></i>Aucune réclamation pour votre service.</td></tr>
                <?php endif; ?>
                <?php foreach ($liste as $r): ?>
                    <?php $ouverte = $detail && $r['numero'] === $selection; ?>
                    <tr class="ligne-reclamation<?= $ouverte ? ' table-active' : '' ?>">
                        <td class="text-nowrap fw-semibold"><a href="<?= url('admin/reclamations.php?numero=' . rawurlencode($r['numero'])) ?>" aria-expanded="<?= $ouverte ? 'true' : 'false' ?>"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i><?= e($r['numero_suivi']) ?></a></td>
                        <td><?= e($r['etudiant']) ?></td>
                        <td><?= e($r['type_document']) ?></td>
                        <td><?= e($r['objet']) ?><?= ($r['relancee'] && $r['statut'] === 'OUVERTE') ? ' <span class="badge marque-relance"><i class="fa-solid fa-bell" aria-hidden="true"></i>relancée</span>' : '' ?></td>
                        <td><?= e($jour($r['date_depot'])) ?></td>
                        <td><span class="badge statut <?= $classeStatut($r['statut']) ?>"><?= e($libelleRec[$r['statut']] ?? $r['statut']) ?></span></td>
                    </tr>
                    <?php if ($ouverte): ?>
                    <!-- Détail de la réclamation, sous sa ligne -->
                    <tr class="ligne-detail">
                        <td colspan="6"><div class="detail-pli"><div class="detail-reclamation">
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <h3><i class="fa-solid fa-comment-dots me-2 icone-titre" aria-hidden="true"></i>Réclamation</h3>
                                    <div class="row g-3 mb-3">
                                        <div class="col-6"><div class="text-secondary small">Étudiant</div><strong><?= e($detail['etudiant']) ?></strong></div>
                                        <div class="col-6"><div class="text-secondary small">Reçue le</div><strong><?= e($jour($detail['date_depot'])) ?></strong></div>
                                    </div>
                                    <div class="detail-texte">
                                        <div class="text-secondary small">Objet : <?= e($detail['objet']) ?></div>
                                        <?= nl2br(e($detail['message'])) ?>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <h3><i class="fa-solid fa-file-lines me-2 icone-titre" aria-hidden="true"></i>Demande liée</h3>
                                    <div class="row g-3 mb-3">
                                        <div class="col-6"><div class="text-secondary small">Document</div><strong><?= e($detail['type_document']) ?></strong></div>
                                        <div class="col-6"><div class="text-secondary small">Statut</div>
                                            <span class="badge statut <?= $classeStatut($detail['statut_demande']) ?>"><?= e(Demande::LIBELLES_STATUTS[$detail['statut_demande']] ?? $detail['statut_demande']) ?></span>
                                        </div>
                                    </div>
                                    <?php if ($detail['statut_demande'] === 'REFUSEE'): ?>
                                        <div class="detail-texte">
                                            <div class="text-secondary small">Motif du refus</div>
                                            <strong><?= e($detail['motif_refus']) ?></strong>
                                            <?php if (!empty($detail['message_refus'])): ?>
                                                <div class="mt-1"><?= e($detail['message_refus']) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <hr class="my-4">

                            <?php if ($detail['statut'] === 'OUVERTE'): ?>
                                <form action="<?= url('admin/reclamations.php') ?>" method="post" novalidate>
                                    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_reclamations']) ?>">
                                    <input type="hidden" name="numero" value="<?= e($detail['numero']) ?>">
                                    <label for="reponse-<?= e($detail['numero']) ?>" class="form-label">Votre réponse</label>
                                    <textarea class="form-control<?= $erreurReponse ? ' is-invalid' : '' ?>" id="reponse-<?= e($detail['numero']) ?>" name="reponse"
                                              rows="5" maxlength="2000" placeholder="Répondez à l’étudiant" required><?= e($reponse) ?></textarea>
                                    <?php if ($erreurReponse): ?>
                                        <div class="invalid-feedback d-block"><?= e($erreurReponse) ?></div>
                                    <?php endif; ?>
                                    <p class="small text-secondary mt-2">La réponse est envoyée par email à l’étudiant et la réclamation passe en « Traitée ».</p>
                                    <div class="d-flex gap-2">
                                        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane me-2" aria-hidden="true"></i>Envoyer la réponse</button>
                                        <a href="<?= url('admin/reclamations.php') ?>" class="btn btn-contour" data-fermer>Annuler</a>
                                    </div>
                                </form>
                            <?php else: ?>
                                <div class="detail-texte">
                                    <div class="text-secondary small">Réponse envoyée le <?= e($jour($detail['date_reponse'])) ?></div>
                                    <?= nl2br(e((string) $detail['reponse'])) ?>
                                </div>
                            <?php endif; ?>
                        </div></div></td>
                    </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<script defer src="<?= url('assets/js/reclamations.js') ?>"></script>

<?php require __DIR__ . '/../templates/footer.php'; ?>