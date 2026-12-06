-- =====================================================================
-- e-Scolarité — Jeu de données de test (ESCO-3)
-- Toutes les données sont FICTIVES (noms, CIN, CNE, emails inventés).
-- À importer APRÈS database/schema.sql.
--
-- Comptes du personnel (mot de passe de test pour les 3 : Test1234!) :
--   agent.sae     agent du service des affaires estudiantines
--   agent.stages  agent du service des stages
--   admin         administrateur
-- =====================================================================

USE escolarite;
SET NAMES utf8mb4;

-- Services et types de documents (RG-16)
INSERT INTO service (code, nom) VALUES
  ('SAE', 'Service des affaires estudiantines'),
  ('STAGES', 'Service de la recherche scientifique, de la coopération, du partenariat et des stages');

INSERT INTO type_document (code, code_service, libelle) VALUES
  ('RELEVE_NOTES', 'SAE', 'Relevé de notes'),
  ('ATTESTATION_REUSSITE', 'SAE', 'Attestation de réussite'),
  ('ATTESTATION_SCOLARITE', 'SAE', 'Attestation de scolarité'),
  ('CONVENTION_STAGE', 'STAGES', 'Convention de stage');

-- Un modèle actif par type de document (textes dans templates/documents/, ESCO-10).
-- Cachet et signature : images SPÉCIMEN, remplacées par les vraies images de l'École avant la mise en service.
-- La convention n'a pas de cachet : elle est signée sur papier par les trois parties.
INSERT INTO modele (code_type_document, version, texte, entete, image_cachet, image_signature, signataire, actif, date_mise_a_jour) VALUES
  ('RELEVE_NOTES', 1, 'templates/documents/releve_notes.html', 'Royaume du Maroc — Université Abdelmalek Essaâdi', 'assets/img/cachet-specimen.png', 'assets/img/signature-specimen.png', 'Le Directeur', 1, '2026-12-01 09:00:00'),
  ('ATTESTATION_REUSSITE', 1, 'templates/documents/attestation_reussite.html', 'Royaume du Maroc — Université Abdelmalek Essaâdi', 'assets/img/cachet-specimen.png', 'assets/img/signature-specimen.png', 'Le Directeur', 1, '2026-12-01 09:00:00'),
  ('ATTESTATION_SCOLARITE', 1, 'templates/documents/attestation_scolarite.html', 'Royaume du Maroc — Université Abdelmalek Essaâdi', 'assets/img/cachet-specimen.png', 'assets/img/signature-specimen.png', 'Le Directeur', 1, '2026-12-01 09:00:00'),
  ('CONVENTION_STAGE', 1, 'templates/documents/convention_stage.html', 'Royaume du Maroc — Université Abdelmalek Essaâdi', NULL, NULL, 'Le Directeur', 1, '2026-12-01 09:00:00');

-- Motifs de refus (étape 11)
INSERT INTO motif_refus (id, libelle, actif) VALUES
  (1, 'Informations incorrectes', 1),
  (2, 'Inscription non finalisée', 1),
  (3, 'Résultats non disponibles', 1),
  (4, 'Dossier incomplet', 1),
  (5, 'Autre', 1);

-- Paramètres (étape 18). Coordonnées de l’École relevées sur le site officiel ensate.uae.ac.ma (pas de fax publié : l’email le remplace).
INSERT INTO parametre (cle, valeur, description) VALUES
  ('DELAI_RETARD_JOURS', '5', 'Nombre de jours ouvrables au-delà duquel une demande en attente est en retard (RG-12)'),
  ('DELAI_CONFIRMATION_HEURES', '24', 'Durée de validité d’un lien envoyé par email, en heures (RG-04)'),
  ('JOURS_FERIES', '2026-11-06,2026-11-18,2027-01-01,2027-01-11,2027-01-14,2027-05-01', 'Jours fériés exclus du calcul des jours ouvrables (AAAA-MM-JJ, séparés par des virgules)'),
  ('ANNEE_UNIVERSITAIRE', '2026-2027', 'Année universitaire en cours'),
  ('ECOLE_NOM', 'École Nationale des Sciences Appliquées de Tétouan', 'Nom de l’école repris dans les documents'),
  ('ECOLE_ADRESSE', 'Avenue de la Palestine, Mhanech I, Tétouan, Maroc', 'Adresse de l’école reprise dans les documents'),
  ('ECOLE_TELEPHONE', '05 39 68 80 27', 'Téléphone de l’école'),
  ('ECOLE_EMAIL', 'ensate@uae.ac.ma', 'Email de contact de l’école'),
  ('ECOLE_SITE_WEB', 'ensate.uae.ac.ma', 'Site web de l’école'),
  ('NOM_DIRECTEUR', 'Pr. Kamal Reklaoui', 'Nom du Directeur, signataire des documents');

