<?php
/**
 * MotifRefus — motifs proposés à l'agent pour refuser une demande (ESCO-15 — étape 11, RG-11).
 *
 * Diagramme de classes : MotifRefus (id, libelle, actif)
 * Les motifs sont remplis dans database/seed.sql (gestion par écran : hors périmètre).
 *
 *   $motifs = MotifRefus::actifs();        // [id => libelle] pour la liste déroulante
 *   $motif  = MotifRefus::trouver($id);
 */
class MotifRefus
{
    public int $id;
    public string $libelle;
    public bool $actif;

    /** Motifs encore utilisables : [id => libelle] */
    public static function actifs(): array
    {
        return Database::getConnexion()
            ->query('SELECT id, libelle FROM motif_refus WHERE actif = 1 ORDER BY id')
            ->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public static function trouver(int $id): ?MotifRefus
    {
        $requete = Database::getConnexion()->prepare('SELECT id, libelle, actif FROM motif_refus WHERE id = ?');
        $requete->execute([$id]);
        $l = $requete->fetch();
        if (!$l) {
            return null;
        }
        $motif          = new MotifRefus();
        $motif->id      = (int) $l['id'];
        $motif->libelle = $l['libelle'];
        $motif->actif   = (bool) $l['actif'];
        return $motif;
    }
}
