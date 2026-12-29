<?php
/**
 * Détail d'une demande, téléchargement du PDF, validation et refus
 * (ESCO-15 — étapes 10 et 11 de la spécification ; maquettes 4b et 4c ; tests T7 et T8).
 *
 * Un agent ne voit et ne traite que les documents de son service (RG-16). L'administrateur
 * consulte en lecture seule : il ne valide ni ne refuse (supervision).
 * Valider ouvre une fenêtre de confirmation ; Refuser ouvre une fenêtre avec le motif et le
 * message, tous deux obligatoires (RG-11). Une décision est définitive.
 * Si l'email de la décision n'est pas parti, l'agent peut le renvoyer.
 *
 * Ouverte depuis l'historique, la page propose « Retour à l'historique » avec les mêmes filtres
 * (ESCO-41) ; sinon « Retour aux demandes ».
 */
require_once __DIR__ . '/../config/init.php';

$moi      = Personnel::exigerConnexion();
$personne = Personnel::trouverParLogin($moi['login']);
$agent    = $personne instanceof Agent ? $personne : null;

$lire    = fn(string $nom): string => is_string($_GET[$nom] ?? null) ? trim($_GET[$nom]) : '';
$numero  = $lire('numero');
$demande = $numero !== '' ? Demande::trouver($numero) : null;

// Lien de retour. Depuis l'historique (ESCO-41), on y revient avec les mêmes filtres : seuls les
// filtres connus sont repris, et le lien mène toujours à l'historique, jamais à une autre adresse.
$retour = [url('admin/demandes.php'), 'Retour aux demandes'];
if (is_string($_GET['historique'] ?? null)) {
    parse_str($_GET['historique'], $recherche);
    $recherche = array_filter(
        array_intersect_key($recherche, array_flip(['etudiant', 'type', 'statut', 'du', 'au', 'page'])),
        fn($valeur) => is_string($valeur) && $valeur !== '' && mb_strlen($valeur) <= 100
    );
    $retour = [
        url('admin/historique.php') . ($recherche ? '?' . http_build_query($recherche) : ''),
        'Retour à l\'historique',
    ];
} elseif (($_GET['depuis'] ?? null) === 'dashboard') {   // depuis le tableau de bord (ESCO-40)
    $retour = [url('admin/dashboard.php'), 'Retour au dashboard'];
}

$titre  = 'Demande';
$espace = 'admin';

// Demande inconnue ou d'un autre service : même réponse, sans révéler quoi que ce soit (RG-16)
if ($demande === null || ($agent !== null && !$agent->peutTraiter($demande))) {
    http_response_code(404);
    require __DIR__ . '/../templates/header.php';
    echo '<div class="carte"><h1 class="h4">Demande introuvable</h1>'
       . '<p class="text-secondary">Cette demande n’existe pas ou n’appartient pas à votre service.</p>'
       . '<a class="btn btn-contour" href="' . e($retour[0]) . '"><i class="fa-solid fa-arrow-left me-2" aria-hidden="true"></i>' . e($retour[1]) . '</a></div>';
    require __DIR__ . '/../templates/footer.php';
    exit;
}

if (empty($_SESSION['csrf_decision'])) {
    $_SESSION['csrf_decision'] = bin2hex(random_bytes(32));
}
$adresse = 'admin/demande.php?numero=' . urlencode($demande->numeroSuivi);

