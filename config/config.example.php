<?php
/**
 * Modèle de configuration — e-Scolarité
 *
 * 1. Copier ce fichier en config/config.php (même dossier).
 * 2. Adapter les valeurs à son ordinateur et à son compte Mailtrap.
 * config/config.php est dans .gitignore : il ne part JAMAIS sur GitHub.
 */

// Base de données (XAMPP : utilisateur root sans mot de passe par défaut)
define('DB_HOST', 'localhost');
define('DB_NAME', 'escolarite');
define('DB_USER', 'root');
define('DB_PASS', '');

// Adresse de l'application dans le navigateur (dossier dans C:\xampp\htdocs)
define('BASE_URL', '/e-scolarite');

// Emails : boîte de test Mailtrap (Email Testing > Inboxes > SMTP Settings)
define('MAIL_HOST', 'sandbox.smtp.mailtrap.io');
define('MAIL_PORT', 2525);
define('MAIL_USER', 'votre_identifiant_mailtrap');
define('MAIL_PASS', 'votre_mot_de_passe_mailtrap');
define('MAIL_FROM', 'no-reply@escolarite.test');
define('MAIL_FROM_NAME', 'e-Scolarité — ENSA Tétouan');

// Dossier où sont enregistrés les PDF générés
define('PDF_DIR', __DIR__ . '/../storage/documents');

// Affichage des erreurs : true pendant le développement
define('DEBUG', true);
