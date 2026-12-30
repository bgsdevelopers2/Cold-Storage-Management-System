-- Cold Storage Management System - Cloudflare D1 (SQLite) Schema
-- Note: Do not wrap with BEGIN TRANSACTION / COMMIT; Cloudflare D1 manages transactions automatically.

CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  firstname TEXT NOT NULL,
  middlename TEXT DEFAULT NULL,
  lastname TEXT NOT NULL,
  username TEXT NOT NULL UNIQUE,
  password TEXT NOT NULL,
  avatar TEXT DEFAULT NULL,
  last_login TEXT DEFAULT NULL,
  type INTEGER NOT NULL DEFAULT 2 CHECK (type IN (1, 2)),
  status INTEGER NOT NULL DEFAULT 1 CHECK (status IN (0, 1)),
  date_added TEXT NOT NULL DEFAULT (datetime('now')),
  date_updated TEXT DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS system_info (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  meta_field TEXT NOT NULL UNIQUE,
  meta_value TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS storage_list (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL UNIQUE,
  cost REAL NOT NULL DEFAULT 0 CHECK (cost >= 0),
  description TEXT NOT NULL,
  thumbnail_path TEXT DEFAULT NULL,
  status INTEGER NOT NULL DEFAULT 1 CHECK (status IN (0, 1)),
  date_created TEXT NOT NULL DEFAULT (datetime('now')),
  date_updated TEXT DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS booking_list (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  book_code TEXT NOT NULL UNIQUE,
  client_name TEXT NOT NULL,
  storage_id INTEGER NOT NULL,
  amount REAL NOT NULL DEFAULT 0 CHECK (amount >= 0),
  date_from TEXT NOT NULL,
  date_to TEXT NOT NULL,
  status INTEGER NOT NULL DEFAULT 0 CHECK (status IN (0, 1, 2)),
  date_created TEXT NOT NULL DEFAULT (datetime('now')),
  date_updated TEXT DEFAULT NULL,
  CHECK (date_to > date_from),
  FOREIGN KEY (storage_id) REFERENCES storage_list(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS booking_details (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  booking_id INTEGER NOT NULL,
  meta_field TEXT NOT NULL,
  meta_value TEXT NOT NULL,
  FOREIGN KEY (booking_id) REFERENCES booking_list(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS message_list (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  fullname TEXT NOT NULL,
  contact TEXT NOT NULL,
  email TEXT NOT NULL,
  message TEXT NOT NULL,
  status INTEGER NOT NULL DEFAULT 0 CHECK (status IN (0, 1)),
  date_created TEXT NOT NULL DEFAULT (datetime('now'))
);

-- Indexes
CREATE INDEX IF NOT EXISTS idx_users_username ON users(username);
CREATE INDEX IF NOT EXISTS idx_users_type_status ON users(type, status);
CREATE INDEX IF NOT EXISTS idx_storage_status_name ON storage_list(status, name);
CREATE INDEX IF NOT EXISTS idx_booking_storage_id ON booking_list(storage_id);
CREATE INDEX IF NOT EXISTS idx_booking_status_created ON booking_list(status, date_created);
CREATE INDEX IF NOT EXISTS idx_booking_code ON booking_list(book_code);
CREATE INDEX IF NOT EXISTS idx_booking_details_booking_id ON booking_details(booking_id);
CREATE INDEX IF NOT EXISTS idx_booking_details_field ON booking_details(booking_id, meta_field);
CREATE INDEX IF NOT EXISTS idx_message_status_created ON message_list(status, date_created);

-- Seed Users (Passwords: admin -> admin123, cblake -> staff123)
INSERT OR IGNORE INTO users (id, firstname, middlename, lastname, username, password, avatar, last_login, type, status, date_added, date_updated) VALUES
(1, 'Administrator', NULL, 'Admin', 'admin', '$2y$10$f.ugWm68HFy.rjZ2OqiLfucAElEIkHQAzctoFy8DQsshaBuFQVEFS', 'uploads/avatar-1.png', NULL, 1, 1, '2026-12-30 09:00:00', NULL),
(2, 'Claire', NULL, 'Blake', 'cblake', '$2y$10$vTL38ZnnAjmWmP.R0ictfOp0CjqVkdaZK1t6VCuocLB08NLtXXOJy', 'uploads/avatar-3.png', NULL, 2, 1, '2026-12-30 09:05:00', NULL);

-- Seed System Info
INSERT OR IGNORE INTO system_info (id, meta_field, meta_value) VALUES
(1, 'name', 'XYZ Cold Storage Management System'),
(2, 'short_name', 'XYZ CSMS'),
(3, 'logo', 'uploads/logo-1639532633.png'),
(4, 'user_avatar', 'uploads/avatar-1.png'),
(5, 'cover', 'uploads/cover-1639532633.png'),
(6, 'email', 'info@xyzcoldstorage.com'),
(7, 'contact', '+91 98765 43210 / 022-24567890'),
(8, 'from_time', '08:00'),
(9, 'to_time', '21:00'),
(10, 'address', 'Plot 42, Cold Chain Industrial Park, Sector 18, Navi Mumbai');

-- Seed Cold Storages
INSERT OR IGNORE INTO storage_list (id, name, cost, description, thumbnail_path, status, date_created, date_updated) VALUES
(1, 'Storage 101', 250.00, '<p>Chilled chamber maintained between 2&deg;C and 6&deg;C with continuous humidity control. Ideal for fresh fruits, leafy vegetables, and short-term agricultural produce.</p>', 'uploads/storages/1.png', 1, '2026-12-30 09:30:00', '2026-12-30 09:30:00'),
(2, 'Storage 102', 350.00, '<p>Multi-tier ventilated cold room (0&deg;C to 4&deg;C) equipped with digital telemetry and automated backup power. Suited for dairy products, beverages, and packaged perishables.</p>', 'uploads/storages/2.png', 1, '2026-12-30 09:30:00', '2026-12-30 09:30:00'),
(3, 'Storage 103', 280.00, '<p>Dry-chill controlled atmosphere bay (8&deg;C to 12&deg;C) designed for pulses, grains, dry fruits, and spice inventories requiring moisture protection.</p>', 'uploads/storages/3.png', 1, '2026-12-30 09:30:00', '2026-12-30 09:30:00'),
(4, 'Storage 104', 450.00, '<p>Deep-freeze industrial bay (-18&deg;C to -22&deg;C) with pallet racking and dock-leveler access. Built for frozen foods, seafood, and bulk ice-cream distribution.</p>', 'uploads/storages/4.png', 1, '2026-12-30 09:30:00', '2026-12-30 09:30:00'),
(5, 'Storage 105', 500.00, '<p>High-capacity blast-cooling and precision storage unit (-5&deg;C to 2&deg;C) with 24/7 temperature alerts and forklift aisles for commercial produce shippers.</p>', 'uploads/storages/5.png', 1, '2026-12-30 09:30:00', '2026-12-30 09:30:00'),
(6, 'Storage 106', 550.00, '<p>GMP-compliant temperature-mapped cold vault (2&deg;C to 8&deg;C) with redundant chillers and dual-sensor logging for high-value horticulture and specialty goods.</p>', 'uploads/storages/6.png', 1, '2026-12-30 09:30:00', '2026-12-30 09:30:00');

-- Seed Sample Bookings (Current/Future Dates)
INSERT OR IGNORE INTO booking_list (id, book_code, client_name, storage_id, amount, date_from, date_to, status, date_created, date_updated) VALUES
(1, 'GMA-2027010001', 'Cooper, Mark D', 5, 7000.00, '2027-01-05', '2027-01-19', 1, '2026-12-30 10:15:00', '2026-12-30 10:30:00'),
(2, 'WQO-2027010001', 'Anthony, Samantha Jane C', 6, 6600.00, '2027-01-10', '2027-01-22', 0, '2026-12-30 11:00:00', NULL);

INSERT OR IGNORE INTO booking_details (id, booking_id, meta_field, meta_value) VALUES
(1, 1, 'firstname', 'Mark'),
(2, 1, 'middlename', 'D'),
(3, 1, 'lastname', 'Cooper'),
(4, 1, 'gender', 'Male'),
(5, 1, 'dob', '1997-06-23'),
(6, 1, 'contact', '0912345679'),
(7, 1, 'email', 'mcooper@gmail.com'),
(8, 1, 'address', '24 Harbor Logistics Road, Navi Mumbai, 400705'),
(9, 1, 'type', 'Vegetables'),
(10, 1, 'cost', '500'),
(11, 1, 'storing_days', '14'),
(12, 1, 'other_info', '20 ventilated crates of fresh produce requiring 2C-4C storage.'),
(13, 1, 'remarks', 'Bay 5A assigned and temperature pre-cooled.'),
(14, 2, 'firstname', 'Samantha Jane'),
(15, 2, 'middlename', 'C'),
(16, 2, 'lastname', 'Anthony'),
(17, 2, 'gender', 'Female'),
(18, 2, 'dob', '1997-10-14'),
(19, 2, 'contact', '09456987123'),
(20, 2, 'email', 'sja@gmail.com'),
(21, 2, 'address', 'Block 10, Lot 14, Agro Trade Complex, Pune, 411001'),
(22, 2, 'type', 'Fruits'),
(23, 2, 'cost', '550'),
(24, 2, 'storing_days', '12'),
(25, 2, 'other_info', '15 pallets of export-grade pomegranates and grapes.'),
(26, 2, 'remarks', 'Awaiting confirmation.');

-- Seed Sample Inquiries
INSERT OR IGNORE INTO message_list (id, fullname, contact, email, message, status, date_created) VALUES
(1, 'John Smith', '09123456789', 'jsmith@gmail.com', 'Hello, do you offer monthly bulk discounts for storing 30 metric tons of apples in Storage 101 or 102?', 1, '2026-12-30 11:30:00'),
(2, 'Rohan Verma', '09876541230', 'rohan.verma@freshfarms.in', 'We need temperature-logged cold storage for dairy shipments starting mid-January 2027. Please share dock unloading timings.', 0, '2026-12-30 12:15:00');
