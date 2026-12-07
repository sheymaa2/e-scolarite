<?php
/**
 * Téléchargement du PDF d'une demande (ESCO-15 — étape 10).
 *
 * L'agent contrôle le document exact qui sera envoyé à l'étudiant. Un agent ne télécharge que les
 * documents de son service (RG-16) ; l'administrateur peut consulter tous les documents.
 * Le PDF n'est jamais servi par une adresse directe : il passe par cette page protégée.
 */
require_once __DIR__ . '/../config/init.php';

$moi      = Personnel::exigerConnexion();
$personne = Personnel::trouverParLogin($moi['login']);
$numero   = is_string($_GET['numero'] ?? null) ? trim($_GET['numero']) : '';
$demande  = $numero !== '' ? Demande::trouver($numero) : null;

$autorise = $demande !== null && $personne !== null
    && ($personne instanceof Administrateur || ($personne instanceof Agent && $personne->peutTraiter($demande)));
if (!$autorise) {
    http_response_code(404);
    exit('Document introuvable.');
}

$fichier = $demande->fichierPdf();
if ($fichier === null) {
    http_response_code(500);
    exit('Le PDF n’a pas pu être produit. Vérifiez que l’extension GD est activée (voir le README).');
}

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . basename($fichier) . '"');
header('Content-Length: ' . filesize($fichier));
header('X-Content-Type-Options: nosniff');
readfile($fichier);
exit;
