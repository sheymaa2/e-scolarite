-- =====================================================================
-- e-Scolarité — Schéma de la base de données (ESCO-3)
-- Traduction fidèle du schéma de la base du document de conception
-- (diagramme 9) et du diagramme de classes.
-- Importer ce fichier PUIS database/seed.sql dans phpMyAdmin.
-- Le fichier peut être réimporté : il supprime d'abord les tables.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS escolarite
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE escolarite;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS journal_action;
DROP TABLE IF EXISTS reclamation;
DROP TABLE IF EXISTS demande_convention;
DROP TABLE IF EXISTS demande_releve_notes_semestre;
DROP TABLE IF EXISTS demande_releve_notes;
DROP TABLE IF EXISTS demande_attestation_reussite;
DROP TABLE IF EXISTS demande_attestation_scolarite;
DROP TABLE IF EXISTS demande;
DROP TABLE IF EXISTS lien;
DROP TABLE IF EXISTS administrateur;
DROP TABLE IF EXISTS agent;
DROP TABLE IF EXISTS personnel;
DROP TABLE IF EXISTS resultat;
DROP TABLE IF EXISTS etudiant;
DROP TABLE IF EXISTS parametre;
DROP TABLE IF EXISTS motif_refus;
DROP TABLE IF EXISTS modele;
DROP TABLE IF EXISTS type_document;
DROP TABLE IF EXISTS service;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Services, types de documents, modèles, motifs, paramètres
-- ---------------------------------------------------------------------

CREATE TABLE service (
  code  VARCHAR(20)  NOT NULL,
  nom   VARCHAR(200) NOT NULL,
  PRIMARY KEY (code)
) ENGINE=InnoDB;

CREATE TABLE type_document (
  code          VARCHAR(30)  NOT NULL,
  code_service  VARCHAR(20)  NOT NULL,
  libelle       VARCHAR(100) NOT NULL,
  PRIMARY KEY (code),
  CONSTRAINT fk_type_document_service
    FOREIGN KEY (code_service) REFERENCES service (code)
) ENGINE=InnoDB;

CREATE TABLE modele (
  code_type_document  VARCHAR(30)  NOT NULL,
  version             INT          NOT NULL,
  texte               TEXT         NOT NULL,
  entete              TEXT         NOT NULL,
  image_cachet        VARCHAR(255) NULL,
  image_signature     VARCHAR(255) NULL,
  signataire          VARCHAR(150) NOT NULL,
  actif               BOOLEAN      NOT NULL DEFAULT 1,
  date_mise_a_jour    DATETIME     NOT NULL,
  PRIMARY KEY (code_type_document, version),
  CONSTRAINT fk_modele_type_document
    FOREIGN KEY (code_type_document) REFERENCES type_document (code)
) ENGINE=InnoDB;

CREATE TABLE motif_refus (
  id       INT          NOT NULL AUTO_INCREMENT,
  libelle  VARCHAR(150) NOT NULL,
  actif    BOOLEAN      NOT NULL DEFAULT 1,
  PRIMARY KEY (id)
) ENGINE=InnoDB;

