-- Visit Bangladesh database
-- Import order in phpMyAdmin: schema.sql, seed.sql, best_months.sql, admin.sql

CREATE DATABASE IF NOT EXISTS vb_site
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE vb_site;

-- users: everyone who registers (role 'admin' can open the admin panel)
CREATE TABLE users (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL,
  password      VARCHAR(255) NOT NULL,                 -- password_hash() output, never plain text
  role          ENUM('user','admin') NOT NULL DEFAULT 'user',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- destinations: one row per place. status 1 = published, 0 = hidden.
CREATE TABLE destinations (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  slug             VARCHAR(100) NOT NULL,              -- used in URLs: destination.php?slug=sajek
  name             VARCHAR(150) NOT NULL,
  region           VARCHAR(100) NULL,                  -- division, used by the Region filter
  location         VARCHAR(150) NULL,                  -- short place line shown on cards
  subtitle         VARCHAR(200) NULL,
  description      TEXT NULL,
  from_dhaka       VARCHAR(255) NULL,                  -- facts panel: how to get there from Dhaka
  daily_budget_bdt INT UNSIGNED NULL,                  -- facts panel: rough budget per day, in BDT
  permit_note      VARCHAR(255) NULL,                  -- facts panel: permits or warnings
  latitude         DECIMAL(9,6) NULL,                  -- map pin
  longitude        DECIMAL(9,6) NULL,
  featured         TINYINT(1) NOT NULL DEFAULT 0,      -- 1 = shown in the homepage "featured" row
  sort_order       INT NOT NULL DEFAULT 0,             -- lower comes first
  status           TINYINT NOT NULL DEFAULT 1,
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_destinations_slug (slug),
  KEY idx_destinations_status_sort (status, sort_order),
  KEY idx_destinations_region (region)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- destination_images: any number of images per place.
CREATE TABLE destination_images (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  destination_id INT NOT NULL,
  path           VARCHAR(255) NOT NULL,
  alt_text       VARCHAR(200) NULL,
  role           ENUM('cover','gallery','card') NOT NULL DEFAULT 'gallery',
  sort_order     TINYINT UNSIGNED NOT NULL DEFAULT 0,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_dest_image_path (destination_id, path),
  KEY idx_dest_images_lookup (destination_id, role, sort_order),
  CONSTRAINT fk_dest_images_destination FOREIGN KEY (destination_id)
    REFERENCES destinations (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- interests (Beaches, Hills, ...) and which places belong to them.
CREATE TABLE interests (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  slug       VARCHAR(60) NOT NULL,
  name       VARCHAR(80) NOT NULL,
  image      VARCHAR(255) NULL,                        -- tile image on the homepage
  sort_order INT NOT NULL DEFAULT 0,
  UNIQUE KEY uq_interests_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE destination_interests (
  destination_id INT NOT NULL,
  interest_id    INT NOT NULL,
  PRIMARY KEY (destination_id, interest_id),
  KEY idx_dest_interests_interest (interest_id),
  CONSTRAINT fk_di_destination FOREIGN KEY (destination_id) REFERENCES destinations (id) ON DELETE CASCADE,
  CONSTRAINT fk_di_interest    FOREIGN KEY (interest_id)    REFERENCES interests (id)     ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- destination_months: the good months to visit (1 = January ... 12 = December).
CREATE TABLE destination_months (
  destination_id INT NOT NULL,
  month          TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (destination_id, month),
  CONSTRAINT chk_dest_month CHECK (month BETWEEN 1 AND 12),
  CONSTRAINT fk_dm_destination FOREIGN KEY (destination_id) REFERENCES destinations (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- accommodations: hotels, each belongs to exactly one destination.
CREATE TABLE accommodations (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  destination_id  INT NOT NULL,
  name            VARCHAR(150) NOT NULL,
  area            VARCHAR(100) NULL,                   -- e.g. Sreemangal
  description     TEXT NULL,
  price_per_night DECIMAL(10,2) NULL,                  -- in BDT
  image           VARCHAR(255) NULL,
  status          TINYINT NOT NULL DEFAULT 1,          -- 0 = hidden from the planner
  sort_order      INT NOT NULL DEFAULT 0,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_accommodation_dest (id, destination_id),
  UNIQUE KEY uq_accommodation_name (destination_id, name),
  CONSTRAINT fk_accommodations_destination FOREIGN KEY (destination_id)
    REFERENCES destinations (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- trip_plans: one row per trip a user saves.
CREATE TABLE trip_plans (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  user_id          INT NOT NULL,
  title            VARCHAR(150) NULL,
  travel_date      DATE NOT NULL,
  number_of_people SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  notes            TEXT NULL,
  status           ENUM('draft','confirmed','cancelled') NOT NULL DEFAULT 'draft',
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_trip_plans_user (user_id, travel_date),
  CONSTRAINT fk_trip_plans_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE trip_stops (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  trip_id          INT NOT NULL,
  destination_id   INT NOT NULL,
  accommodation_id INT NULL,                           -- optional: the hotel for this stop
  nights           SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  sort_order       SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY uq_trip_stop_destination (trip_id, destination_id),
  KEY idx_trip_stops_destination (destination_id),
  CONSTRAINT fk_trip_stops_trip        FOREIGN KEY (trip_id)        REFERENCES trip_plans (id)   ON DELETE CASCADE,
  CONSTRAINT fk_trip_stops_destination FOREIGN KEY (destination_id) REFERENCES destinations (id),
  -- the hotel must belong to THIS stop's destination (ignored while accommodation_id is NULL)
  CONSTRAINT fk_trip_stops_hotel FOREIGN KEY (accommodation_id, destination_id)
    REFERENCES accommodations (id, destination_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- newsletter_subscribers: emails from the homepage newsletter form.
CREATE TABLE newsletter_subscribers (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  email      VARCHAR(150) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_newsletter_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
