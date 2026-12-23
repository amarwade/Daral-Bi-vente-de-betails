-- Daral bi : structure de la base (MySQL 8 / MariaDB 10.4+)
-- Chargée par install.php ; on peut aussi l'importer à la main dans une base vide.

SET NAMES utf8mb4;

CREATE TABLE categories (
    id  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE races (
    id  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE regions (
    id  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE utilisateurs (
    id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom                VARCHAR(100) NOT NULL,
    email              VARCHAR(190) NOT NULL UNIQUE,
    telephone          VARCHAR(20)  NOT NULL,
    mot_de_passe       VARCHAR(255) NOT NULL,
    type_compte        ENUM('client', 'vendeur') NOT NULL DEFAULT 'client',
    -- Profil vendeur : rempli depuis « Devenir vendeur »
    nom_entreprise     VARCHAR(120) NULL,
    adresse_entreprise VARCHAR(255) NULL,
    numero_ninea       VARCHAR(30)  NULL,
    vendeur_verifie    TINYINT(1)   NOT NULL DEFAULT 0,
    -- Réinitialisation du mot de passe : on ne garde que l'empreinte du jeton
    reset_empreinte    CHAR(64)     NULL,
    reset_expiration   DATETIME     NULL,
    date_inscription   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE annonces (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT UNSIGNED NOT NULL,
    titre          VARCHAR(120) NOT NULL,
    description    TEXT         NOT NULL,
    prix           INT UNSIGNED NOT NULL,
    poids          SMALLINT UNSIGNED NULL,        -- en kg
    age            SMALLINT UNSIGNED NULL,        -- en mois
    image          VARCHAR(100) NULL,             -- nom de fichier dans uploads/annonces/
    categorie_id   INT UNSIGNED NOT NULL,
    race_id        INT UNSIGNED NULL,
    region_id      INT UNSIGNED NOT NULL,
    statut         ENUM('disponible', 'reservee', 'vendue') NOT NULL DEFAULT 'disponible',
    date_creation  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_annonces_statut (statut, date_creation),
    CONSTRAINT fk_annonces_vendeur   FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id) ON DELETE CASCADE,
    CONSTRAINT fk_annonces_categorie FOREIGN KEY (categorie_id)   REFERENCES categories (id),
    CONSTRAINT fk_annonces_race      FOREIGN KEY (race_id)        REFERENCES races (id) ON DELETE SET NULL,
    CONSTRAINT fk_annonces_region    FOREIGN KEY (region_id)      REFERENCES regions (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE favoris (
    utilisateur_id INT UNSIGNED NOT NULL,
    annonce_id     INT UNSIGNED NOT NULL,
    date_ajout     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (utilisateur_id, annonce_id),
    CONSTRAINT fk_favoris_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id) ON DELETE CASCADE,
    CONSTRAINT fk_favoris_annonce     FOREIGN KEY (annonce_id)     REFERENCES annonces (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vues_annonces (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    annonce_id INT UNSIGNED NOT NULL,
    date_vue   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_vues_annonce FOREIGN KEY (annonce_id) REFERENCES annonces (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Une commande porte sur une seule bête : l'annonce passe « réservée » tant qu'elle est en cours.
CREATE TABLE commandes (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    annonce_id     INT UNSIGNED NOT NULL,
    acheteur_id    INT UNSIGNED NOT NULL,
    montant        INT UNSIGNED NOT NULL,
    mode_paiement  ENUM('wave', 'orange_money', 'livraison') NOT NULL,
    adresse        VARCHAR(255) NOT NULL,
    telephone      VARCHAR(20)  NOT NULL,
    statut         ENUM('en_attente', 'confirmee', 'en_livraison', 'livree', 'annulee') NOT NULL DEFAULT 'en_attente',
    date_commande  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_commandes_statut (statut),
    CONSTRAINT fk_commandes_annonce  FOREIGN KEY (annonce_id)  REFERENCES annonces (id) ON DELETE CASCADE,
    CONSTRAINT fk_commandes_acheteur FOREIGN KEY (acheteur_id) REFERENCES utilisateurs (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE contacts (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom        VARCHAR(100) NOT NULL,
    email      VARCHAR(190) NOT NULL,
    sujet      VARCHAR(150) NOT NULL,
    message    TEXT NOT NULL,
    lu         TINYINT(1) NOT NULL DEFAULT 0,
    date_envoi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE administrateurs (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    identifiant  VARCHAR(60)  NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tentatives_connexion (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cle            CHAR(64) NOT NULL,
    date_tentative DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tentatives (cle, date_tentative)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Données de référence
INSERT INTO categories (nom) VALUES ('Moutons'), ('Chèvres'), ('Bovins');
INSERT INTO races (nom) VALUES ('Ladoum'), ('Bali-Bali'), ('Touabir'), ('Peul-peul'), ('Djallonké'), ('Zébu Gobra'), ('Chèvre du Sahel');
INSERT INTO regions (nom) VALUES ('Dakar'), ('Thiès'), ('Diourbel'), ('Kaolack'), ('Saint-Louis'), ('Louga'), ('Fatick'), ('Kolda'), ('Tambacounda'), ('Ziguinchor');
