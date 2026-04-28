CREATE TABLE users (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(100) NOT NULL,
  email         VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('exec','lead') DEFAULT 'exec',
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE links (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  user_id      INT NOT NULL,
  slug         VARCHAR(20) NOT NULL UNIQUE,
  original_url TEXT NOT NULL,
  label        VARCHAR(150),
  is_active    TINYINT(1) DEFAULT 1,
  created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  INDEX idx_slug (slug)
);

CREATE TABLE clicks (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  link_id       INT NOT NULL,
  visitor_id    VARCHAR(64),
  tid           VARCHAR(32) NOT NULL UNIQUE,
  ip_address    VARCHAR(45),
  city          VARCHAR(100),
  region        VARCHAR(100),
  country       VARCHAR(100),
  device_type   VARCHAR(30),
  browser       VARCHAR(100),
  os            VARCHAR(100),
  screen_res    VARCHAR(20),
  timezone      VARCHAR(60),
  referrer      TEXT,
  user_agent    TEXT,
  is_return     TINYINT(1) DEFAULT 0,
  clicked_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (link_id) REFERENCES links(id),
  INDEX idx_link_id (link_id),
  INDEX idx_visitor (visitor_id),
  INDEX idx_clicked (clicked_at)
);

CREATE TABLE pageviews (
  id                 INT AUTO_INCREMENT PRIMARY KEY,
  tid                VARCHAR(32),
  visitor_id         VARCHAR(64),
  page_url           VARCHAR(500),
  page_title         VARCHAR(300),
  time_spent_seconds INT DEFAULT 0,
  scroll_depth_pct   TINYINT UNSIGNED DEFAULT 0,
  referrer           VARCHAR(500),
  pinged_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_tid        (tid),
  INDEX idx_visitor_pv (visitor_id),
  INDEX idx_pinged     (pinged_at)
);

CREATE TABLE ip_geo_cache (
  ip_address VARCHAR(45) PRIMARY KEY,
  city       VARCHAR(100),
  region     VARCHAR(100),
  country    VARCHAR(100),
  cached_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
