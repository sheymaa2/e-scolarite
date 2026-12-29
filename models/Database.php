<?php
/**
 * Database — connexion unique à MySQL (PDO).
 *
 * Toutes les classes passent par ici ; aucune page n'ouvre sa propre connexion.
 * Toujours des requêtes préparées, jamais de variable concaténée dans le SQL :
 *
 *   $requete = Database::getConnexion()->prepare(
 *       'SELECT * FROM etudiant WHERE email_institutionnel = ? AND numero_apogee = ? AND cin = ?'
 *   );
 *   $requete->execute([$email, $apogee, $cin]);
 *   $etudiant = $requete->fetch();
 */
class Database
{
    private static ?PDO $connexion = null;

    public static function getConnexion(): PDO
    {
        if (self::$connexion === null) {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            try {
                self::$connexion = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
                // MySQL prend le même fuseau horaire que PHP (Africa/Casablanca, défini dans init.php) :
                // NOW() et date() donnent la même heure (dépôt, décision, journal, liens).
                self::$connexion->exec("SET time_zone = '" . date('P') . "'");
            } catch (PDOException $erreur) {
                http_response_code(500);
                exit(DEBUG
                    ? 'Connexion à la base impossible : ' . $erreur->getMessage()
                    : 'Le service est momentanément indisponible.');
            }
        }
        return self::$connexion;
    }

    // Classe utilitaire : pas d'instance
    private function __construct()
    {
    }
}
