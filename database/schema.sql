CREATE DATABASE IF NOT EXISTS memodeck
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE memodeck;


CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(100) NOT NULL,
  email         VARCHAR(255) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('student','teacher','admin') NOT NULL DEFAULT 'student',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE decks (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  owner_id    INT UNSIGNED NOT NULL,
  title       VARCHAR(150) NOT NULL,
  course      VARCHAR(100) NOT NULL,
  description TEXT,
  is_public   BOOLEAN NOT NULL DEFAULT FALSE,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_decks_owner (owner_id)
) ENGINE=InnoDB;

CREATE TABLE cards (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  deck_id    INT UNSIGNED NOT NULL,
  front      VARCHAR(500) NOT NULL,
  back       VARCHAR(500) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (deck_id) REFERENCES decks(id) ON DELETE CASCADE,
  INDEX idx_cards_deck (deck_id)
) ENGINE=InnoDB;

CREATE TABLE user_decks (
  user_id  INT UNSIGNED NOT NULL,
  deck_id  INT UNSIGNED NOT NULL,
  added_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, deck_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (deck_id) REFERENCES decks(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE user_cards (
  user_id          INT UNSIGNED NOT NULL,
  card_id          INT UNSIGNED NOT NULL,
  repetitions      INT NOT NULL DEFAULT 0,
  interval_days    INT NOT NULL DEFAULT 0,
  ease_factor      DECIMAL(4,2) NOT NULL DEFAULT 2.50,
  due_date         DATE NOT NULL,
  last_reviewed_at DATETIME NULL,
  PRIMARY KEY (user_id, card_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (card_id) REFERENCES cards(id) ON DELETE CASCADE,
  INDEX idx_user_due (user_id, due_date)
) ENGINE=InnoDB;

CREATE TABLE review_log (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  card_id     INT UNSIGNED NULL,
  rating      TINYINT NOT NULL,
  reviewed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (card_id) REFERENCES cards(id) ON DELETE SET NULL,
  INDEX idx_log_user_date (user_id, reviewed_at),
  INDEX idx_log_card (card_id)
) ENGINE=InnoDB;

-- Password reset links. Only the SHA-256 hash of each token is stored.
CREATE TABLE IF NOT EXISTS password_resets (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  token_hash  CHAR(64) NOT NULL UNIQUE,
  created_at  DATETIME NOT NULL,
  expires_at  DATETIME NOT NULL,
  used_at     DATETIME NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_resets_user_created (user_id, created_at)
) ENGINE=InnoDB;