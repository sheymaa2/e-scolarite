<?php
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * PdfGenerator — transforme une page HTML en fichier PDF (Dompdf).
 *
 *   $chemin = PdfGenerator::generer($html, 'Attestation_de_scolarite_DEM-2026-0042.pdf');
 *
 * Le fichier est enregistré dans storage/documents/ (PDF_DIR dans config.php).
 * La méthode renvoie le chemin relatif à enregistrer dans demande.chemin_pdf.
 */
class PdfGenerator
{
    public static function generer(string $html, string $nomFichier): string
    {
        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');   // accents français
        $options->set('isRemoteEnabled', false);        // aucune ressource externe

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        if (!is_dir(PDF_DIR)) {
            mkdir(PDF_DIR, 0775, true);
        }
        $nomFichier = basename($nomFichier);
        if (file_put_contents(PDF_DIR . '/' . $nomFichier, $dompdf->output()) === false) {
            throw new RuntimeException('Impossible d’enregistrer le PDF ' . $nomFichier);
        }
        return 'storage/documents/' . $nomFichier;
    }

    /** Image du dossier du projet, intégrée dans le HTML (Dompdf ne charge rien d'extérieur) */
    public static function image(?string $cheminRelatif): string
    {
        if (!$cheminRelatif) {
            return '';
        }
        $fichier = __DIR__ . '/../' . ltrim($cheminRelatif, '/');
        if (!is_file($fichier)) {
            return '';
        }
        $type = mime_content_type($fichier) ?: 'image/png';
        return 'data:' . $type . ';base64,' . base64_encode(file_get_contents($fichier));
    }
}
