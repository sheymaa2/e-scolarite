<?php
/**
 * Initialisation commune, chargée par index.php avant chaque action :
 * configuration, session, chargement automatique des classes et petites fonctions
 * utilisables partout (e, url, deDocument, dateValide).
 */

$fichierConfig = __DIR__ . '/config.php';
if (!file_exists($fichierConfig)) {
    http_response_code(500);
    exit('Configuration manquante : copiez config/config.example.php en config/config.php.');
}
require_once $fichierConfig;

if (DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

date_default_timezone_set('Africa/Casablanca');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Bibliothèques installées par Composer (Dompdf, PHPMailer)
$autoloadComposer = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoloadComposer)) {
    require_once $autoloadComposer;
}

// Chargement automatique : new Demande() charge models/Demande.php,
// new DemandeController() charge controllers/DemandeController.php
spl_autoload_register(function (string $classe): void {
    $dossier = str_ends_with($classe, 'Controller') ? 'controllers' : 'models';
    $fichier = __DIR__ . '/../' . $dossier . '/' . $classe . '.php';
    if (file_exists($fichier)) {
        require_once $fichier;
    }
});

/**
 * Échappe un texte avant de l'afficher dans une page (protection XSS).
 * À utiliser pour TOUT texte venant d'un formulaire ou de la base : <?= e($valeur) ?>
 */
function e(?string $texte): string
{
    return htmlspecialchars($texte ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Construit une adresse de l'application : url('demande/creer'), ou url() pour l'accueil
 */
function url(string $chemin = ''): string
{
    return BASE_URL . '/' . ltrim($chemin, '/');
}

/**
 * « de » + nom d'un document en minuscules, avec élision devant une voyelle :
 *   deDocument('Attestation de scolarité') => 'd’attestation de scolarité'
 *   deDocument('Relevé de notes')          => 'de relevé de notes'
 */
function deDocument(string $libelle): string
{
    $libelle = mb_strtolower($libelle);
    return (preg_match('/^[aeiouyéèêh]/u', $libelle) ? 'd’' : 'de ') . $libelle;
}

/** Vérifie une date AAAA-MM-JJ */
function dateValide(string $date): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $date);
    return $d !== false && $d->format('Y-m-d') === $date;
}
