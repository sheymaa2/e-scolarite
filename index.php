<?php
/**
 * Contrôleur frontal : toutes les pages passent par ce fichier (voir .htaccess).
 *
 * L'adresse a la forme controller/action :
 *   e-scolarite/demande/creer   =>   DemandeController::creer()
 *   e-scolarite/                =>   AccueilController::index()
 */
require_once __DIR__ . '/config/init.php';

// Partie de l'adresse après BASE_URL, sans les paramètres (?numero=…)
$adresse = strtok($_SERVER['REQUEST_URI'], '?');
if (stripos($adresse, BASE_URL) === 0) {
    $adresse = substr($adresse, strlen(BASE_URL));
}
$route = trim($adresse, '/');
if ($route === '' || $route === 'index.php') {
    $route = 'accueil/index';
}

// Une action est une méthode publique écrite dans le contrôleur lui-même
if (preg_match('#^([a-z]+)/([a-z]+)$#', $route, $morceaux)) {
    [, $controller, $action] = $morceaux;
    $classe = ucfirst($controller) . 'Controller';
    if (class_exists($classe) && method_exists($classe, $action)) {
        $methode = new ReflectionMethod($classe, $action);
        if ($methode->isPublic() && $methode->getDeclaringClass()->getName() === $classe) {
            (new $classe($route))->$action();
            exit;
        }
    }
}

(new AccueilController($route))->introuvable();
