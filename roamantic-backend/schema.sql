-- ============================================================
--  ROAMANTIC — Complete Database Schema
--  Run this file once in phpMyAdmin to create all tables.
--  InfinityFree: paste into SQL tab, click Go.
-- ============================================================

CREATE DATABASE IF NOT EXISTS roamantic CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE roamantic;

-- ── USERS ────────────────────────────────────────────────────
CREATE TABLE users (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name           VARCHAR(80)  NOT NULL,
  email          VARCHAR(180) NOT NULL UNIQUE,
  password_hash  VARCHAR(255) NOT NULL,
  avatar_color   VARCHAR(7)   DEFAULT '#C4622D',
  couple_id      INT UNSIGNED DEFAULT NULL,
  is_premium     TINYINT(1)   NOT NULL DEFAULT 0,
  premium_expires DATETIME    NULL,
  premium_plan   VARCHAR(20)  NULL,
  created_at     TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  updated_at     TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ── COUPLES ──────────────────────────────────────────────────
CREATE TABLE couples (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user1_id     INT UNSIGNED NOT NULL,
  user2_id     INT UNSIGNED DEFAULT NULL,
  couple_name  VARCHAR(180) DEFAULT NULL,
  link_code    VARCHAR(10)  NOT NULL UNIQUE,
  anniversary  DATE         DEFAULT NULL,
  created_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user1_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (user2_id) REFERENCES users(id) ON DELETE SET NULL
);

ALTER TABLE users ADD CONSTRAINT fk_couple FOREIGN KEY (couple_id) REFERENCES couples(id) ON DELETE SET NULL;

-- ── SESSIONS ─────────────────────────────────────────────────
CREATE TABLE sessions (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  token      VARCHAR(128) NOT NULL UNIQUE,
  expires_at DATETIME     NOT NULL,
  created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE INDEX idx_token   ON sessions(token);
CREATE INDEX idx_expires ON sessions(expires_at);

-- ── TRIPS ────────────────────────────────────────────────────
CREATE TABLE trips (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  couple_id    INT UNSIGNED NOT NULL,
  created_by   INT UNSIGNED NOT NULL,
  title        VARCHAR(200) NOT NULL,
  destination  VARCHAR(200) DEFAULT NULL,
  start_date   DATE         DEFAULT NULL,
  end_date     DATE         DEFAULT NULL,
  status       ENUM('planning','upcoming','ongoing','completed') DEFAULT 'planning',
  cover_color  VARCHAR(7)   DEFAULT '#C4622D',
  notes        TEXT         DEFAULT NULL,
  budget_total DECIMAL(10,2) DEFAULT 0,
  created_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (couple_id)  REFERENCES couples(id) ON DELETE CASCADE,
  FOREIGN KEY (created_by) REFERENCES users(id)
);

-- ── ITINERARY ITEMS ──────────────────────────────────────────
CREATE TABLE itinerary_items (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  trip_id   INT UNSIGNED NOT NULL,
  day       TINYINT UNSIGNED DEFAULT 1,
  time      VARCHAR(20)  DEFAULT NULL,
  title     VARCHAR(200) NOT NULL,
  notes     VARCHAR(500) DEFAULT NULL,
  sort_order SMALLINT    DEFAULT 0,
  created_at TIMESTAMP   DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (trip_id) REFERENCES trips(id) ON DELETE CASCADE
);

-- ── PACKING ITEMS ────────────────────────────────────────────
CREATE TABLE packing_items (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  trip_id   INT UNSIGNED NOT NULL,
  name      VARCHAR(200) NOT NULL,
  packed    TINYINT(1)   DEFAULT 0,
  added_by  INT UNSIGNED DEFAULT NULL,
  created_at TIMESTAMP   DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (trip_id)  REFERENCES trips(id) ON DELETE CASCADE,
  FOREIGN KEY (added_by) REFERENCES users(id) ON DELETE SET NULL
);

-- ── BUDGET ITEMS ─────────────────────────────────────────────
CREATE TABLE budget_items (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  trip_id   INT UNSIGNED NOT NULL,
  label     VARCHAR(200) NOT NULL,
  amount    DECIMAL(10,2) NOT NULL DEFAULT 0,
  paid_by   INT UNSIGNED DEFAULT NULL,
  created_at TIMESTAMP   DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (trip_id) REFERENCES trips(id) ON DELETE CASCADE,
  FOREIGN KEY (paid_by) REFERENCES users(id) ON DELETE SET NULL
);

-- ── SURPRISES ────────────────────────────────────────────────
CREATE TABLE surprises (
  id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  couple_id          INT UNSIGNED NOT NULL,
  created_by         INT UNSIGNED NOT NULL,
  recipient_id       INT UNSIGNED NOT NULL,
  title              VARCHAR(200) NOT NULL,
  description        TEXT         DEFAULT NULL,
  reveal_date        DATE         DEFAULT NULL,
  status             ENUM('draft','active','revealed','completed','archived') DEFAULT 'active',
  revealed_at        DATETIME     DEFAULT NULL,
  completed_at       DATETIME     DEFAULT NULL,
  recipient_reaction VARCHAR(300) DEFAULT NULL,
  created_at         TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (couple_id)    REFERENCES couples(id) ON DELETE CASCADE,
  FOREIGN KEY (created_by)   REFERENCES users(id),
  FOREIGN KEY (recipient_id) REFERENCES users(id)
);

-- ── SURPRISE CLUES ───────────────────────────────────────────
CREATE TABLE surprise_clues (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  surprise_id INT UNSIGNED NOT NULL,
  clue_text   VARCHAR(500) NOT NULL,
  sort_order  TINYINT UNSIGNED DEFAULT 0,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (surprise_id) REFERENCES surprises(id) ON DELETE CASCADE
);

-- ── JOURNAL ENTRIES ──────────────────────────────────────────
CREATE TABLE journal_entries (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  couple_id   INT UNSIGNED NOT NULL,
  author_id   INT UNSIGNED NOT NULL,
  trip_id     INT UNSIGNED DEFAULT NULL,
  title       VARCHAR(200) NOT NULL,
  body        TEXT         DEFAULT NULL,
  mood        VARCHAR(30)  DEFAULT NULL,
  location    VARCHAR(200) DEFAULT NULL,
  entry_date  DATE         DEFAULT NULL,
  photo_count TINYINT UNSIGNED DEFAULT 0,
  created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (couple_id) REFERENCES couples(id) ON DELETE CASCADE,
  FOREIGN KEY (author_id) REFERENCES users(id),
  FOREIGN KEY (trip_id)   REFERENCES trips(id) ON DELETE SET NULL
);

-- ── JOURNAL PHOTOS ───────────────────────────────────────────
CREATE TABLE journal_photos (
  id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  entry_id INT UNSIGNED NOT NULL,
  file_path VARCHAR(500) NOT NULL,
  caption   VARCHAR(200) DEFAULT NULL,
  created_at TIMESTAMP   DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (entry_id) REFERENCES journal_entries(id) ON DELETE CASCADE
);

-- ── MILESTONES ───────────────────────────────────────────────
CREATE TABLE milestones (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  couple_id  INT UNSIGNED NOT NULL,
  title      VARCHAR(200) NOT NULL,
  icon       VARCHAR(20)  DEFAULT 'heart',
  date       DATE         NOT NULL,
  notes      VARCHAR(500) DEFAULT NULL,
  created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (couple_id) REFERENCES couples(id) ON DELETE CASCADE
);

-- ── WANDER PROMPTS ───────────────────────────────────────────
CREATE TABLE wander_prompts (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  question    VARCHAR(400) NOT NULL,
  week_number TINYINT UNSIGNED DEFAULT NULL,
  prompt_type ENUM('wander','challenge') DEFAULT 'wander',
  category    VARCHAR(50)  DEFAULT NULL,
  is_active   TINYINT(1)   DEFAULT 1,
  created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- ── WANDER ANSWERS ───────────────────────────────────────────
CREATE TABLE wander_answers (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  prompt_id INT UNSIGNED NOT NULL,
  user_id   INT UNSIGNED NOT NULL,
  couple_id INT UNSIGNED NOT NULL,
  week_key  VARCHAR(10)  NOT NULL,
  answer    VARCHAR(500) NOT NULL,
  created_at TIMESTAMP   DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY unique_answer (prompt_id, user_id, week_key),
  FOREIGN KEY (prompt_id) REFERENCES wander_prompts(id),
  FOREIGN KEY (user_id)   REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (couple_id) REFERENCES couples(id) ON DELETE CASCADE
);

-- ── SAVED IDEAS ──────────────────────────────────────────────
CREATE TABLE saved_ideas (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  couple_id  INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NOT NULL,
  title      VARCHAR(200) NOT NULL,
  category   VARCHAR(50)  DEFAULT NULL,
  notes      VARCHAR(500) DEFAULT NULL,
  source     VARCHAR(100) DEFAULT NULL,
  created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (couple_id) REFERENCES couples(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)   REFERENCES users(id) ON DELETE CASCADE
);

-- ── RATE LIMITS ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS rate_limits (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  key_str    VARCHAR(200) NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  INDEX idx_key (key_str),
  INDEX idx_time (created_at)
);

-- ── COUPLE PREFERENCES ───────────────────────────────────────
CREATE TABLE couple_preferences (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  couple_id        INT UNSIGNED NOT NULL UNIQUE,
  anniversary_date DATE         DEFAULT NULL,
  partner_nickname VARCHAR(80)  DEFAULT NULL,
  date_preferences JSON         DEFAULT NULL,
  privacy_ideas    TINYINT(1)   DEFAULT 1,
  privacy_drafts   TINYINT(1)   DEFAULT 0,
  created_at       TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  updated_at       TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (couple_id) REFERENCES couples(id) ON DELETE CASCADE
);

-- ── VENDORS ──────────────────────────────────────────────────
CREATE TABLE vendors (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(200)  NOT NULL,
  slug          VARCHAR(100)  NOT NULL UNIQUE,
  category      ENUM('stays','experiences','dining','gifts','events') NOT NULL,
  date_types    VARCHAR(100)  DEFAULT 'romantic',
  location      VARCHAR(200)  DEFAULT NULL,
  city          VARCHAR(100)  DEFAULT 'Nairobi',
  description   TEXT          DEFAULT NULL,
  short_desc    VARCHAR(300)  DEFAULT NULL,
  price_display VARCHAR(80)   DEFAULT NULL,
  phone         VARCHAR(30)   DEFAULT NULL,
  email         VARCHAR(180)  DEFAULT NULL,
  website       VARCHAR(300)  DEFAULT NULL,
  instagram     VARCHAR(100)  DEFAULT NULL,
  is_featured   TINYINT(1)    DEFAULT 0,
  is_active     TINYINT(1)    DEFAULT 1,
  listing_tier  ENUM('basic','featured','top') DEFAULT 'basic',
  commission_pct TINYINT UNSIGNED DEFAULT 0,
  sort_order    SMALLINT      DEFAULT 0,
  created_at    TIMESTAMP     DEFAULT CURRENT_TIMESTAMP
);

-- ── EVENTS ───────────────────────────────────────────────────
CREATE TABLE events (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title        VARCHAR(200) NOT NULL,
  description  TEXT         DEFAULT NULL,
  location     VARCHAR(200) DEFAULT NULL,
  city         VARCHAR(100) DEFAULT 'Nairobi',
  event_date   DATETIME     NOT NULL,
  price_display VARCHAR(80) DEFAULT NULL,
  ticket_url   VARCHAR(300) DEFAULT NULL,
  is_featured  TINYINT(1)   DEFAULT 0,
  is_active    TINYINT(1)   DEFAULT 1,
  created_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- ── PROPOSALS ────────────────────────────────────────────────
CREATE TABLE proposals (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  creator_id   INT UNSIGNED NOT NULL,
  share_code   VARCHAR(20)  NOT NULL UNIQUE,
  sender_name  VARCHAR(80)  NOT NULL,
  receiver_name VARCHAR(80) NOT NULL,
  message      TEXT         DEFAULT NULL,
  status       ENUM('pending','accepted','declined') DEFAULT 'pending',
  accepted_at  DATETIME     DEFAULT NULL,
  created_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (creator_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── SEED: WANDER PROMPTS ─────────────────────────────────────
INSERT INTO wander_prompts (question, week_number, prompt_type, category) VALUES
  ('If we could wake up anywhere tomorrow, where would it be?', 1, 'wander', NULL),
  ('What is the one trip we keep talking about but have not booked yet?', 2, 'wander', NULL),
  ('Which city do you think we would love to live in for a month?', 3, 'wander', NULL),
  ('What kind of adventure do you want us to try this year?', 4, 'wander', NULL),
  ('If money was no issue, what would our perfect holiday look like?', 5, 'wander', NULL),
  ('Which of our past trips do you think about most often?', 6, 'wander', NULL),
  ('Cook a new cuisine together', 1, 'challenge', 'Home'),
  ('Recreate your first date', 2, 'challenge', 'Romantic'),
  ('One hour, no phones — just you two', 3, 'challenge', 'Connection'),
  ('Plan a trip you will actually take this year', 4, 'challenge', 'Adventure'),
  ('Write each other a handwritten letter', 5, 'challenge', 'Romantic'),
  ('Watch a sunrise or sunset together', 6, 'challenge', 'Outdoor');

-- ── SEED: VENDORS ────────────────────────────────────────────
INSERT INTO vendors (name, slug, category, date_types, location, city, short_desc, price_display, is_featured, listing_tier, commission_pct) VALUES
  ('Nairobi Rooftop Dinner', 'rooftop-dinner', 'dining', 'romantic,luxury', 'Westlands', 'Nairobi', 'Candlelit private table for two under Nairobi city lights', 'From KES 8,500 for two', 1, 'top', 12),
  ('The Talisman Restaurant', 'talisman', 'dining', 'romantic,luxury', 'Karen', 'Nairobi', 'Celebrated fine dining in a garden setting', 'From KES 6,000 for two', 0, 'featured', 10),
  ('Ole Sereni Hotel', 'olesereni', 'stays', 'romantic,luxury', 'Nairobi National Park border', 'Nairobi', 'Wake up to giraffes and city views from your balcony', 'From KES 28,000/night', 0, 'featured', 10),
  ('Sawela Lodge', 'naivasha-lodge', 'stays', 'romantic,adventure', 'Lake Naivasha', 'Naivasha', 'Lakeside lodge with hippos at your doorstep', 'From KES 16,800/night', 0, 'basic', 10),
  ('Ngong House', 'ngong-hills', 'stays', 'romantic,luxury', 'Ngong Hills', 'Ngong', 'Treehouse suites with panoramic Rift Valley views', 'From KES 32,000/night', 0, 'featured', 10),
  ('Karen Blixen Spa', 'spa-karen', 'experiences', 'romantic,luxury', 'Karen', 'Nairobi', '90-minute couples ritual with aromatherapy and massage', 'From KES 7,200 · 90 mins', 0, 'basic', 12),
  ('Private Couple Safari', 'safari', 'experiences', 'adventure,luxury', 'Maasai Mara', 'Mara', 'Private vehicle, private guide, private camp', 'From KES 68,000 · 2 nights', 0, 'featured', 10),
  ('Balloon Safaris Kenya', 'balloon', 'experiences', 'adventure,luxury', 'Maasai Mara', 'Mara', 'Float over the savanna at dawn in a private basket', 'KES 22,000 per person', 0, 'featured', 12),
  ('Wine Tasting Studio', 'wine', 'dining', 'romantic', 'Westlands', 'Nairobi', 'Guided wine tasting for two with cheese board and music', 'From KES 4,800 for two', 0, 'basic', 0),
  ('Blooms & Co.', 'blooms', 'gifts', 'romantic', 'Kilimani', 'Nairobi', 'Handcrafted romantic arrangements delivered same day', 'From KES 2,800', 0, 'basic', 0),
  ('Memory Prints KE', 'prints', 'gifts', 'romantic', 'CBD', 'Nairobi', 'Photo books, canvas prints and custom keepsakes from your trips', 'From KES 3,600', 0, 'basic', 0);

-- ── SEED: EVENTS ─────────────────────────────────────────────
INSERT INTO events (title, location, city, event_date, price_display, is_featured, is_active) VALUES
  ('Jazz & Wine Evening', 'Mercury Bar, Westlands', 'Nairobi', DATE_ADD(NOW(), INTERVAL 7 DAY), 'KES 2,400 · Entry for two', 1, 1),
  ('Rooftop Cinema Night', 'The Hub, Karen', 'Nairobi', DATE_ADD(NOW(), INTERVAL 14 DAY), 'KES 1,600 · Tickets for two', 0, 1),
  ('Couples Yoga at Sunrise', 'Karura Forest', 'Nairobi', DATE_ADD(NOW(), INTERVAL 21 DAY), 'KES 1,200 per person', 0, 1);