// ---------- Décision (formulaire envoyé par POST) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message    = ['danger', 'Action impossible.'];
    $versListe  = false;   // après une décision, l'agent revient à la liste avec un message
    if ($agent === null) {
        $message = ['danger', 'Seul un agent du service peut traiter une demande.'];
    } elseif (!hash_equals($_SESSION['csrf_decision'], (string) ($_POST['csrf'] ?? ''))) {
        $message = ['danger', 'La page a expiré. Réessayez.'];
    } else {
        try {
            $action = $_POST['action'] ?? '';
            if ($action === 'valider') {
                $resultat  = $agent->valider($demande);
                $versListe = !$demande->emailARenvoyer();   // email non envoyé : on reste ici, avec le bouton « Renvoyer l'email »
                $message   = !$resultat['decision']
                    ? ['info', 'Cette demande a déjà été traitée.']
                    : ($resultat['email']
                        ? ['success', 'Demande validée, email envoyé à l\'étudiant.']
                        : ['warning', 'Demande validée et enregistrée, mais l\'email n\'a pas pu être envoyé à l\'étudiant.']);
            } elseif ($action === 'refuser') {
                $resultat  = $agent->refuser($demande, (int) ($_POST['motif'] ?? 0), (string) ($_POST['message'] ?? ''));
                $versListe = !$demande->emailARenvoyer();
                $message   = !$resultat['decision']
                    ? ['info', 'Cette demande a déjà été traitée.']
                    : ($resultat['email']
                        ? ['success', 'Demande refusée, email envoyé à l\'étudiant.']
                        : ['warning', 'Demande refusée et enregistrée, mais l\'email n\'a pas pu être envoyé à l\'étudiant.']);
            } elseif ($action === 'renvoyer') {
                $message = match ($agent->renvoyerEmail($demande)) {
                    true  => ['success', 'Email envoyé à l\'étudiant.'],
                    false => ['warning', 'L\'email n\'a pas pu être envoyé. Réessayez dans quelques minutes.'],
                    null  => ['info', 'L\'email de cette demande a déjà été envoyé.'],
                };
            }
        } catch (InvalidArgumentException $erreur) {
            $message = ['danger', 'Choisissez un motif et écrivez un message pour l\'étudiant.'];   // RG-11
        }
    }
    $_SESSION['message_decision'] = $message;
    // Post/Redirect/Get : un rafraîchissement ne rejoue pas la décision
    Personnel::rediriger($versListe
        ? 'admin/demandes.php?type=' . urlencode($demande->codeTypeDocument)
        : $adresse);
}

$message = $_SESSION['message_decision'] ?? null;
unset($_SESSION['message_decision']);

// ---------- Données à afficher ----------
$etudiant   = Etudiant::trouver($demande->numeroApogee);
$enAttente  = $demande->statut === 'EN_ATTENTE';
$enRetard   = $enAttente && Demande::estEnRetard($demande->dateDepot);
$peutDecider = $agent !== null && $enAttente;
$motifs     = $peutDecider ? MotifRefus::actifs() : [];
$classeStatut = 'statut-' . strtolower(str_replace('_', '-', $demande->statut));

$service = TypeDocument::trouver($demande->codeTypeDocument);
$details = ['Document' => $demande->getLibelleDocument()];
if ($demande instanceof DemandeReleveNotes) {
    $details['Année universitaire'] = $demande->anneeUniversitaire;
    $details['Semestre(s)']         = implode(', ', $demande->semestres);
} elseif ($demande instanceof DemandeAttestationScolarite) {
    $details['Année universitaire'] = $demande->anneeUniversitaire;
    $details['Motif de la demande'] = $demande->motif ?: '—';
} elseif ($demande instanceof DemandeAttestationReussite) {
    $details['Année universitaire'] = $demande->anneeUniversitaire;
} elseif ($demande instanceof DemandeConvention) {
    $details += [
        'Entreprise'             => $demande->entreprise . ' · ' . $demande->villeEntreprise,
        'Adresse'                => $demande->adresseEntreprise,
        'Téléphone / email'      => $demande->telephoneEntreprise . ' · ' . $demande->emailEntreprise,
        'Encadrant entreprise'   => $demande->encadrantEntreprise,
        'Encadrant pédagogique'  => $demande->encadrantPedagogique,
        'Type de stage'          => $demande->typeStage,
        'Thème'                  => $demande->theme,
        'Période'                => date('d/m/Y', strtotime($demande->dateDebut)) . ' au ' . date('d/m/Y', strtotime($demande->dateFin)),
    ];
}

// Le PDF est produit s'il n'existe pas encore : le nom du fichier est toujours affiché (maquette 4b)
$fichierPdf = $demande->fichierPdf();
$fichierPdf = $fichierPdf !== null ? basename($fichierPdf) : null;
$lienPdf = url('admin/telecharger.php') . '?numero=' . urlencode($demande->numeroSuivi);
$motifRefus = $demande->idMotifRefus !== null ? MotifRefus::trouver($demande->idMotifRefus) : null;

require __DIR__ . '/../templates/header.php';

/** Ligne « libellé : valeur » des cartes d'informations */
$ligne = fn(string $libelle, string $valeur) =>
    '<div class="row py-1"><dt class="col-5 col-md-4 fw-normal text-secondary">' . e($libelle) . '</dt>'
    . '<dd class="col-7 col-md-8 fw-semibold mb-0">' . e($valeur) . '</dd></div>';
?>

<a class="d-inline-block mb-3" href="<?= e($retour[0]) ?>"><i class="fa-solid fa-arrow-left me-2" aria-hidden="true"></i><?= e($retour[1]) ?></a>

