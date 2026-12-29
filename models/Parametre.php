<?php
/**
 * Parametre — valeurs utilisées par la plateforme (étape 18).
 *
 * Diagramme de classes : Parametre (cle, valeur, description)
 *
 *   Parametre::get('DELAI_RETARD_JOURS');        // '5'
 *   Parametre::get('NOM_DIRECTEUR', '');         // valeur par défaut si absent
 */
class Parametre
{
    public string $cle;
    public string $valeur;
    public string $description;

    private static ?array $cache = null;

    public static function get(string $cle, ?string $parDefaut = null): ?string
    {
        $tous = self::tous();
        return $tous[$cle] ?? $parDefaut;
    }

    /** Toutes les valeurs, chargées une seule fois par page : ['CLE' => 'valeur'] */
    public static function tous(): array
    {
        if (self::$cache === null) {
            self::$cache = Database::getConnexion()
                ->query('SELECT cle, valeur FROM parametre')
                ->fetchAll(PDO::FETCH_KEY_PAIR);
        }
        return self::$cache;
    }
}
