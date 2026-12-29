<?php
/**
 * Détail d’une demande : informations, PDF et décision (étapes 10 et 11 ; maquettes 4b à 4d).
 *
 * Variables : $demande, $etudiant, $service, $motifRefus, $motifs, $fichierPdf, $retour, $agent, $peutDecider, $message, $csrf
 */

$enAttente    = $demande->statut === 'EN_ATTENTE';
$enRetard     = $enAttente && Demande::estEnRetard($demande->dateDepot);
$classeStatut = 'statut-' . strtolower(str_replace('_', '-', $demande->statut));
$parametre    = '?numero=' . urlencode($demande->numeroSuivi);
$lienPdf      = url('demande/telecharger' . $parametre);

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
                <?php foreach ($demande->details() as $libelle => $valeur): ?><?= $ligne($libelle, $valeur) ?><?php endforeach; ?>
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
                        <form class="mt-3" method="post" action="<?= e(url('demande/renvoyer' . $parametre)) ?>">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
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
            <form class="modal-content" method="post" action="<?= e(url('demande/valider' . $parametre)) ?>">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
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
            <form class="modal-content" method="post" action="<?= e(url('demande/refuser' . $parametre)) ?>" id="formRefus" novalidate>
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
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
