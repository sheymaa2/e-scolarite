<?php
/**
 * TypeDocument — les 4 documents et le service qui les gère (RG-16).
 *
 * Diagramme de classes : TypeDocument (code, libelle) ; getModeleActif() : Modele
 *
 *   $type = TypeDocument::trouver('ATTESTATION_SCOLARITE');
 *   $modele = $type->getModeleActif();
 */
class TypeDocument
{
    public string $code;
    public string $libelle;
    public string $codeService;

    public static function trouver(string $code): ?TypeDocument
    {
        $requete = Database::getConnexion()->prepare(
            'SELECT code, libelle, code_service FROM type_document WHERE code = ?'
        );
        $requete->execute([$code]);
        $ligne = $requete->fetch();
        if (!$ligne) {
            return null;
        }
        $type = new TypeDocument();
        $type->code        = $ligne['code'];
        $type->libelle     = $ligne['libelle'];
        $type->codeService = $ligne['code_service'];
        return $type;
    }

    /**
     * Documents traités par un service (RG-16), code => libellé.
     *
     * @param string|null $codeService null pour l'administrateur : les 4 documents
     */
    public static function duService(?string $codeService): array
    {
        $types = [];
        foreach (array_keys(Demande::CLASSES) as $code) {
            $type = self::trouver($code);
            if ($type && ($codeService === null || $type->codeService === $codeService)) {
                $types[$code] = $type->libelle;
            }
        }
        return $types;
    }

    /** Le modèle actif de ce type (le plus récent si plusieurs sont actifs) */
    public function getModeleActif(): ?Modele
    {
        $requete = Database::getConnexion()->prepare(
            'SELECT * FROM modele WHERE code_type_document = ? AND actif = 1
             ORDER BY version DESC LIMIT 1'
        );
        $requete->execute([$this->code]);
        $ligne = $requete->fetch();
        return $ligne ? Modele::depuisLigne($ligne) : null;
    }
}