CREATE TABLE parametre (
  cle          VARCHAR(50)  NOT NULL,
  valeur       TEXT         NOT NULL,
  description  VARCHAR(255) NOT NULL,
  PRIMARY KEY (cle)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Étudiants, résultats, liens envoyés par email
-- ---------------------------------------------------------------------

CREATE TABLE etudiant (
  numero_apogee         BIGINT       NOT NULL,
  cin                   VARCHAR(20)  NOT NULL,
  cne                   VARCHAR(20)  NOT NULL,
  nom                   VARCHAR(100) NOT NULL,
  prenom                VARCHAR(100) NOT NULL,
  email_institutionnel  VARCHAR(150) NOT NULL,
  date_naissance        DATE         NOT NULL,
  lieu_naissance        VARCHAR(100) NOT NULL,
  filiere               VARCHAR(100) NOT NULL,
  cycle                 VARCHAR(50)  NOT NULL,
  annee_etudes          VARCHAR(20)  NOT NULL,
  diplome               VARCHAR(150) NOT NULL,
  PRIMARY KEY (numero_apogee),
  UNIQUE KEY uq_etudiant_cin (cin),
  UNIQUE KEY uq_etudiant_cne (cne),
  UNIQUE KEY uq_etudiant_email (email_institutionnel)
) ENGINE=InnoDB;

CREATE TABLE resultat (
  id                   INT          NOT NULL AUTO_INCREMENT,
  numero_apogee        BIGINT       NOT NULL,
  module               VARCHAR(150) NOT NULL,
  note                 DECIMAL(4,2) NOT NULL,
  resultat             ENUM('VALIDE','ACQUIS','NON_VALIDE') NOT NULL,
  session              VARCHAR(20)  NOT NULL,
  semestre             VARCHAR(10)  NOT NULL,
  annee_universitaire  VARCHAR(9)   NOT NULL,
  points_jury          DECIMAL(4,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  CONSTRAINT fk_resultat_etudiant
    FOREIGN KEY (numero_apogee) REFERENCES etudiant (numero_apogee)
) ENGINE=InnoDB;

CREATE TABLE lien (
  jeton            VARCHAR(64) NOT NULL,
  numero_apogee    BIGINT      NOT NULL,
  type             ENUM('CONFIRMATION','HISTORIQUE') NOT NULL,
  date_creation    DATETIME    NOT NULL,
  date_expiration  DATETIME    NOT NULL,
  utilise          BOOLEAN     NOT NULL DEFAULT 0,
  donnees_demande  TEXT        NULL,
  PRIMARY KEY (jeton),
  CONSTRAINT fk_lien_etudiant
    FOREIGN KEY (numero_apogee) REFERENCES etudiant (numero_apogee)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Personnel (héritage : personnel -> agent / administrateur)
-- ---------------------------------------------------------------------

CREATE TABLE personnel (
  id                       INT          NOT NULL AUTO_INCREMENT,
  nom                      VARCHAR(100) NOT NULL,
  email_professionnel      VARCHAR(150) NOT NULL,
  login                    VARCHAR(50)  NOT NULL,
  mot_de_passe_hache       VARCHAR(255) NOT NULL,
  actif                    BOOLEAN      NOT NULL DEFAULT 1,
  mot_de_passe_provisoire  BOOLEAN      NOT NULL DEFAULT 0,
  nb_echecs                INT          NOT NULL DEFAULT 0,
  bloque_jusqua            DATETIME     NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_personnel_email (email_professionnel),
  UNIQUE KEY uq_personnel_login (login)
) ENGINE=InnoDB;

CREATE TABLE agent (
  id_personnel  INT         NOT NULL,
  code_service  VARCHAR(20) NOT NULL,
  PRIMARY KEY (id_personnel),
  CONSTRAINT fk_agent_personnel
    FOREIGN KEY (id_personnel) REFERENCES personnel (id),
  CONSTRAINT fk_agent_service
    FOREIGN KEY (code_service) REFERENCES service (code)
) ENGINE=InnoDB;

CREATE TABLE administrateur (
  id_personnel  INT NOT NULL,
  PRIMARY KEY (id_personnel),
  CONSTRAINT fk_administrateur_personnel
    FOREIGN KEY (id_personnel) REFERENCES personnel (id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Demandes (héritage : demande -> 4 sous-types)
-- ---------------------------------------------------------------------

CREATE TABLE demande (
  numero_suivi        VARCHAR(20)  NOT NULL,
  numero_apogee       BIGINT       NOT NULL,
  jeton_confirmation  VARCHAR(64)  NOT NULL,
  code_type_document  VARCHAR(30)  NOT NULL,
  version_modele      INT          NOT NULL,
  date_depot          DATETIME     NOT NULL,
  statut              ENUM('EN_ATTENTE','ACCEPTEE','REFUSEE') NOT NULL DEFAULT 'EN_ATTENTE',
  chemin_pdf          VARCHAR(255) NULL,
  date_generation     DATETIME     NULL,
  date_decision       DATETIME     NULL,
  id_motif_refus      INT          NULL,
  message_refus       TEXT         NULL,
  id_agent_decision   INT          NULL,
  relancee            BOOLEAN      NOT NULL DEFAULT 0,
  email_envoye        BOOLEAN      NOT NULL DEFAULT 0,
  PRIMARY KEY (numero_suivi),
  UNIQUE KEY uq_demande_jeton (jeton_confirmation),
  CONSTRAINT fk_demande_etudiant
    FOREIGN KEY (numero_apogee) REFERENCES etudiant (numero_apogee),
  CONSTRAINT fk_demande_lien
    FOREIGN KEY (jeton_confirmation) REFERENCES lien (jeton),
  CONSTRAINT fk_demande_type_document
    FOREIGN KEY (code_type_document) REFERENCES type_document (code),
  CONSTRAINT fk_demande_modele
    FOREIGN KEY (code_type_document, version_modele) REFERENCES modele (code_type_document, version),
  CONSTRAINT fk_demande_motif_refus
    FOREIGN KEY (id_motif_refus) REFERENCES motif_refus (id),
  CONSTRAINT fk_demande_agent
    FOREIGN KEY (id_agent_decision) REFERENCES agent (id_personnel)
) ENGINE=InnoDB;

CREATE TABLE demande_attestation_scolarite (
  numero_suivi         VARCHAR(20) NOT NULL,
  annee_universitaire  VARCHAR(9)  NOT NULL,
  motif                VARCHAR(50) NULL,
  PRIMARY KEY (numero_suivi),
  CONSTRAINT fk_das_demande
    FOREIGN KEY (numero_suivi) REFERENCES demande (numero_suivi)
) ENGINE=InnoDB;

CREATE TABLE demande_attestation_reussite (
  numero_suivi         VARCHAR(20) NOT NULL,
  annee_universitaire  VARCHAR(9)  NOT NULL,
  PRIMARY KEY (numero_suivi),
  CONSTRAINT fk_dar_demande
    FOREIGN KEY (numero_suivi) REFERENCES demande (numero_suivi)
) ENGINE=InnoDB;

CREATE TABLE demande_releve_notes (
  numero_suivi         VARCHAR(20) NOT NULL,
  annee_universitaire  VARCHAR(9)  NOT NULL,
  PRIMARY KEY (numero_suivi),
  CONSTRAINT fk_drn_demande
    FOREIGN KEY (numero_suivi) REFERENCES demande (numero_suivi)
) ENGINE=InnoDB;

CREATE TABLE demande_releve_notes_semestre (
  numero_suivi  VARCHAR(20) NOT NULL,
  semestre      VARCHAR(10) NOT NULL,
  PRIMARY KEY (numero_suivi, semestre),
  CONSTRAINT fk_drns_releve
    FOREIGN KEY (numero_suivi) REFERENCES demande_releve_notes (numero_suivi)
) ENGINE=InnoDB;

CREATE TABLE demande_convention (
  numero_suivi           VARCHAR(20)  NOT NULL,
  entreprise             VARCHAR(150) NOT NULL,
  adresse_entreprise     VARCHAR(255) NOT NULL,
  ville_entreprise       VARCHAR(100) NOT NULL,
  telephone_entreprise   VARCHAR(20)  NOT NULL,
  email_entreprise       VARCHAR(150) NOT NULL,
  encadrant_entreprise   VARCHAR(150) NOT NULL,
  encadrant_pedagogique  VARCHAR(150) NOT NULL,
  type_stage             ENUM('OBSERVATION','PFA','PFE') NOT NULL,
  theme                  VARCHAR(255) NOT NULL,
  date_debut             DATE         NOT NULL,
  date_fin               DATE         NOT NULL,
  PRIMARY KEY (numero_suivi),
  CONSTRAINT fk_dc_demande
    FOREIGN KEY (numero_suivi) REFERENCES demande (numero_suivi),
  CONSTRAINT ck_dc_dates CHECK (date_fin > date_debut)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Réclamations et journal des actions
-- ---------------------------------------------------------------------

CREATE TABLE reclamation (
  numero            VARCHAR(20)   NOT NULL,
  numero_suivi      VARCHAR(20)   NOT NULL,
  objet             VARCHAR(100)  NOT NULL,
  message           VARCHAR(1000) NOT NULL,
  statut            ENUM('OUVERTE','TRAITEE') NOT NULL DEFAULT 'OUVERTE',
  date_depot        DATETIME      NOT NULL,
  reponse           TEXT          NULL,
  date_reponse      DATETIME      NULL,
  id_agent_reponse  INT           NULL,
  relancee          BOOLEAN       NOT NULL DEFAULT 0,
  email_envoye      BOOLEAN       NOT NULL DEFAULT 0,
  PRIMARY KEY (numero),
  CONSTRAINT fk_reclamation_demande
    FOREIGN KEY (numero_suivi) REFERENCES demande (numero_suivi),
  CONSTRAINT fk_reclamation_agent
    FOREIGN KEY (id_agent_reponse) REFERENCES agent (id_personnel)
) ENGINE=InnoDB;

-- id_personnel NULL = action du système (ex. confirmation d'une demande)
CREATE TABLE journal_action (
  id              BIGINT      NOT NULL AUTO_INCREMENT,
  date_heure      DATETIME    NOT NULL,
  action          ENUM('CONFIRMATION','VALIDATION','REFUS','REPONSE_RECLAMATION','RENVOI_EMAIL',
                       'RELANCE','MODIF_COMPTE','MODIF_MODELE','MODIF_PARAMETRE') NOT NULL,
  objet_concerne  VARCHAR(50) NOT NULL,
  details         TEXT        NOT NULL,
  id_personnel    INT         NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_journal_personnel
    FOREIGN KEY (id_personnel) REFERENCES personnel (id)
) ENGINE=InnoDB;
