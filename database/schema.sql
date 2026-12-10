-- PropDirect database schema (XAMPP / MariaDB / MySQL)
-- phpMyAdmin > Import  ->  is file ko pehle import karein, phir seed.sql
-- WARNING: ye purani tables DROP karke naye sire se banata hai.

CREATE DATABASE IF NOT EXISTS propdirect CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE propdirect;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS contact_unlocks, project_enquiries, subscribers, payments, subscriptions,
                     appointments, saved_properties, projects, properties, plans, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(80)  NOT NULL,
  email         VARCHAR(150) NOT NULL UNIQUE,
  phone         VARCHAR(15)  NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('user','admin') NOT NULL DEFAULT 'user',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE plans (
  id            VARCHAR(20)  PRIMARY KEY,
  name          VARCHAR(60)  NOT NULL,
  price         INT UNSIGNED NOT NULL,
  days          INT UNSIGNED NOT NULL,
  featured      TINYINT(1)   NOT NULL DEFAULT 0,
  contact_limit INT UNSIGNED NULL,
  visit_limit   INT UNSIGNED NULL,
  perks         TEXT NOT NULL,
  is_active     TINYINT(1)   NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE properties (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title               VARCHAR(160) NOT NULL,
  purpose             ENUM('Buy','Rent','Commercial') NOT NULL,
  type                VARCHAR(40)  NOT NULL,
  city                VARCHAR(60)  NOT NULL,
  locality            VARCHAR(100) NOT NULL,
  address             VARCHAR(255) NOT NULL,
  price               BIGINT UNSIGNED NOT NULL,
  price_per_sqft      INT UNSIGNED NOT NULL DEFAULT 0,
  bedrooms            TINYINT UNSIGNED NOT NULL DEFAULT 0,
  bathrooms           TINYINT UNSIGNED NOT NULL DEFAULT 0,
  area                INT UNSIGNED NOT NULL,
  hue                 SMALLINT UNSIGNED NOT NULL DEFAULT 200,
  status              ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  is_verified         TINYINT(1) NOT NULL DEFAULT 0,
  is_exclusive        TINYINT(1) NOT NULL DEFAULT 0,
  rera_approved       TINYINT(1) NOT NULL DEFAULT 0,
  construction_status VARCHAR(40) NOT NULL DEFAULT 'Ready to Move',
  amenities           TEXT NOT NULL,
  description         TEXT NOT NULL,
  owner_name          VARCHAR(80)  NOT NULL,
  owner_phone         VARCHAR(20)  NOT NULL,
  owner_email         VARCHAR(150) NOT NULL,
  image_url           VARCHAR(500) NULL,
  posted_by           INT UNSIGNED NULL,
  created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_city (city),
  INDEX idx_purpose_status (purpose, status),
  CONSTRAINT fk_prop_user FOREIGN KEY (posted_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE saved_properties (
  user_id     INT UNSIGNED NOT NULL,
  property_id INT UNSIGNED NOT NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, property_id),
  FOREIGN KEY (user_id)     REFERENCES users(id)      ON DELETE CASCADE,
  FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE appointments (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code        VARCHAR(20)  NOT NULL UNIQUE,
  property_id INT UNSIGNED NOT NULL,
  user_id     INT UNSIGNED NULL,
  name        VARCHAR(80)  NOT NULL,
  mobile      VARCHAR(20)  NOT NULL,
  visit_date  DATE         NOT NULL,
  visit_time  VARCHAR(20)  NOT NULL,
  visitors    TINYINT UNSIGNED NOT NULL DEFAULT 1,
  status      ENUM('Pending','Confirmed','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_user (user_id),
  FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)     REFERENCES users(id)      ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE payments (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  txn_id      VARCHAR(30)  NOT NULL UNIQUE,
  user_id     INT UNSIGNED NOT NULL,
  plan_id     VARCHAR(20)  NOT NULL,
  base_amount INT UNSIGNED NOT NULL,
  gst_amount  INT UNSIGNED NOT NULL,
  total       INT UNSIGNED NOT NULL,
  method      ENUM('card','upi','netbanking') NOT NULL,
  reference   VARCHAR(80) NULL,
  status      ENUM('Success','Failed') NOT NULL DEFAULT 'Success',
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (plan_id) REFERENCES plans(id)
) ENGINE=InnoDB;

CREATE TABLE subscriptions (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  plan_id    VARCHAR(20)  NOT NULL,
  payment_id INT UNSIGNED NULL,
  starts_at  DATETIME NOT NULL,
  expires_at DATE     NOT NULL,
  INDEX idx_user_exp (user_id, expires_at),
  FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
  FOREIGN KEY (plan_id)    REFERENCES plans(id),
  FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE contact_unlocks (
  user_id         INT UNSIGNED NOT NULL,
  property_id     INT UNSIGNED NOT NULL,
  subscription_id INT UNSIGNED NULL,
  unlocked_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, property_id),
  FOREIGN KEY (user_id)         REFERENCES users(id)         ON DELETE CASCADE,
  FOREIGN KEY (property_id)     REFERENCES properties(id)    ON DELETE CASCADE,
  FOREIGN KEY (subscription_id) REFERENCES subscriptions(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE projects (
  id         VARCHAR(10)  PRIMARY KEY,
  name       VARCHAR(120) NOT NULL,
  developer  VARCHAR(100) NOT NULL,
  city       VARCHAR(60)  NOT NULL,
  locality   VARCHAR(100) NOT NULL,
  price_from BIGINT UNSIGNED NOT NULL,
  config     VARCHAR(40)  NOT NULL,
  status     VARCHAR(40)  NOT NULL,
  possession VARCHAR(30)  NOT NULL,
  hue        SMALLINT UNSIGNED NOT NULL DEFAULT 200,
  rera       VARCHAR(60)  NOT NULL
) ENGINE=InnoDB;

CREATE TABLE project_enquiries (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id VARCHAR(10) NOT NULL,
  user_id    INT UNSIGNED NULL,
  name       VARCHAR(80) NOT NULL,
  phone      VARCHAR(20) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE subscribers (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email      VARCHAR(150) NOT NULL UNIQUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
