<?php
/**
 * Faire une demande (ESCO-7 — étape 2 et tableau 7 de la spécification ; maquette 1).
 *
 * L'étudiant donne son email institutionnel, son N° Apogée et sa CIN, choisit le
 * document, puis remplit les champs propres à ce document (affichés en JavaScript,
 * assets/js/app.js). Aucune connexion : l'identité est vérifiée à chaque demande.
 *
 * Déroulement du POST :
 *   1. contrôle des champs (obligatoires, formats) : erreur affichée sous le champ ;
 *   2. vérification de l'identité et des règles RG-07 / RG-08 (ESCO-8) ;
 *   3. envoi du lien de confirmation par email (ESCO-9, Lien::envoyer).
 * La demande n'existe dans la base qu'après le clic sur le lien (RG-04) : jusque-là,
 * les données du formulaire sont gardées dans $donnees, puis dans lien.donnees_demande.
 */
require_once __DIR__ . '/../config/init.php';

// Les 4 documents (RG-16), dans l'ordre du menu
const CODES_DOCUMENTS = ['ATTESTATION_SCOLARITE', 'ATTESTATION_REUSSITE', 'RELEVE_NOTES', 'CONVENTION_STAGE'];

const MOTIFS_SCOLARITE = [
    'bourse' => 'Bourse',
    'visa'   => 'Visa',
    'CNSS'   => 'CNSS',
    'banque' => 'Banque',
    'autre'  => 'Autre',
];

const SEMESTRES = ['S1' => 'Semestre 1', 'S2' => 'Semestre 2'];

const TYPES_STAGE = [
    'OBSERVATION' => 'Stage d’observation',
    'PFA'         => 'Projet de fin d’année (PFA)',
    'PFE'         => 'Projet de fin d’études (PFE)',
];

/** Années universitaires proposées : l'année en cours puis les précédentes ('2026-2027', '2025-2026'…) */
function anneesUniversitaires(string $anneeEnCours, int $nombre): array
{
    $debut = (int) substr($anneeEnCours, 0, 4);
    $annees = [];
    for ($i = 0; $i < $nombre; $i++) {
        $annees[] = ($debut - $i) . '-' . ($debut - $i + 1);
    }
    return $annees;
}

$anneeEnCours    = Parametre::get('ANNEE_UNIVERSITAIRE', date('Y') . '-' . (date('Y') + 1));
$anneesReleve    = anneesUniversitaires($anneeEnCours, 5);                 // en cours + 4 précédentes
$anneesReussite  = array_slice(anneesUniversitaires($anneeEnCours, 6), 1); // années terminées

$documents = [];
foreach (CODES_DOCUMENTS as $code) {
    $documents[$code] = TypeDocument::trouver($code)->libelle;
}

// Jeton anti-CSRF (section 15 de la spécification)
if (empty($_SESSION['csrf_demande'])) {
    $_SESSION['csrf_demande'] = bin2hex(random_bytes(32));
}

/** Texte saisi, sans espaces autour ; un texte mal encodé (pas en UTF-8) est ignoré */
function champ(string $nom): string
{
    $texte = $_POST[$nom] ?? '';
    return is_string($texte) && mb_check_encoding($texte, 'UTF-8') ? trim($texte) : '';
}

/** Vérifie une date AAAA-MM-JJ */
function dateValide(string $date): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $date);
    return $d !== false && $d->format('Y-m-d') === $date;
}