<div class="mb-4">
    <h1 class="h2 mb-1 d-flex flex-wrap align-items-center gap-2">
        Demande <?= e($demande->numeroSuivi) ?>
        <span class="badge statut <?= e($classeStatut) ?> fs-6"><?= e(Demande::LIBELLES_STATUTS[$demande->statut]) ?></span>
        <?php if ($enRetard): ?>
            <?php $jours = Demande::joursOuvrables($demande->dateDepot); ?>
            <span class="en-retard fs-6">En retard · <?= $jours ?> jour<?= $jours > 1 ? 's' : '' ?> ouvrable<?= $jours > 1 ? 's' : '' ?></span>
        <?php endif; ?>
        <?php if ($demande->relancee && $enAttente): ?><span class="badge text-bg-warning fs-6">Relancée</span><?php endif; ?>
    </h1>
    <p class="text-secondary mb-0">
        <?= e($demande->getLibelleDocument()) ?> · déposée le <?= e(date('d/m/Y à H:i', strtotime($demande->dateDepot))) ?>
        <?php if ($service): ?>· <?= e($service->codeService === 'SAE' ? 'Service des affaires estudiantines' : 'Service des stages') ?><?php endif; ?>
    </p>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= e($message[0]) ?>" role="alert"><?= e($message[1]) ?></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="carte mb-4">
            <h2 class="h5 mb-1">Informations de l'étudiant</h2>
            <p class="small text-secondary mb-3">Issues de la base de l'école</p>
            <?php if ($etudiant): ?>
                <dl class="mb-0">
                    <?= $ligne('Prénom et nom', $etudiant->prenom . ' ' . $etudiant->nom) ?>
                    <?= $ligne('N° Apogée', (string) $etudiant->numeroApogee) ?>
                    <?= $ligne('CIN', $etudiant->cin) ?>
                    <?= $ligne('Email institutionnel', $etudiant->emailInstitutionnel) ?>
                    <?= $ligne('Filière', $etudiant->filiere) ?>
                    <?= $ligne('Niveau', $etudiant->cycle . ' · ' . $etudiant->anneeEtudes) ?>
                </dl>
            <?php endif; ?>
        </div>

        <div class="carte">
            <h2 class="h5 mb-1">Informations de la demande</h2>
            <p class="small text-secondary mb-3">Saisies par l'étudiant dans le formulaire</p>
            <dl class="mb-0">
                <?php foreach ($details as $libelle => $valeur): ?><?= $ligne($libelle, $valeur) ?><?php endforeach; ?>
                <div class="row py-1">
                    <dt class="col-5 col-md-4 fw-normal text-secondary">Statut</dt>
                    <dd class="col-7 col-md-8 mb-0">
                        <span class="badge statut <?= e($classeStatut) ?>"><?= e(Demande::LIBELLES_STATUTS[$demande->statut]) ?></span>
                    </dd>
                </div>
                <?php if ($demande->dateDecision): ?>
                    <?= $ligne('Traitée le', date('d/m/Y à H:i', strtotime($demande->dateDecision))) ?>
                <?php endif; ?>
                <?php if ($motifRefus): ?><?= $ligne('Motif du refus', $motifRefus->libelle) ?><?php endif; ?>
                <?php if ($demande->messageRefus): ?><?= $ligne('Message à l\'étudiant', $demande->messageRefus) ?><?php endif; ?>
            </dl>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="carte mb-4">
            <h2 class="h5 mb-1">Document généré</h2>
            <p class="small text-secondary">Le PDF a été généré automatiquement à partir du modèle. Relisez-le avant de décider.</p>
            <div class="border rounded-3 px-3 py-2 mb-3 bg-body d-flex align-items-center gap-2">
                <i class="fa-solid fa-file-pdf text-danger" aria-hidden="true"></i>
                <?= $fichierPdf !== null ? e($fichierPdf) : 'Le PDF n’a pas pu être généré.' ?>
            </div>
            <a class="btn btn-contour" href="<?= e($lienPdf) ?>" target="_blank" rel="noopener">
                <i class="fa-solid fa-download" aria-hidden="true"></i>
                Télécharger le PDF
            </a>
        </div>

        <div class="carte">
            <h2 class="h5 mb-2">Décision</h2>
            <?php if ($peutDecider): ?>
                <p class="small text-secondary">Une décision est définitive. L'étudiant est informé par email.</p>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalValider">Valider la demande</button>
                    <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#modalRefuser">Refuser</button>
                </div>
            <?php elseif ($enAttente): ?>
                <p class="small text-secondary mb-0">L'administrateur supervise les demandes : il ne les valide ni ne les refuse.</p>
            <?php else: ?>
                <p class="small text-secondary mb-0">Cette demande a déjà été traitée : la décision est définitive.</p>
                <?php if ($demande->emailARenvoyer()): ?>
                    <p class="mt-3 mb-0"><i class="fa-solid fa-envelope text-danger me-2" aria-hidden="true"></i>L'étudiant n'a pas reçu l'email de cette décision.</p>
                    <?php if ($agent !== null): ?>
                        <form class="mt-3" method="post" action="<?= e(url($adresse)) ?>">
                            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_decision']) ?>">
                            <input type="hidden" name="action" value="renvoyer">
                            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane me-2" aria-hidden="true"></i>Renvoyer l'email</button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($peutDecider): ?>
    <!-- Fenêtre « Valider la demande » (maquette 4c) -->
    <div class="modal fade" id="modalValider" tabindex="-1" aria-labelledby="titreValider" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="post" action="<?= e(url($adresse)) ?>">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_decision']) ?>">
                <input type="hidden" name="action" value="valider">
                <div class="modal-header border-0 pb-0">
                    <h2 class="modal-title h4" id="titreValider">Valider la demande</h2>
                </div>
                <div class="modal-body">
                    <dl class="mb-3">
                        <?= $ligne('Demande', $demande->numeroSuivi) ?>
                        <?= $ligne('Étudiant', $etudiant ? $etudiant->prenom . ' ' . $etudiant->nom . ' · ' . $etudiant->numeroApogee : '—') ?>
                        <?= $ligne('Document', $demande->getLibelleDocument()) ?>
                    </dl>
                    <p class="text-secondary mb-0">Le document sera envoyé en pièce jointe à l'adresse institutionnelle de l'étudiant. Cette action est définitive.</p>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-contour" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Confirmer la validation</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Fenêtre « Refuser la demande » (maquette 4d) : l'erreur s'affiche sous le champ après le clic -->
    <div class="modal fade" id="modalRefuser" tabindex="-1" aria-labelledby="titreRefuser" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="post" action="<?= e(url($adresse)) ?>" id="formRefus" novalidate>
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_decision']) ?>">
                <input type="hidden" name="action" value="refuser">
                <div class="modal-header border-0 pb-0">
                    <h2 class="modal-title h4" id="titreRefuser">Refuser la demande</h2>
                </div>
                <div class="modal-body">
                    <dl class="mb-3">
                        <?= $ligne('Demande', $demande->numeroSuivi) ?>
                        <?= $ligne('Étudiant', $etudiant ? $etudiant->prenom . ' ' . $etudiant->nom . ' · ' . $etudiant->numeroApogee : '—') ?>
                        <?= $ligne('Document', $demande->getLibelleDocument()) ?>
                    </dl>
                    <p class="text-secondary">L'étudiant recevra le motif et le message par email. Cette action est définitive.</p>
                    <div class="mb-3">
                        <label for="motif" class="form-label">Motif du refus *</label>
                        <select class="form-select" id="motif" name="motif">
                            <?php foreach ($motifs as $id => $libelle): ?>
                                <option value="<?= (int) $id ?>"><?= e($libelle) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="messageRefus" class="form-label">Message pour l'étudiant *</label>
                        <textarea class="form-control" id="messageRefus" name="message" rows="4" maxlength="2000"
                                  placeholder="Expliquez le refus et, si possible, ce que l'étudiant doit faire."></textarea>
                        <div class="invalid-feedback">Ce champ est obligatoire.</div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-contour" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-danger">Confirmer le refus</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Refus : si le message manque, l'erreur s'affiche sous le champ et rien n'est envoyé (le serveur revérifie)
        (function () {
            var formulaire = document.getElementById('formRefus');
            var message = document.getElementById('messageRefus');
            formulaire.addEventListener('submit', function (evenement) {
                if (message.value.trim() === '') {
                    evenement.preventDefault();
                    message.classList.add('is-invalid');
                    message.focus();
                }
            });
            message.addEventListener('input', function () {
                message.classList.toggle('is-invalid', message.value.trim() === '');
            });
        })();
    </script>
<?php endif; ?>

<?php require __DIR__ . '/../templates/footer.php'; ?>
