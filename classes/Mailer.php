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
        /**
     * ESCO-16 — Répondre à une réclamation (étape 12, séquence « Répondre à une réclamation », RG-17).
     * La réclamation doit être OUVERTE et d'un document du service de l'agent (RG-16). Elle passe à
     * TRAITEE, la date de réponse est enregistrée, l'action est inscrite au journal (RG-19), puis la
     * réponse est envoyée par email. Si l'email échoue, la réponse reste enregistrée (email_envoye = 0).
     *
     * @return array|null ['emailEnvoye' => bool], ou null si la réclamation est introuvable,
     *                    déjà traitée ou d'un autre service
     */
    public function repondre(string $numero, string $reponse): ?array
    {
        $bd = Database::getConnexion();

        // Une seule requête : elle vérifie à la fois OUVERTE et le service de l'agent
        $requete = $bd->prepare(
            "UPDATE reclamation
                SET statut = 'TRAITEE', reponse = ?, date_reponse = ?, id_agent_reponse = ?
              WHERE numero = ? AND statut = 'OUVERTE'
                AND numero_suivi IN (SELECT d.numero_suivi FROM demande d
                                       JOIN type_document t ON t.code = d.code_type_document
                                      WHERE t.code_service = ?)"
        );
        $requete->execute([$reponse, date('Y-m-d H:i:s'), $this->id, $numero, $this->codeService]);
        if ($requete->rowCount() === 0) {
            return null;
        }

        JournalAction::enregistrer($this, 'REPONSE_RECLAMATION', $numero);

        // Email de réponse à l'étudiant
        $infos = $bd->prepare(
            "SELECT e.email_institutionnel, CONCAT(e.prenom, ' ', e.nom) AS etudiant, r.objet, r.numero_suivi
               FROM reclamation r
               JOIN demande d  ON d.numero_suivi = r.numero_suivi
               JOIN etudiant e ON e.numero_apogee = d.numero_apogee
              WHERE r.numero = ?"
        );
        $infos->execute([$numero]);
        $l = $infos->fetch();

        $html = Mailer::gabarit(
            'Réponse à votre réclamation',
            '<p>Bonjour ' . e($l['etudiant']) . ',</p>'
            . '<p>Le service a répondu à votre réclamation <strong>' . e($numero) . '</strong>'
            . ' (« ' . e($l['objet']) . ' », demande ' . e($l['numero_suivi']) . ') :</p>'
            . '<blockquote style="margin:16px 0;padding:12px 16px;background:#f3f6fc;border-left:4px solid #1e40af;">'
            . nl2br(e($reponse)) . '</blockquote>'
            . '<p>Vous pouvez suivre votre demande en ligne avec votre email et votre numéro de suivi.</p>'
        );
        $envoye = Mailer::envoyer($l['email_institutionnel'], 'Réponse à votre réclamation ' . $numero, $html);

        $bd->prepare('UPDATE reclamation SET email_envoye = ? WHERE numero = ?')->execute([$envoye ? 1 : 0, $numero]);
        return ['emailEnvoye' => $envoye];
    }
}
