<?php
/**
 * Formulaire « Faire une demande » (étape 2 de la spécification ; maquette 1).
 * Les champs propres à chaque document sont affichés en JavaScript (assets/js/app.js).
 *
 * Variables : $documents, $anneeEnCours, $anneesReleve, $anneesReussite, $valeurs, $erreurs, $echec, $succes, $csrf
 */

$typeChoisi = $valeurs['type_document'] ?? '';

/** Classe Bootstrap d'un champ en erreur */
$invalide = fn(string $nom): string =>
    isset($erreurs[$nom]) || (isset($erreurs['identite']) && in_array($nom, ['email', 'numero_apogee', 'cin'], true))
        ? ' is-invalid' : '';

/** Message d'erreur sous un champ */
$erreur = function (string $nom) use ($erreurs): string {
    return isset($erreurs[$nom]) ? '<div class="invalid-feedback d-block">' . e($erreurs[$nom]) . '</div>' : '';
};

/** Valeur saisie, échappée pour l'attribut value */
$valeur = fn(string $nom): string => e(is_string($valeurs[$nom] ?? null) ? $valeurs[$nom] : '');

/** Attributs d'un bloc de champs propres : visible et actif seulement pour le document choisi */
$bloc = fn(string $code): string => 'data-document="' . $code . '"' . ($typeChoisi === $code ? '' : ' hidden disabled');
?>
<div class="row justify-content-center g-4 g-xl-5 py-lg-3">
    <div class="col-lg-9 col-xl-7">
        <div class="carte">
            <h1 class="carte-titre">Faire une demande</h1>
            <p class="carte-texte">
                Remplissez le formulaire : vous recevrez ensuite un lien de confirmation par email,
                valable 24 heures. La demande n’est envoyée au service qu’après votre confirmation.
            </p>

            <?php if ($succes): ?>
                <div class="alert alert-success" role="status"><?= e($succes) ?></div>
            <?php endif; ?>
            <?php if ($echec): ?>
                <div class="alert alert-danger" role="alert"><?= e($echec) ?></div>
            <?php endif; ?>

            <form action="<?= url('demande/creer') ?>" method="post" novalidate id="formulaire-demande">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

                <!-- Identité -->
                <h2 class="formulaire-section">Votre identité</h2>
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

                <!-- Document -->
                <h2 class="formulaire-section">Document demandé</h2>
                <div class="mb-3">
                    <label for="type_document" class="form-label">Document</label>
                    <select class="form-select<?= $invalide('type_document') ?>" id="type_document" name="type_document" required>
                        <option value="">Choisissez un document</option>
                        <?php foreach ($documents as $code => $libelle): ?>
                            <option value="<?= e($code) ?>"<?= $typeChoisi === $code ? ' selected' : '' ?>><?= e($libelle) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= $erreur('type_document') ?>
                </div>

                <!-- Attestation de scolarité -->
                <fieldset class="row g-3" <?= $bloc('ATTESTATION_SCOLARITE') ?>>
                    <div class="col-sm-6">
                        <label for="annee_scolarite" class="form-label">Année universitaire</label>
                        <input type="text" class="form-control" id="annee_scolarite" value="<?= e($anneeEnCours) ?>" readonly>
                        <div class="form-text">L’attestation est délivrée pour l’année en cours.</div>
                    </div>
                    <div class="col-sm-6">
                        <label for="motif" class="form-label">Motif <span class="facultatif">(facultatif)</span></label>
                        <select class="form-select<?= $invalide('motif') ?>" id="motif" name="motif">
                            <option value="">Aucun</option>
                            <?php foreach (FormulaireDemande::MOTIFS_SCOLARITE as $code => $libelle): ?>
                                <option value="<?= e($code) ?>"<?= ($valeurs['motif'] ?? '') === $code ? ' selected' : '' ?>><?= e($libelle) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= $erreur('motif') ?>
                    </div>
                </fieldset>

                <!-- Attestation de réussite -->
                <fieldset class="row g-3" <?= $bloc('ATTESTATION_REUSSITE') ?>>
                    <div class="col-sm-6">
                        <label for="annee_reussite" class="form-label">Année universitaire réussie</label>
                        <select class="form-select<?= $invalide('annee_reussite') ?>" id="annee_reussite" name="annee_reussite" required>
                            <option value="">Choisissez l’année</option>
                            <?php foreach ($anneesReussite as $annee): ?>
                                <option value="<?= e($annee) ?>"<?= ($valeurs['annee_reussite'] ?? '') === $annee ? ' selected' : '' ?>><?= e($annee) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= $erreur('annee_reussite') ?>
                    </div>
                </fieldset>

                <!-- Relevé de notes -->
                <fieldset class="row g-3" <?= $bloc('RELEVE_NOTES') ?>>
                    <div class="col-sm-6">
                        <label for="annee_releve" class="form-label">Année universitaire</label>
                        <select class="form-select<?= $invalide('annee_releve') ?>" id="annee_releve" name="annee_releve" required>
                            <option value="">Choisissez l’année</option>
                            <?php foreach ($anneesReleve as $annee): ?>
                                <option value="<?= e($annee) ?>"<?= ($valeurs['annee_releve'] ?? '') === $annee ? ' selected' : '' ?>><?= e($annee) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= $erreur('annee_releve') ?>
                    </div>
                    <div class="col-sm-6">
                        <span class="form-label d-block" id="semestres-libelle">Semestres</span>
                        <div class="d-flex gap-4 pt-2" role="group" aria-labelledby="semestres-libelle">
                            <?php foreach (FormulaireDemande::SEMESTRES as $code => $libelle): ?>
                                <div class="form-check">
                                    <input class="form-check-input<?= $invalide('semestres') ?>" type="checkbox" name="semestres[]"
                                           id="semestre-<?= e($code) ?>" value="<?= e($code) ?>"
                                           <?= in_array($code, (array) ($valeurs['semestres'] ?? []), true) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="semestre-<?= e($code) ?>"><?= e($libelle) ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?= $erreur('semestres') ?>
                    </div>
                </fieldset>

                <!-- Convention de stage -->
                <fieldset class="row g-3" <?= $bloc('CONVENTION_STAGE') ?>>
                    <div class="col-sm-6">
                        <label for="type_stage" class="form-label">Type de stage</label>
                        <select class="form-select<?= $invalide('type_stage') ?>" id="type_stage" name="type_stage" required>
                            <option value="">Choisissez le type</option>
                            <?php foreach (FormulaireDemande::TYPES_STAGE as $code => $libelle): ?>
                                <option value="<?= e($code) ?>"<?= ($valeurs['type_stage'] ?? '') === $code ? ' selected' : '' ?>><?= e($libelle) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= $erreur('type_stage') ?>
                    </div>
                    <div class="col-sm-6">
                        <label for="encadrant_pedagogique" class="form-label">Encadrant pédagogique (ENSA)</label>
                        <input type="text" class="form-control<?= $invalide('encadrant_pedagogique') ?>" id="encadrant_pedagogique"
                               name="encadrant_pedagogique" value="<?= $valeur('encadrant_pedagogique') ?>" maxlength="150" required>
                        <?= $erreur('encadrant_pedagogique') ?>
                    </div>
                    <div class="col-12">
                        <label for="theme" class="form-label">Thème du stage</label>
                        <input type="text" class="form-control<?= $invalide('theme') ?>" id="theme" name="theme"
                               value="<?= $valeur('theme') ?>" maxlength="255" required>
                        <?= $erreur('theme') ?>
                    </div>
                    <div class="col-sm-6">
                        <label for="date_debut" class="form-label">Date de début</label>
                        <input type="date" class="form-control<?= $invalide('date_debut') ?>" id="date_debut" name="date_debut"
                               value="<?= $valeur('date_debut') ?>" min="<?= date('Y-m-d') ?>" required>
                        <?= $erreur('date_debut') ?>
                    </div>
                    <div class="col-sm-6">
                        <label for="date_fin" class="form-label">Date de fin</label>
                        <input type="date" class="form-control<?= $invalide('date_fin') ?>" id="date_fin" name="date_fin"
                               value="<?= $valeur('date_fin') ?>" min="<?= date('Y-m-d') ?>" required>
                        <?= $erreur('date_fin') ?>
                    </div>

                    <h3 class="formulaire-sous-section col-12">Entreprise d’accueil</h3>
                    <div class="col-sm-6">
                        <label for="entreprise" class="form-label">Nom de l’entreprise</label>
                        <input type="text" class="form-control<?= $invalide('entreprise') ?>" id="entreprise" name="entreprise"
                               value="<?= $valeur('entreprise') ?>" maxlength="150" autocomplete="organization" required>
                        <?= $erreur('entreprise') ?>
                    </div>
                    <div class="col-sm-6">
                        <label for="encadrant_entreprise" class="form-label">Encadrant dans l’entreprise</label>
                        <input type="text" class="form-control<?= $invalide('encadrant_entreprise') ?>" id="encadrant_entreprise"
                               name="encadrant_entreprise" value="<?= $valeur('encadrant_entreprise') ?>" maxlength="150" required>
                        <?= $erreur('encadrant_entreprise') ?>
                    </div>
                    <div class="col-sm-8">
                        <label for="adresse_entreprise" class="form-label">Adresse</label>
                        <input type="text" class="form-control<?= $invalide('adresse_entreprise') ?>" id="adresse_entreprise"
                               name="adresse_entreprise" value="<?= $valeur('adresse_entreprise') ?>" maxlength="255" required>
                        <?= $erreur('adresse_entreprise') ?>
                    </div>
                    <div class="col-sm-4">
                        <label for="ville_entreprise" class="form-label">Ville</label>
                        <input type="text" class="form-control<?= $invalide('ville_entreprise') ?>" id="ville_entreprise"
                               name="ville_entreprise" value="<?= $valeur('ville_entreprise') ?>" maxlength="100" required>
                        <?= $erreur('ville_entreprise') ?>
                    </div>
                    <div class="col-sm-6">
                        <label for="telephone_entreprise" class="form-label">Téléphone</label>
                        <input type="tel" class="form-control<?= $invalide('telephone_entreprise') ?>" id="telephone_entreprise"
                               name="telephone_entreprise" value="<?= $valeur('telephone_entreprise') ?>" maxlength="20"
                               placeholder="Ex. 0539 00 00 00" required>
                        <?= $erreur('telephone_entreprise') ?>
                    </div>
                    <div class="col-sm-6">
                        <label for="email_entreprise" class="form-label">Email de l’entreprise</label>
                        <input type="email" class="form-control<?= $invalide('email_entreprise') ?>" id="email_entreprise"
                               name="email_entreprise" value="<?= $valeur('email_entreprise') ?>" maxlength="150" required>
                        <?= $erreur('email_entreprise') ?>
                    </div>
                </fieldset>

                <button type="submit" class="btn btn-primary btn-lg mt-4">Envoyer la demande</button>
            </form>
        </div>
    </div>
    <aside class="col-lg-9 col-xl-5">
        <div class="etapes-cote">
            <h2>Étapes d’une demande</h2>
            <?php require __DIR__ . '/../partiels/etapes.php'; ?>
        </div>
    </aside>
</div>

<script defer src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"
        integrity="sha384-g4NTh/Iv5PPU4xPyhEWqPcwtNXOvdaDI8LLnyYfyNZOjKJeYQyjzQ9X5275eBjpt" crossorigin="anonymous"></script>
<script defer src="<?= url('assets/js/etapes.js') ?>"></script>