$valeurs = [];   // valeurs saisies, réaffichées en cas d'erreur
$erreurs = [];   // erreurs par champ, affichées sous le champ
$echec   = null; // message général (page expirée, identité non reconnue…)
$succes  = $_SESSION['succes_demande'] ?? null;
unset($_SESSION['succes_demande']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $valeurs = array_map(fn($v) => is_array($v) ? $v : trim((string) $v), $_POST);

    if (!hash_equals($_SESSION['csrf_demande'], (string) ($_POST['csrf'] ?? ''))) {
        $echec = 'La page a expiré. Réessayez.';
    } else {
        // ---------- 1. Identité ----------
        $email  = mb_strtolower(champ('email'));
        $apogee = champ('numero_apogee');
        $cin    = strtoupper(str_replace(' ', '', champ('cin')));
        $valeurs['email'] = $email;
        $valeurs['cin']   = $cin;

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

        // ---------- 2. Document et ses champs propres (tableau 7) ----------
        $type    = champ('type_document');
        $donnees = ['code_type_document' => $type];

        if (!isset($documents[$type])) {
            $erreurs['type_document'] = 'Choisissez le document demandé.';
        }

        switch ($type) {
            case 'ATTESTATION_SCOLARITE':
                // Toujours pour l'année en cours ; le motif est facultatif
                $motif = champ('motif');
                if ($motif !== '' && !isset(MOTIFS_SCOLARITE[$motif])) {
                    $erreurs['motif'] = 'Choisissez un motif dans la liste.';
                }
                $donnees += ['annee_universitaire' => $anneeEnCours, 'motif' => $motif !== '' ? $motif : null];
                break;

            case 'ATTESTATION_REUSSITE':
                $annee = champ('annee_reussite');
                if (!in_array($annee, $anneesReussite, true)) {
                    $erreurs['annee_reussite'] = 'Choisissez l’année universitaire.';
                }
                $donnees += ['annee_universitaire' => $annee];
                break;

            case 'RELEVE_NOTES':
                $annee     = champ('annee_releve');
                $semestres = array_values(array_intersect(array_keys(SEMESTRES), (array) ($_POST['semestres'] ?? [])));
                if (!in_array($annee, $anneesReleve, true)) {
                    $erreurs['annee_releve'] = 'Choisissez l’année universitaire.';
                }
                if (!$semestres) {
                    $erreurs['semestres'] = 'Cochez au moins un semestre.';
                }
                $donnees += ['annee_universitaire' => $annee, 'semestres' => $semestres];
                break;

            case 'CONVENTION_STAGE':
                // Champs texte obligatoires => longueur maximale (colonnes de demande_convention)
                $textes = [
                    'entreprise'            => 150,
                    'adresse_entreprise'    => 255,
                    'ville_entreprise'      => 100,
                    'encadrant_entreprise'  => 150,
                    'encadrant_pedagogique' => 150,
                    'theme'                 => 255,
                ];
                foreach ($textes as $nom => $max) {
                    $donnees[$nom] = champ($nom);
                    if ($donnees[$nom] === '') {
                        $erreurs[$nom] = 'Ce champ est obligatoire.';
                    } elseif (mb_strlen($donnees[$nom]) > $max) {
                        $erreurs[$nom] = "Ce champ ne doit pas dépasser $max caractères.";
                    }
                }

                $donnees['telephone_entreprise'] = champ('telephone_entreprise');
                if ($donnees['telephone_entreprise'] === '') {
                    $erreurs['telephone_entreprise'] = 'Ce champ est obligatoire.';
                } elseif (!preg_match('/^\+?[0-9 .\-]{8,20}$/', $donnees['telephone_entreprise'])) {
                    $erreurs['telephone_entreprise'] = 'Saisissez un numéro de téléphone valide, par exemple 0539 00 00 00.';
                }

                $donnees['email_entreprise'] = mb_strtolower(champ('email_entreprise'));
                if ($donnees['email_entreprise'] === '') {
                    $erreurs['email_entreprise'] = 'Ce champ est obligatoire.';
                } elseif (!filter_var($donnees['email_entreprise'], FILTER_VALIDATE_EMAIL) || mb_strlen($donnees['email_entreprise']) > 150) {
                    $erreurs['email_entreprise'] = 'Saisissez une adresse email valide.';
                }

                $donnees['type_stage'] = champ('type_stage');
                if (!isset(TYPES_STAGE[$donnees['type_stage']])) {
                    $erreurs['type_stage'] = 'Choisissez le type de stage.';
                }

                $donnees['date_debut'] = champ('date_debut');
                $donnees['date_fin']   = champ('date_fin');
                if (!dateValide($donnees['date_debut'])) {
                    $erreurs['date_debut'] = 'Saisissez la date de début.';
                } elseif ($donnees['date_debut'] < date('Y-m-d')) {
                    $erreurs['date_debut'] = 'La date de début ne peut pas être passée.';
                }
                if (!dateValide($donnees['date_fin'])) {
                    $erreurs['date_fin'] = 'Saisissez la date de fin.';
                } elseif (!isset($erreurs['date_debut']) && $donnees['date_fin'] <= $donnees['date_debut']) {
                    $erreurs['date_fin'] = 'La date de fin doit être après la date de début.';
                }
                break;
        }

        // ---------- 3. Vérification de l'identité et envoi du lien ----------
        $etudiant = null;
        if (!$erreurs) {
            // RG-01 / RG-02 : les trois données ensemble, message neutre si elles ne correspondent pas
            $etudiant = Etudiant::verifierIdentite($email, $apogee, $cin);
            if ($etudiant === null) {
                $echec = Etudiant::MESSAGE_IDENTITE;
                $erreurs['identite'] = true;   // les trois champs passent en rouge, sans dire lequel est faux
            }
        }

        if ($etudiant !== null) {
            // RG-07 : une seule demande en attente par document
            if ($etudiant->aUneDemandeEnAttente($type)) {
                $erreurs['type_document'] = 'Vous avez déjà une demande en attente pour ce document. '
                                          . 'Vous pourrez en faire une nouvelle quand elle aura été traitée.';
            }

            // RG-08 : relevé de notes et attestation de réussite seulement si des résultats sont publiés
            if ($type === 'ATTESTATION_REUSSITE' && !$etudiant->aDesResultats($donnees['annee_universitaire'])) {
                $erreurs['annee_reussite'] = 'Aucun résultat n’est publié pour l’année '
                                           . $donnees['annee_universitaire'] . '.';
            }
            if ($type === 'RELEVE_NOTES') {
                $manquants = $etudiant->semestresSansResultat($donnees['annee_universitaire'], $donnees['semestres']);
                if ($manquants) {
                    $erreurs['semestres'] = 'Aucun résultat n’est publié pour '
                        . (count($manquants) > 1 ? 'les semestres ' : 'le semestre ')
                        . implode(' et ', $manquants) . ' de l’année ' . $donnees['annee_universitaire'] . '.';
                }
            }
        }

        if (!$erreurs) {
            // Lien de confirmation par email (RG-04) : la demande sera créée au clic sur ce lien
            if (Lien::envoyer($etudiant, $donnees)) {
                $_SESSION['succes_demande'] = 'Un email de confirmation vient d’être envoyé à '
                    . $etudiant->emailInstitutionnel . '. Cliquez sur le lien qu’il contient dans les '
                    . Parametre::get('DELAI_CONFIRMATION_HEURES', '24') . ' heures pour envoyer votre demande au service.';
                header('Location: ' . url('etudiant/demande.php'));   // évite un second envoi en rechargeant
                exit;
            }
            $echec = 'L’email de confirmation n’a pas pu être envoyé. Réessayez dans quelques minutes.';
        }
    }
}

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

$titre = 'Faire une demande';
require __DIR__ . '/../templates/header.php';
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

            <form action="<?= url('etudiant/demande.php') ?>" method="post" novalidate id="formulaire-demande">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_demande']) ?>">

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
                            <?php foreach (MOTIFS_SCOLARITE as $code => $libelle): ?>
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
                            <?php foreach (SEMESTRES as $code => $libelle): ?>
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
                            <?php foreach (TYPES_STAGE as $code => $libelle): ?>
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
            <?php require __DIR__ . '/../templates/etapes.php'; ?>
        </div>
    </aside>
</div>

<script defer src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"
        integrity="sha384-g4NTh/Iv5PPU4xPyhEWqPcwtNXOvdaDI8LLnyYfyNZOjKJeYQyjzQ9X5275eBjpt" crossorigin="anonymous"></script>
<script defer src="<?= url('assets/js/etapes.js') ?>"></script>

<?php require __DIR__ . '/../templates/footer.php'; ?>
