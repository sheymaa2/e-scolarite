<?php
/**
 * Réclamations du service ; le détail s’ouvre sous la ligne choisie (étape 12 ; maquette 6).
 *
 * Variables : $service, $liste, $detail, $retour, $echec, $erreurReponse, $reponse, $csrf
 */

$classeStatut = fn(string $s): string => 'statut-' . str_replace('_', '-', strtolower($s));
$jour         = fn(?string $d): string => $d ? date('d/m/Y', strtotime($d)) : '';
$libelleRec   = ['OUVERTE' => 'Ouverte', 'TRAITEE' => 'Traitée'];
?>
<h1 class="titre-page mb-1">Réclamations</h1>
<p class="text-secondary">Réclamations ouvertes et traitées de votre service (<?= e($service) ?>).</p>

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
                    <?php $ouverte = $detail && $r['numero'] === $detail['numero']; ?>
                    <tr class="ligne-reclamation<?= $ouverte ? ' table-active' : '' ?>">
                        <td class="text-nowrap fw-semibold"><a href="<?= url('reclamation/liste?numero=' . rawurlencode($r['numero'])) ?>" aria-expanded="<?= $ouverte ? 'true' : 'false' ?>"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i><?= e($r['numero_suivi']) ?></a></td>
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
                                <form action="<?= url('reclamation/repondre') ?>" method="post" novalidate>
                                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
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
                                        <a href="<?= url('reclamation/liste') ?>" class="btn btn-contour" data-fermer>Annuler</a>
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
