<?php
/**
 * Mailer — envoi des emails de la plateforme (ESCO-5).
 *
 * PHPMailer + Mailtrap : les emails arrivent dans la boîte de test Mailtrap
 * (config/config.php, constantes MAIL_*), jamais chez un vrai destinataire.
 *
 * Utilisation (toute l'équipe) :
 *
 *   // email simple (lien de confirmation, refus, réponse à une réclamation…)
 *   $envoye = Mailer::envoyer($etudiant->emailInstitutionnel, 'Confirmez votre demande', $html);
 *
 *   // avec le PDF en pièce jointe (validation d'une demande, RG-17)
 *   $envoye = Mailer::envoyer($email, 'Votre document est prêt', $html, $demande->cheminPdf);
 *
 *   // corps de l'email dans la mise en page commune (en-tête, pied)
 *   $html = Mailer::gabarit('Confirmez votre demande', '<p>Bonjour Sara,</p><p>…</p>');
 *
 * envoyer() ne lève jamais d'exception : elle renvoie true ou false.
 * Une décision (validation, refus, réponse) reste donc enregistrée même si
 * l'email échoue (exigence de fiabilité) ; la page met alors email_envoye à 0
 * et affiche un message. Le détail de l'erreur va dans le journal d'erreurs PHP,
 * jamais à l'écran.
 */

use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;

class Mailer
{
    /** Dernière erreur d'envoi (pour le développement ; ne jamais l'afficher à un étudiant) */
    private static ?string $derniereErreur = null;

    /**
     * Envoie un email en HTML (une version texte est produite automatiquement).
     *
     * @param string      $destinataire adresse email du destinataire
     * @param string      $sujet        objet de l'email
     * @param string      $html         corps de l'email en HTML (valeurs déjà passées par e())
     * @param string|null $pieceJointe  chemin d'un fichier à joindre (ex. le PDF), relatif
     *                                  à la racine du projet ou absolu ; null = aucun
     * @return bool true si le serveur SMTP a accepté l'email
     */
    public static function envoyer(string $destinataire, string $sujet, string $html, ?string $pieceJointe = null): bool
    {
        self::$derniereErreur = null;
        $mail = new PHPMailer(true);   // true : PHPMailer signale ses erreurs par exception

        try {
            // Serveur SMTP Mailtrap
            $mail->isSMTP();
            $mail->Host       = MAIL_HOST;
            $mail->Port       = MAIL_PORT;
            $mail->SMTPAuth   = MAIL_USER !== '';
            $mail->Username   = MAIL_USER;
            $mail->Password   = MAIL_PASS;
            // Chiffrement STARTTLS : PHPMailer l'active seul quand le serveur le propose (Mailtrap le fait)
            $mail->Timeout    = 10;     // une page ne reste jamais bloquée longtemps
            $mail->CharSet    = PHPMailer::CHARSET_UTF8;

            // Expéditeur et destinataire
            $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
            $mail->addAddress($destinataire);

            // Contenu
            $mail->isHTML(true);
            $mail->Subject = $sujet;
            $mail->Body    = $html;
            $mail->AltBody = self::versTexte($html);

            if ($pieceJointe !== null) {
                $chemin = self::cheminAbsolu($pieceJointe);
                if (!is_file($chemin)) {
                    throw new PHPMailerException('Pièce jointe introuvable : ' . $pieceJointe);
                }
                $mail->addAttachment($chemin);
            }

            $mail->send();
            return true;
        } catch (PHPMailerException $erreur) {
            self::$derniereErreur = $erreur->getMessage();
            error_log('[e-Scolarité] Email non envoyé à ' . $destinataire . ' : ' . self::$derniereErreur);
            return false;
        }
    }

    /** Message de la dernière erreur d'envoi, ou null (utile pendant le développement) */
    public static function derniereErreur(): ?string
    {
        return self::$derniereErreur;
    }

    /**
     * Met un contenu dans la mise en page commune des emails : bandeau avec le nom
     * de la plateforme, titre, contenu, pied avec le nom de l'École.
     * Styles « en ligne » : les messageries ignorent les feuilles de style.
     *
     * @param string $titre   titre affiché en haut de l'email (texte simple, échappé ici)
     * @param string $contenu corps en HTML (les valeurs doivent déjà être passées par e())
     */
    public static function gabarit(string $titre, string $contenu): string
    {
        return '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"></head>'
            . '<body style="margin:0;padding:24px;background:#f3f6fc;font-family:Arial,Helvetica,sans-serif;color:#0f1e5a;">'
            . '<div style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #e3e8f2;border-radius:12px;overflow:hidden;">'
            . '<div style="background:#1e40af;color:#ffffff;padding:16px 24px;font-size:18px;font-weight:bold;">e-Scolarité · ENSA Tétouan</div>'
            . '<div style="padding:24px;font-size:15px;line-height:1.5;">'
            . '<h1 style="margin:0 0 16px;font-size:20px;color:#0f1e5a;">' . e($titre) . '</h1>'
            . $contenu
            . '</div>'
            . '<div style="padding:16px 24px;border-top:1px solid #e3e8f2;font-size:12px;color:#5b6478;">'
            . 'École Nationale des Sciences Appliquées de Tétouan — Université Abdelmalek Essaâdi.<br>'
            . 'Cet email a été envoyé automatiquement, merci de ne pas y répondre.'
            . '</div></div></body></html>';
    }

    /** Version texte d'un email HTML, pour les messageries qui n'affichent pas le HTML */
    private static function versTexte(string $html): string
    {
        $texte = preg_replace('#<br\s*/?>|</p>|</div>|</h1>|</li>#i', "\n", $html);
        $texte = html_entity_decode(strip_tags($texte), ENT_QUOTES, 'UTF-8');
        return trim(preg_replace("/\n{3,}/", "\n\n", $texte));
    }

    /** Un chemin relatif est compris depuis la racine du projet (ex. storage/documents/x.pdf) */
    private static function cheminAbsolu(string $chemin): string
    {
        if (preg_match('#^([a-zA-Z]:)?[\\\\/]#', $chemin)) {
            return $chemin;
        }
        return __DIR__ . '/../' . $chemin;
    }

    // Classe utilitaire : pas d'instance
    private function __construct()
    {
    }
    
}
