-- ============================================================
--  VINTY — base de données (compatible avec ton code existant)
--  À exécuter dans phpMyAdmin > onglet SQL
-- ============================================================
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS Vinty CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE Vinty;

-- ---------- UTILISATEURS (remplis par login.php) ----------
CREATE TABLE IF NOT EXISTS users (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  firstname   VARCHAR(80)  NOT NULL,
  lastname    VARCHAR(80)  NOT NULL,
  address     VARCHAR(255) NOT NULL DEFAULT '',
  email       VARCHAR(150) NOT NULL UNIQUE,
  phone       VARCHAR(30)  NOT NULL DEFAULT '',
  hide_phone  TINYINT(1)   NOT NULL DEFAULT 0,
  avatar      VARCHAR(255) NULL,
  id_front    VARCHAR(255) NULL,
  id_back     VARCHAR(255) NULL,
  lang        CHAR(2)      NOT NULL DEFAULT 'fr',
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- CATÉGORIES (parent_id NULL = catégorie principale) ----------
CREATE TABLE IF NOT EXISTS categories (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  nom       VARCHAR(80) NOT NULL,
  parent_id INT NULL,
  FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- ANNONCES ----------
CREATE TABLE IF NOT EXISTS annonces (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  user_id       INT NOT NULL,
  categorie_id  INT NOT NULL,
  titre         VARCHAR(150) NOT NULL,
  description   TEXT,
  prix          DECIMAL(10,2) NOT NULL,
  ville         VARCHAR(80)  NOT NULL DEFAULT '',
  image         VARCHAR(255) NULL,
  etat          VARCHAR(30)  NOT NULL DEFAULT 'Bon état',
  type_annonce  VARCHAR(10)  NOT NULL DEFAULT 'occasion',   -- 'neuf' ou 'occasion'
  statut        VARCHAR(20)  NOT NULL DEFAULT 'Publiée',
  livraison     TINYINT(1)   NOT NULL DEFAULT 0,             -- 1 = le vendeur propose la livraison
  frais_livraison DECIMAL(8,2) NOT NULL DEFAULT 0,           -- 0 = livraison gratuite
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id)      REFERENCES users(id)      ON DELETE CASCADE,
  FOREIGN KEY (categorie_id) REFERENCES categories(id)
) ENGINE=InnoDB;

-- ---------- FAVORIS / ENREGISTRÉES ----------
CREATE TABLE IF NOT EXISTS favoris (
  user_id    INT NOT NULL,
  annonce_id INT NOT NULL,
  type       VARCHAR(12) NOT NULL DEFAULT 'favori',          -- 'favori' ou 'enregistree'
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, annonce_id, type),
  FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
  FOREIGN KEY (annonce_id) REFERENCES annonces(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- MESSAGERIE : conversations entre 2 utilisateurs (user1_id < user2_id) ----------
CREATE TABLE IF NOT EXISTS conversations (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user1_id   INT NOT NULL,
  user2_id   INT NOT NULL,
  annonce_id INT NULL,
  last_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY pair (user1_id, user2_id),
  FOREIGN KEY (user1_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (user2_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS messages (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  conversation_id INT NOT NULL,
  sender_id       INT NOT NULL,
  type            VARCHAR(10) NOT NULL DEFAULT 'text',     -- text | image | audio | call
  body            TEXT,
  file            VARCHAR(255) NULL,
  edited          TINYINT(1) NOT NULL DEFAULT 0,
  read_at         TIMESTAMP NULL,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (conversation_id, id),
  FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
  FOREIGN KEY (sender_id)       REFERENCES users(id)         ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS blocages (
  user_id    INT NOT NULL,
  blocked_id INT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, blocked_id),
  FOREIGN KEY (user_id)    REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (blocked_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- SIGNALEMENTS (rapport sur un utilisateur) ----------
CREATE TABLE IF NOT EXISTS signalements (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  reporter_id INT NOT NULL,
  reported_id INT NOT NULL,
  motif       VARCHAR(40)  NOT NULL,
  details     TEXT,
  statut      VARCHAR(20)  NOT NULL DEFAULT 'Nouveau',      -- Nouveau | Traité
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (reported_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- APPELS VOCAUX (signalisation WebRTC) ----------
CREATE TABLE IF NOT EXISTS calls (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  conversation_id INT NOT NULL,
  caller_id       INT NOT NULL,
  callee_id       INT NOT NULL,
  status          VARCHAR(12) NOT NULL DEFAULT 'ringing',   -- ringing | active | ended | declined | missed
  offer           MEDIUMTEXT,
  answer          MEDIUMTEXT,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  answered_at     TIMESTAMP NULL,
  ping_at         TIMESTAMP NULL,
  ended_at        TIMESTAMP NULL,
  INDEX (callee_id, status),
  FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS call_ice (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  call_id   INT NOT NULL,
  from_user INT NOT NULL,
  candidate TEXT NOT NULL,
  FOREIGN KEY (call_id) REFERENCES calls(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- COMMANDES + LIVRAISON (une commande par vendeur) ----------
CREATE TABLE IF NOT EXISTS commandes (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  acheteur_id   INT NOT NULL,
  vendeur_id    INT NOT NULL,
  mode          VARCHAR(10)  NOT NULL DEFAULT 'livraison',  -- livraison | retrait
  nom           VARCHAR(160) NOT NULL,
  telephone     VARCHAR(30)  NOT NULL,
  adresse       VARCHAR(255) NOT NULL DEFAULT '',
  ville         VARCHAR(80)  NOT NULL DEFAULT '',
  note          VARCHAR(255) NOT NULL DEFAULT '',
  sous_total    DECIMAL(10,2) NOT NULL,
  frais         DECIMAL(8,2)  NOT NULL DEFAULT 0,
  total         DECIMAL(10,2) NOT NULL,
  statut        VARCHAR(20)  NOT NULL DEFAULT 'En attente', -- En attente | Confirmée | Expédiée | Livrée | Annulée
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (acheteur_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (vendeur_id)  REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS commande_articles (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  commande_id INT NOT NULL,
  annonce_id  INT NULL,
  titre       VARCHAR(150) NOT NULL,
  prix        DECIMAL(10,2) NOT NULL,
  qty         INT NOT NULL DEFAULT 1,
  image       VARCHAR(255) NULL,
  FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE
) ENGINE=InnoDB;