-- Étudiants fictifs (mêmes noms que dans les maquettes de l'équipe)
INSERT INTO etudiant (numero_apogee, cin, cne, nom, prenom, email_institutionnel, date_naissance, lieu_naissance, filiere, cycle, annee_etudes, diplome) VALUES
  (22000101, 'ZT100101', 'R130000101', 'Alami', 'Sara', 'sara.alami@etu.uae.ac.ma', '2004-03-12', 'Tétouan', 'Génie Informatique', 'Cycle ingénieur', '2e année', 'Diplôme d''ingénieur d''État en Génie Informatique'),
  (22000102, 'ZT100102', 'R130000102', 'Berrada', 'Imane', 'imane.berrada@etu.uae.ac.ma', '2004-07-25', 'Tanger', 'Génie Informatique', 'Cycle ingénieur', '2e année', 'Diplôme d''ingénieur d''État en Génie Informatique'),
  (22000103, 'ZT100103', 'R130000103', 'Idrissi', 'Hajar', 'hajar.idrissi@etu.uae.ac.ma', '2003-11-02', 'Fès', 'Génie Informatique', 'Cycle ingénieur', '2e année', 'Diplôme d''ingénieur d''État en Génie Informatique'),
  (22000104, 'ZT100104', 'R130000104', 'Benani', 'Youssef', 'youssef.benani@etu.uae.ac.ma', '2004-01-18', 'Rabat', 'Génie Informatique', 'Cycle ingénieur', '2e année', 'Diplôme d''ingénieur d''État en Génie Informatique'),
  (22000105, 'ZT100105', 'R130000105', 'Tazi', 'Karim', 'karim.tazi@etu.uae.ac.ma', '2003-09-30', 'Casablanca', 'Génie Informatique', 'Cycle ingénieur', '2e année', 'Diplôme d''ingénieur d''État en Génie Informatique'),
  (22000106, 'ZT100106', 'R130000106', 'Fassi', 'Salma', 'salma.fassi@etu.uae.ac.ma', '2004-05-14', 'Meknès', 'Génie Informatique', 'Cycle ingénieur', '2e année', 'Diplôme d''ingénieur d''État en Génie Informatique'),
  (22000107, 'ZT100107', 'R130000107', 'Ouazzani', 'Nadia', 'nadia.ouazzani@etu.uae.ac.ma', '2003-02-08', 'Chefchaouen', 'Génie Informatique', 'Cycle ingénieur', '2e année', 'Diplôme d''ingénieur d''État en Génie Informatique'),
  (26000108, 'ZT100108', 'R130000108', 'Chraibi', 'Mehdi', 'mehdi.chraibi@etu.uae.ac.ma', '2007-10-21', 'Larache', 'Génie Informatique', 'Cycle ingénieur', '1re année', 'Diplôme d''ingénieur d''État en Génie Informatique');

-- Résultats : année 2025-2026, semestres S1 et S2, pour tous sauf Mehdi Chraibi (1re année,
-- aucun résultat publié : sert au test de RG-08)
INSERT INTO resultat (numero_apogee, module, note, resultat, session, semestre, annee_universitaire, points_jury) VALUES
  (22000101, 'Analyse numérique', 14.98, 'VALIDE', 'Normale', 'S1', '2025-2026', 0),
  (22000101, 'Algorithmique et programmation', 10.68, 'ACQUIS', 'Normale', 'S1', '2025-2026', 0),
  (22000101, 'Architecture des ordinateurs', 12.43, 'VALIDE', 'Normale', 'S1', '2025-2026', 0),
  (22000101, 'Bases de données', 12.06, 'VALIDE', 'Normale', 'S2', '2025-2026', 0),
  (22000101, 'Programmation orientée objet', 15.66, 'VALIDE', 'Normale', 'S2', '2025-2026', 0),
  (22000101, 'Réseaux informatiques', 15.24, 'VALIDE', 'Normale', 'S2', '2025-2026', 0),
  (22000102, 'Analyse numérique', 16.75, 'VALIDE', 'Normale', 'S1', '2025-2026', 0),
  (22000102, 'Algorithmique et programmation', 11.11, 'ACQUIS', 'Normale', 'S1', '2025-2026', 0),
  (22000102, 'Architecture des ordinateurs', 13.45, 'VALIDE', 'Normale', 'S1', '2025-2026', 0),
  (22000102, 'Bases de données', 10.71, 'ACQUIS', 'Normale', 'S2', '2025-2026', 0),
  (22000102, 'Programmation orientée objet', 12.03, 'VALIDE', 'Normale', 'S2', '2025-2026', 0),
  (22000102, 'Réseaux informatiques', 14.04, 'VALIDE', 'Normale', 'S2', '2025-2026', 0),
  (22000103, 'Analyse numérique', 10.69, 'ACQUIS', 'Normale', 'S1', '2025-2026', 0),
  (22000103, 'Algorithmique et programmation', 11.89, 'ACQUIS', 'Normale', 'S1', '2025-2026', 0),
  (22000103, 'Architecture des ordinateurs', 15.05, 'VALIDE', 'Normale', 'S1', '2025-2026', 0),
  (22000103, 'Bases de données', 14.31, 'VALIDE', 'Normale', 'S2', '2025-2026', 0),
  (22000103, 'Programmation orientée objet', 12.04, 'VALIDE', 'Normale', 'S2', '2025-2026', 0),
  (22000103, 'Réseaux informatiques', 14.62, 'VALIDE', 'Normale', 'S2', '2025-2026', 0),
  (22000104, 'Analyse numérique', 16.17, 'VALIDE', 'Normale', 'S1', '2025-2026', 0),
  (22000104, 'Algorithmique et programmation', 10.55, 'ACQUIS', 'Normale', 'S1', '2025-2026', 0),
  (22000104, 'Architecture des ordinateurs', 16.14, 'VALIDE', 'Normale', 'S1', '2025-2026', 0),
  (22000104, 'Bases de données', 15.39, 'VALIDE', 'Normale', 'S2', '2025-2026', 0),
  (22000104, 'Programmation orientée objet', 12.88, 'VALIDE', 'Normale', 'S2', '2025-2026', 0),
  (22000104, 'Réseaux informatiques', 11.59, 'ACQUIS', 'Normale', 'S2', '2025-2026', 0),
  (22000105, 'Analyse numérique', 17.2, 'VALIDE', 'Normale', 'S1', '2025-2026', 0),
  (22000105, 'Algorithmique et programmation', 12.86, 'VALIDE', 'Normale', 'S1', '2025-2026', 0),
  (22000105, 'Architecture des ordinateurs', 11.15, 'ACQUIS', 'Normale', 'S1', '2025-2026', 0),
  (22000105, 'Bases de données', 11.18, 'ACQUIS', 'Normale', 'S2', '2025-2026', 0),
  (22000105, 'Programmation orientée objet', 16.43, 'VALIDE', 'Normale', 'S2', '2025-2026', 0),
  (22000105, 'Réseaux informatiques', 14.73, 'VALIDE', 'Normale', 'S2', '2025-2026', 0),
  (22000106, 'Analyse numérique', 9.25, 'NON_VALIDE', 'Normale', 'S1', '2025-2026', 0),
  (22000106, 'Algorithmique et programmation', 15.61, 'VALIDE', 'Normale', 'S1', '2025-2026', 0),
  (22000106, 'Architecture des ordinateurs', 14.25, 'VALIDE', 'Normale', 'S1', '2025-2026', 0),
  (22000106, 'Bases de données', 17.31, 'VALIDE', 'Normale', 'S2', '2025-2026', 0),
  (22000106, 'Programmation orientée objet', 13.15, 'VALIDE', 'Normale', 'S2', '2025-2026', 0),
  (22000106, 'Réseaux informatiques', 14.36, 'VALIDE', 'Normale', 'S2', '2025-2026', 0),
  (22000107, 'Analyse numérique', 16.31, 'VALIDE', 'Normale', 'S1', '2025-2026', 0),
  (22000107, 'Algorithmique et programmation', 14.83, 'VALIDE', 'Normale', 'S1', '2025-2026', 0),
  (22000107, 'Architecture des ordinateurs', 16.53, 'VALIDE', 'Normale', 'S1', '2025-2026', 0),
  (22000107, 'Bases de données', 14.54, 'VALIDE', 'Normale', 'S2', '2025-2026', 0),
  (22000107, 'Programmation orientée objet', 15.43, 'VALIDE', 'Normale', 'S2', '2025-2026', 0),
  (22000107, 'Réseaux informatiques', 10.82, 'ACQUIS', 'Normale', 'S2', '2025-2026', 0);

-- Comptes du personnel : mot de passe de test « Test1234! » haché avec password_hash()
INSERT INTO personnel (id, nom, email_professionnel, login, mot_de_passe_hache, actif, mot_de_passe_provisoire, nb_echecs, bloque_jusqua) VALUES
  (1, 'Khadija Amrani', 'agent.sae@escolarite.test', 'agent.sae', '$2y$10$0drjfMEd5NxW8rOKL8oASeIRx9PbMPF6qBtjklbilt8i5XeH4BIG2', 1, 0, 0, NULL),
  (2, 'Rachid Lamrani', 'agent.stages@escolarite.test', 'agent.stages', '$2y$10$0drjfMEd5NxW8rOKL8oASeIRx9PbMPF6qBtjklbilt8i5XeH4BIG2', 1, 0, 0, NULL),
  (3, 'Administrateur e-Scolarité', 'admin@escolarite.test', 'admin', '$2y$10$0drjfMEd5NxW8rOKL8oASeIRx9PbMPF6qBtjklbilt8i5XeH4BIG2', 1, 0, 0, NULL);

INSERT INTO agent (id_personnel, code_service) VALUES
  (1, 'SAE'),
  (2, 'STAGES');

INSERT INTO administrateur (id_personnel) VALUES
  (3);

-- Liens de confirmation déjà utilisés (une demande n'existe qu'après confirmation, RG-04)
INSERT INTO lien (jeton, numero_apogee, type, date_creation, date_expiration, utilise, donnees_demande) VALUES
  ('1e29c755ddab7e5e03c2faf52be29bff7b013da748b49415e4482dd12dc2d607', 22000106, 'CONFIRMATION', '2026-11-18 10:15:00' - INTERVAL 10 MINUTE, '2026-11-18 10:15:00' + INTERVAL 1430 MINUTE, 1, NULL),
  ('7c7baddb12802cbc1c358b2a02ef6f7e7fbd0755397e2b35007cc2e81ce3242b', 22000102, 'CONFIRMATION', '2026-11-24 09:40:00' - INTERVAL 10 MINUTE, '2026-11-24 09:40:00' + INTERVAL 1430 MINUTE, 1, NULL),
  ('e6c34adcda548ede83fcc8381a17f20fdb9d1c339a459c308d6ae453f3b437c7', 22000105, 'CONFIRMATION', '2026-11-17 16:05:00' - INTERVAL 10 MINUTE, '2026-11-17 16:05:00' + INTERVAL 1430 MINUTE, 1, NULL),
  ('48cd1e1e074b3f534ed847c49b4cd5d8999e4a675d6cc9f31fef04bd5c3331b9', 22000103, 'CONFIRMATION', '2026-11-24 11:10:00' - INTERVAL 10 MINUTE, '2026-11-24 11:10:00' + INTERVAL 1430 MINUTE, 1, NULL),
  ('fae710523910f1c13bf10c8f470f5aa6d58d8186838152bc82c6c909ac420a46', 22000103, 'CONFIRMATION', '2026-11-21 15:25:00' - INTERVAL 10 MINUTE, '2026-11-21 15:25:00' + INTERVAL 1430 MINUTE, 1, NULL),
  ('7aab016c48711f8e528b883b2c47718ed52615b1a201259ff42f30add07335b3', 22000104, 'CONFIRMATION', '2026-11-25 08:50:00' - INTERVAL 10 MINUTE, '2026-11-25 08:50:00' + INTERVAL 1430 MINUTE, 1, NULL),
  ('e3e30efb50b91d71fb1ca3c0670cb5e028c449ccfc30399c802b6901542110b8', 22000101, 'CONFIRMATION', '2026-11-24 13:30:00' - INTERVAL 10 MINUTE, '2026-11-24 13:30:00' + INTERVAL 1430 MINUTE, 1, NULL),
  ('2c91c4b6727994a5a840ce79076be5b3cccafd8add1c4dcff292c97c45e32cf9', 22000107, 'CONFIRMATION', NOW() - INTERVAL 1 DAY - INTERVAL 10 MINUTE, NOW() - INTERVAL 1 DAY + INTERVAL 1430 MINUTE, 1, NULL),
  ('2348449d5222892fde4c2bbe10443931abf56440bb2a5605bd97aeee5bf2726e', 26000108, 'CONFIRMATION', NOW() - INTERVAL 2 HOUR - INTERVAL 10 MINUTE, NOW() - INTERVAL 2 HOUR + INTERVAL 1430 MINUTE, 1, NULL);

-- Demandes : chaque statut est représenté.
-- DEM-2026-0033-W5N et DEM-2026-0038-M2X sont en attente depuis plus de 5 jours ouvrables (test RG-12).
-- chemin_pdf et date_generation restent NULL : les PDF seront produits par PdfGenerator (ESCO-10).
-- DEM-2026-0045-R3V (convention) et DEM-2026-0046-H2D sont récentes : bouton « Réclamer » grisé (RG-13).
INSERT INTO demande (numero_suivi, numero_apogee, jeton_confirmation, code_type_document, version_modele, date_depot, statut, chemin_pdf, date_generation, date_decision, id_motif_refus, message_refus, id_agent_decision, relancee, email_envoye) VALUES
  ('DEM-2026-0027-C6H', 22000106, '1e29c755ddab7e5e03c2faf52be29bff7b013da748b49415e4482dd12dc2d607', 'ATTESTATION_SCOLARITE', 1, '2026-11-18 10:15:00', 'REFUSEE', NULL, NULL, '2026-11-20 11:00:00', 2, 'Votre réinscription pour l''année 2026-2027 n''est pas encore finalisée.', 1, 0, 1),
  ('DEM-2026-0029-T8R', 22000102, '7c7baddb12802cbc1c358b2a02ef6f7e7fbd0755397e2b35007cc2e81ce3242b', 'ATTESTATION_SCOLARITE', 1, '2026-11-24 09:40:00', 'ACCEPTEE', NULL, NULL, '2026-11-25 14:20:00', NULL, NULL, 1, 0, 1),
  ('DEM-2026-0031-B4L', 22000105, 'e6c34adcda548ede83fcc8381a17f20fdb9d1c339a459c308d6ae453f3b437c7', 'RELEVE_NOTES', 1, '2026-11-17 16:05:00', 'ACCEPTEE', NULL, NULL, '2026-11-29 10:30:00', NULL, NULL, 1, 0, 1),
  ('DEM-2026-0033-W5N', 22000103, '48cd1e1e074b3f534ed847c49b4cd5d8999e4a675d6cc9f31fef04bd5c3331b9', 'RELEVE_NOTES', 1, '2026-11-24 11:10:00', 'EN_ATTENTE', NULL, NULL, NULL, NULL, NULL, NULL, 0, 0),
  ('DEM-2026-0035-P9D', 22000103, 'fae710523910f1c13bf10c8f470f5aa6d58d8186838152bc82c6c909ac420a46', 'ATTESTATION_REUSSITE', 1, '2026-11-21 15:25:00', 'REFUSEE', NULL, NULL, '2026-11-25 09:15:00', 1, 'L''année demandée ne correspond pas à vos résultats enregistrés.', 1, 0, 1),
  ('DEM-2026-0038-M2X', 22000104, '7aab016c48711f8e528b883b2c47718ed52615b1a201259ff42f30add07335b3', 'ATTESTATION_SCOLARITE', 1, '2026-11-25 08:50:00', 'EN_ATTENTE', NULL, NULL, NULL, NULL, NULL, NULL, 0, 0),
  ('DEM-2026-0042-K7Q', 22000101, 'e3e30efb50b91d71fb1ca3c0670cb5e028c449ccfc30399c802b6901542110b8', 'RELEVE_NOTES', 1, '2026-11-24 13:30:00', 'REFUSEE', NULL, NULL, '2026-11-30 10:00:00', 3, 'Les résultats du semestre 1 ne sont pas encore publiés.', 1, 0, 1),
  ('DEM-2026-0045-R3V', 22000107, '2c91c4b6727994a5a840ce79076be5b3cccafd8add1c4dcff292c97c45e32cf9', 'CONVENTION_STAGE', 1, NOW() - INTERVAL 1 DAY, 'EN_ATTENTE', NULL, NULL, NULL, NULL, NULL, NULL, 0, 0),
  ('DEM-2026-0046-H2D', 26000108, '2348449d5222892fde4c2bbe10443931abf56440bb2a5605bd97aeee5bf2726e', 'ATTESTATION_SCOLARITE', 1, NOW() - INTERVAL 2 HOUR, 'EN_ATTENTE', NULL, NULL, NULL, NULL, NULL, NULL, 0, 0);

INSERT INTO demande_attestation_scolarite (numero_suivi, annee_universitaire, motif) VALUES
  ('DEM-2026-0027-C6H', '2026-2027', NULL),
  ('DEM-2026-0029-T8R', '2026-2027', 'bourse'),
  ('DEM-2026-0038-M2X', '2026-2027', 'visa'),
  ('DEM-2026-0046-H2D', '2026-2027', 'CNSS');

INSERT INTO demande_attestation_reussite (numero_suivi, annee_universitaire) VALUES
  ('DEM-2026-0035-P9D', '2025-2026');

INSERT INTO demande_releve_notes (numero_suivi, annee_universitaire) VALUES
  ('DEM-2026-0031-B4L', '2025-2026'),
  ('DEM-2026-0033-W5N', '2025-2026'),
  ('DEM-2026-0042-K7Q', '2026-2027');

INSERT INTO demande_releve_notes_semestre (numero_suivi, semestre) VALUES
  ('DEM-2026-0031-B4L', 'S1'),
  ('DEM-2026-0031-B4L', 'S2'),
  ('DEM-2026-0033-W5N', 'S1'),
  ('DEM-2026-0033-W5N', 'S2'),
  ('DEM-2026-0042-K7Q', 'S1');

INSERT INTO demande_convention (numero_suivi, entreprise, adresse_entreprise, ville_entreprise, telephone_entreprise, email_entreprise, encadrant_entreprise, encadrant_pedagogique, type_stage, theme, date_debut, date_fin) VALUES
  ('DEM-2026-0045-R3V', 'Atlas Numérique SARL (fictive)', '12 rue des Exemples', 'Tanger', '0539000000', 'stages@atlas-numerique.test', 'M. Samir Exemple', 'Pr. Encadrant Exemple', 'PFA', 'Application web de gestion des stocks', '2027-07-01', '2027-08-31');

-- Réclamations : 2 ouvertes, 3 traitées (comme la maquette « Réclamations » de l'agent)
INSERT INTO reclamation (numero, numero_suivi, objet, message, statut, date_depot, reponse, date_reponse, id_agent_reponse, relancee, email_envoye) VALUES
  ('REC-2026-0003', 'DEM-2026-0027-C6H', 'Refus contesté', 'Ma réinscription a été finalisée le 19 novembre, pouvez-vous vérifier ?', 'TRAITEE', '2026-11-26 09:00:00', 'Votre réinscription est bien enregistrée. Merci de déposer une nouvelle demande d''attestation.', '2026-11-27 10:15:00', 1, 0, 1),
  ('REC-2026-0004', 'DEM-2026-0031-B4L', 'Demande en retard', 'Ma demande de relevé de notes est en attente depuis plus d''une semaine.', 'TRAITEE', '2026-11-28 08:30:00', 'Votre demande a été traitée : le relevé vous a été envoyé par email.', '2026-11-29 10:35:00', 1, 0, 1),
  ('REC-2026-0005', 'DEM-2026-0035-P9D', 'Refus contesté', 'J''ai bien validé tous les modules de l''année 2025-2026.', 'TRAITEE', '2026-12-01 11:45:00', 'Après vérification, vos résultats sont bien validés. Merci de déposer une nouvelle demande d''attestation de réussite.', '2026-12-02 09:20:00', 1, 0, 1),
  ('REC-2026-0006', 'DEM-2026-0038-M2X', 'Demande en retard', 'J''ai besoin de mon attestation de scolarité pour un dossier de visa.', 'OUVERTE', '2026-12-04 17:10:00', NULL, NULL, NULL, 0, 0),
  ('REC-2026-0007', 'DEM-2026-0042-K7Q', 'Résultats du semestre 1 déjà publiés', 'Mes résultats du semestre 1 sont publiés depuis le 20 novembre, mais ma demande a été refusée pour « résultats non disponibles ». Pouvez-vous la réexaminer ?', 'OUVERTE', '2026-12-05 09:05:00', NULL, NULL, NULL, 0, 0);

-- Journal des actions cohérent avec les données ci-dessus (RG-19).
-- id_personnel NULL = action du système (confirmation d'une demande).
INSERT INTO journal_action (date_heure, action, objet_concerne, details, id_personnel) VALUES
  ('2026-11-18 10:15:00', 'CONFIRMATION', 'DEM-2026-0027-C6H', 'Demande confirmée par l’étudiant (lien email)', NULL),
  ('2026-11-20 11:00:00', 'REFUS', 'DEM-2026-0027-C6H', 'Demande refusée (motif n°2)', 1),
  ('2026-11-24 09:40:00', 'CONFIRMATION', 'DEM-2026-0029-T8R', 'Demande confirmée par l’étudiant (lien email)', NULL),
  ('2026-11-25 14:20:00', 'VALIDATION', 'DEM-2026-0029-T8R', 'Demande validée, document envoyé par email', 1),
  ('2026-11-17 16:05:00', 'CONFIRMATION', 'DEM-2026-0031-B4L', 'Demande confirmée par l’étudiant (lien email)', NULL),
  ('2026-11-29 10:30:00', 'VALIDATION', 'DEM-2026-0031-B4L', 'Demande validée, document envoyé par email', 1),
  ('2026-11-24 11:10:00', 'CONFIRMATION', 'DEM-2026-0033-W5N', 'Demande confirmée par l’étudiant (lien email)', NULL),
  ('2026-11-21 15:25:00', 'CONFIRMATION', 'DEM-2026-0035-P9D', 'Demande confirmée par l’étudiant (lien email)', NULL),
  ('2026-11-25 09:15:00', 'REFUS', 'DEM-2026-0035-P9D', 'Demande refusée (motif n°1)', 1),
  ('2026-11-25 08:50:00', 'CONFIRMATION', 'DEM-2026-0038-M2X', 'Demande confirmée par l’étudiant (lien email)', NULL),
  ('2026-11-24 13:30:00', 'CONFIRMATION', 'DEM-2026-0042-K7Q', 'Demande confirmée par l’étudiant (lien email)', NULL),
  ('2026-11-30 10:00:00', 'REFUS', 'DEM-2026-0042-K7Q', 'Demande refusée (motif n°3)', 1),
  (NOW() - INTERVAL 1 DAY, 'CONFIRMATION', 'DEM-2026-0045-R3V', 'Demande confirmée par l’étudiant (lien email)', NULL),
  (NOW() - INTERVAL 2 HOUR, 'CONFIRMATION', 'DEM-2026-0046-H2D', 'Demande confirmée par l’étudiant (lien email)', NULL),
  ('2026-11-27 10:15:00', 'REPONSE_RECLAMATION', 'REC-2026-0003', 'Réponse envoyée à l’étudiant', 1),
  ('2026-11-29 10:35:00', 'REPONSE_RECLAMATION', 'REC-2026-0004', 'Réponse envoyée à l’étudiant', 1),
  ('2026-12-02 09:20:00', 'REPONSE_RECLAMATION', 'REC-2026-0005', 'Réponse envoyée à l’étudiant', 1);
