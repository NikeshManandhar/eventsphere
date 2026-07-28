CREATE DATABASE IF NOT EXISTS eventsphere CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE eventsphere;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS booking_food_items;
DROP TABLE IF EXISTS food_orders;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS food_items;
DROP TABLE IF EXISTS packages;
DROP TABLE IF EXISTS events;
DROP TABLE IF EXISTS food_categories;
DROP TABLE IF EXISTS event_categories;
DROP TABLE IF EXISTS contact_messages;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  firstname VARCHAR(100) NOT NULL,
  lastname VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','user') NOT NULL DEFAULT 'user',
  last_login DATETIME DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE event_categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT DEFAULT NULL,
  title VARCHAR(150) NOT NULL,
  description TEXT DEFAULT NULL,
  venue VARCHAR(255) NOT NULL,
  location VARCHAR(150) DEFAULT NULL,
  event_date DATE DEFAULT NULL,
  event_time TIME NOT NULL DEFAULT '00:00:00',
  price DECIMAL(10,2) DEFAULT 0.00,
  capacity INT DEFAULT 0,
  image VARCHAR(255) DEFAULT NULL,
  status ENUM('Active','Inactive') DEFAULT 'Active',
  CONSTRAINT events_category_fk FOREIGN KEY (category_id) REFERENCES event_categories(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bookings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_reference VARCHAR(30) DEFAULT NULL UNIQUE,
  user_id INT NOT NULL,
  event_id INT NOT NULL,
  quantity INT DEFAULT 1,
  total_amount DECIMAL(10,2) DEFAULT 0.00,
  payment_method VARCHAR(30) DEFAULT NULL,
  payment_status ENUM('Pending','Paid','Failed') DEFAULT 'Pending',
  transaction_id VARCHAR(100) DEFAULT NULL,
  booking_status ENUM('Pending','Confirmed','Cancelled') DEFAULT 'Pending',
  booking_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT bookings_user_fk FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT bookings_event_fk FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  payment_method ENUM('Cash','eSewa','Khalti','Card') DEFAULT 'Cash',
  payment_status ENUM('Pending','Paid','Failed') DEFAULT 'Pending',
  transaction_id VARCHAR(100) DEFAULT NULL,
  paid_at TIMESTAMP NULL DEFAULT NULL,
  CONSTRAINT payments_booking_fk FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE food_categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE food_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  event_id INT NOT NULL,
  item_name VARCHAR(100) NOT NULL,
  category VARCHAR(50) DEFAULT NULL,
  description TEXT DEFAULT NULL,
  price DECIMAL(10,2) DEFAULT NULL,
  image VARCHAR(255) DEFAULT NULL,
  CONSTRAINT food_items_event_fk FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE food_orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT DEFAULT NULL,
  total DECIMAL(10,2) DEFAULT 0.00,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT food_orders_booking_fk FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE booking_food_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  food_order_id INT DEFAULT NULL,
  food_item_id INT DEFAULT NULL,
  quantity INT DEFAULT 1,
  subtotal DECIMAL(10,2) DEFAULT NULL,
  CONSTRAINT booking_food_items_order_fk FOREIGN KEY (food_order_id) REFERENCES food_orders(id) ON DELETE CASCADE,
  CONSTRAINT booking_food_items_item_fk FOREIGN KEY (food_item_id) REFERENCES food_items(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE packages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  package_name VARCHAR(100) NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  guests INT NOT NULL,
  features TEXT NOT NULL,
  status ENUM('Active','Inactive') DEFAULT 'Active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE contact_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) DEFAULT NULL,
  email VARCHAR(100) DEFAULT NULL,
  subject VARCHAR(150) DEFAULT NULL,
  message TEXT DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO users (firstname, lastname, email, password, role) VALUES
('Admin', 'User', 'admin@eventsphere.com', '$2y$10$lou4EFcz8z05VSEDPRtIU.QCWwP5xZNn1izSe55nrDVW8f69G/yBu', 'admin'),
('Demo', 'User', 'user@eventsphere.com', '$2y$10$ZCdWML9bnvD1lmD9mzLDT.Z0QlEg0Rfo8yvUqtaochi32RYN9NjqG', 'user');

INSERT INTO event_categories (name) VALUES
('Wedding'), ('Birthday'), ('Conference'), ('Concert'), ('Festival');

INSERT INTO events (category_id, title, description, venue, location, event_date, event_time, price, capacity, image, status) VALUES
(1, 'Royal Wedding Package', 'Premium wedding event with venue, decoration, and catering support.', 'Hotel Yak & Yeti', 'Kathmandu', '2026-12-15', '12:00:00', 50000.00, 500, 'wedding.png', 'Active'),
(2, 'Birthday Celebration', 'A joyful birthday setup for families and kids.', 'Imperial Banquet', 'Lalitpur', '2026-10-01', '16:00:00', 5000.00, 100, 'birthday.png', 'Active'),
(3, 'Tech Conference', 'Annual technology conference with stage and seating management.', 'BICC Hall', 'Bhaktapur', '2026-11-20', '09:00:00', 2500.00, 300, 'conference.png', 'Active');

INSERT INTO food_categories (name) VALUES
('Appetizers'), ('Main Course'), ('Desserts'), ('Drinks');

INSERT INTO food_items (event_id, item_name, category, description, price, image) VALUES
(1, 'Dal Bhat Tarkari', 'Main Course', 'Traditional Nepali rice, lentils, vegetables, pickle, and papad.', 550.00, 'dalbhat.png'),
(1, 'Chicken Choila', 'Appetizers', 'Spicy grilled chicken with Newari herbs and mustard oil.', 480.00, 'chickenchoila.png'),
(2, 'Steamed Momo', 'Appetizers', 'Steamed dumplings served with tomato achar.', 320.00, 'momo.png'),
(3, 'Thakali Thali', 'Main Course', 'Rice, dal, gundruk, vegetables, curry, achar, papad, and curd.', 850.00, 'thakali.png');

INSERT INTO packages (package_name, price, guests, features, status) VALUES
('Silver', 15000.00, 50, 'Venue Booking,Basic Decoration,Food for 50 Guests', 'Active'),
('Gold', 35000.00, 150, 'Premium Venue,Decoration,Food for 150 Guests,Photography', 'Active'),
('Platinum', 60000.00, 300, 'Luxury Venue,VIP Decoration,Unlimited Food,Photography & DJ', 'Active');