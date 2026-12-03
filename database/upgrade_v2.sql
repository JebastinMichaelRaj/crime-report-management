-- Run AFTER schema.sql. Adds stations, map coordinates, notifications and two-factor login.
USE crime_report_db;
CREATE TABLE stations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  city VARCHAR(80) NOT NULL,
  address VARCHAR(200) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;
INSERT INTO stations(name,city,address) VALUES ('Central Police Station','Main City','Main Road');
ALTER TABLE users
  ADD station_id INT NULL,
  ADD totp_secret VARCHAR(64) NULL,
  ADD totp_enabled TINYINT(1) NOT NULL DEFAULT 0,
  ADD CONSTRAINT fk_user_station FOREIGN KEY (station_id) REFERENCES stations(id) ON DELETE SET NULL;
ALTER TABLE complaints
  ADD station_id INT NULL,
  ADD latitude DECIMAL(9,6) NULL,
  ADD longitude DECIMAL(9,6) NULL,
  ADD CONSTRAINT fk_complaint_station FOREIGN KEY (station_id) REFERENCES stations(id) ON DELETE SET NULL;
UPDATE users SET station_id = 1 WHERE role = 'officer';
UPDATE complaints SET station_id = 1;
CREATE TABLE notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  subject VARCHAR(150) NOT NULL,
  body VARCHAR(500) NOT NULL,
  link VARCHAR(120) NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_user_read (user_id, is_read)
) ENGINE=InnoDB;
