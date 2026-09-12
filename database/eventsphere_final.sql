-- ============================================================
-- EventSphere - Final Professional Database
-- Venue Booking & Event Management System
-- Compatible with MySQL 8+ / MariaDB 10.4+
-- ============================================================

CREATE DATABASE IF NOT EXISTS eventsphere
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE eventsphere;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS booking_event_services;
DROP TABLE IF EXISTS event_services;
DROP TABLE IF EXISTS events;
DROP TABLE IF EXISTS event_categories;
DROP TABLE IF EXISTS food_orders;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS booking_services;
DROP TABLE IF EXISTS booking_food_items;
DROP TABLE IF EXISTS feedback;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS venue_services;
DROP TABLE IF EXISTS food_items;
DROP TABLE IF EXISTS event_types;
DROP TABLE IF EXISTS contact_messages;
DROP TABLE IF EXISTS venues;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- USERS
-- ============================================================
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    firstname VARCHAR(100) NOT NULL,
    lastname VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(30) NULL,
    address VARCHAR(255) NULL,
    profile_image VARCHAR(255) NULL,
    role ENUM('admin','user') NOT NULL DEFAULT 'user',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    last_login DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_role (role),
    INDEX idx_users_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- VENUES
-- The central bookable resource in EventSphere
-- ============================================================
CREATE TABLE venues (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    location VARCHAR(255) NOT NULL,
    description TEXT NULL,
    capacity INT UNSIGNED NOT NULL DEFAULT 0,
    price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    image VARCHAR(255) NULL,
    status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_venues_status (status),
    INDEX idx_venues_location (location)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- EVENT TYPES
-- Examples: Wedding, Birthday, Conference
-- ============================================================
CREATE TABLE event_types (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT NULL,
    status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- LEGACY EVENT COMPATIBILITY
-- Retained so existing EventSphere PHP pages continue to work.
-- Venue remains the primary bookable resource.
-- ============================================================
CREATE TABLE event_categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE events (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NULL,
    venue_id INT UNSIGNED NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT NULL,
    venue VARCHAR(150) NULL,
    location VARCHAR(255) NULL,
    event_date DATE NOT NULL,
    event_time TIME NULL,
    price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total_seats INT UNSIGNED NOT NULL DEFAULT 0,
    available_seats INT UNSIGNED NOT NULL DEFAULT 0,
    image VARCHAR(255) NULL,
    status ENUM('Active','Inactive','Completed','Cancelled') NOT NULL DEFAULT 'Active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_events_category FOREIGN KEY (category_id) REFERENCES event_categories(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_events_venue FOREIGN KEY (venue_id) REFERENCES venues(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_events_venue (venue_id),
    INDEX idx_events_status_date (status,event_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- VENUE FOOD ITEMS
-- Food belongs directly to a venue
-- Price is fixed per selected item; never multiplied by guest count
-- ============================================================
CREATE TABLE food_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_id INT UNSIGNED NULL,
    venue_id INT UNSIGNED NOT NULL,
    item_name VARCHAR(150) NOT NULL,
    category VARCHAR(100) NOT NULL DEFAULT 'Main Course',
    description TEXT NULL,
    price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    image VARCHAR(255) NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_food_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE SET NULL ON UPDATE CASCADE,

    CONSTRAINT fk_food_venue
        FOREIGN KEY (venue_id)
        REFERENCES venues(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    INDEX idx_food_venue (venue_id),
    INDEX idx_food_available (is_available),
    INDEX idx_food_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- VENUE SERVICES
-- Decoration, Sound, Photography, etc.
-- ============================================================
CREATE TABLE venue_services (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    venue_id INT UNSIGNED NOT NULL,
    service_type VARCHAR(100) NOT NULL,
    service_name VARCHAR(150) NOT NULL,
    description TEXT NULL,
    price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    pricing_unit ENUM('flat','per_guest','per_person') NOT NULL DEFAULT 'flat',
    icon VARCHAR(100) NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_service_venue
        FOREIGN KEY (venue_id)
        REFERENCES venues(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    INDEX idx_services_venue (venue_id),
    INDEX idx_services_available (is_available)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;



-- Legacy event services compatibility table
CREATE TABLE event_services (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_id INT UNSIGNED NOT NULL,
    service_type VARCHAR(100) NOT NULL,
    service_name VARCHAR(150) NOT NULL,
    description TEXT NULL,
    price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    pricing_unit VARCHAR(50) NOT NULL DEFAULT 'flat',
    icon VARCHAR(100) NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_event_services_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX idx_event_services_event (event_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- BOOKINGS
-- Venue-centered booking architecture
-- ============================================================
CREATE TABLE bookings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_reference VARCHAR(50) NOT NULL UNIQUE,

    user_id INT UNSIGNED NOT NULL,
    event_id INT UNSIGNED NULL,
    venue_id INT UNSIGNED NULL,
    event_type_id INT UNSIGNED NULL,
    event_type VARCHAR(100) NULL,

    event_name VARCHAR(200) NULL,
    event_date DATE NOT NULL,
    start_time TIME NULL,
    end_time TIME NULL,

    guest_count INT UNSIGNED NOT NULL DEFAULT 1,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    special_requirements TEXT NULL,

    venue_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    estimated_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    final_amount DECIMAL(12,2) NULL,
    total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,

    payment_method VARCHAR(50) NULL,
    payment_status ENUM('Pending','Paid','Failed','Refunded')
        NOT NULL DEFAULT 'Pending',

    booking_status ENUM(
        'Pending',
        'Approved',
        'Payment Required',
        'Confirmed',
        'Cancelled',
        'Completed'
    ) NOT NULL DEFAULT 'Pending',

    admin_notes TEXT NULL,
    transaction_id VARCHAR(255) NULL,

    booking_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_booking_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    CONSTRAINT fk_booking_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE SET NULL ON UPDATE CASCADE,

    CONSTRAINT fk_booking_venue
        FOREIGN KEY (venue_id)
        REFERENCES venues(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    CONSTRAINT fk_booking_event_type
        FOREIGN KEY (event_type_id)
        REFERENCES event_types(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    INDEX idx_booking_user (user_id),
    INDEX idx_booking_venue_date (venue_id, event_date),
    INDEX idx_booking_status (booking_status),
    INDEX idx_payment_status (payment_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- BOOKING FOOD SNAPSHOT
-- Saves selected food and price at booking time
-- ============================================================
CREATE TABLE booking_food_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id INT UNSIGNED NOT NULL,
    food_item_id INT UNSIGNED NOT NULL,

    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    unit_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_booking_food_booking
        FOREIGN KEY (booking_id)
        REFERENCES bookings(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT fk_booking_food_item
        FOREIGN KEY (food_item_id)
        REFERENCES food_items(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    UNIQUE KEY uq_booking_food (booking_id, food_item_id),
    INDEX idx_booking_food_item (food_item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- BOOKING SERVICE SNAPSHOT
-- ============================================================
CREATE TABLE booking_services (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id INT UNSIGNED NOT NULL,
    service_id INT UNSIGNED NOT NULL,

    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    unit_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_booking_service_booking
        FOREIGN KEY (booking_id)
        REFERENCES bookings(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT fk_booking_service
        FOREIGN KEY (service_id)
        REFERENCES venue_services(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    UNIQUE KEY uq_booking_service (booking_id, service_id),
    INDEX idx_booking_service_item (service_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;



-- Legacy booking service compatibility table
CREATE TABLE booking_event_services (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id INT UNSIGNED NOT NULL,
    event_service_id INT UNSIGNED NOT NULL,
    unit_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_booking_event_service (booking_id,event_service_id),
    CONSTRAINT fk_bes_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_bes_service FOREIGN KEY (event_service_id) REFERENCES event_services(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE food_orders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    event_id INT UNSIGNED NOT NULL,
    total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    status VARCHAR(50) NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_food_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_food_orders_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- PAYMENTS
-- Supports Cash / eSewa / Khalti demo or real gateways
-- ============================================================
CREATE TABLE payments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,

    amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    payment_method VARCHAR(50) NOT NULL,
    transaction_id VARCHAR(255) NULL UNIQUE,

    status ENUM('Pending','Paid','Failed','Refunded')
        NOT NULL DEFAULT 'Pending',

    gateway_response LONGTEXT NULL,
    paid_at DATETIME NULL,

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_payment_booking
        FOREIGN KEY (booking_id)
        REFERENCES bookings(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT fk_payment_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    INDEX idx_payment_booking (booking_id),
    INDEX idx_payment_user (user_id),
    INDEX idx_payment_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- FEEDBACK / REVIEWS
-- ============================================================
CREATE TABLE feedback (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    venue_id INT UNSIGNED NOT NULL,
    booking_id INT UNSIGNED NULL,

    rating TINYINT UNSIGNED NOT NULL,
    comment TEXT NULL,

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_feedback_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_feedback_venue
        FOREIGN KEY (venue_id)
        REFERENCES venues(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_feedback_booking
        FOREIGN KEY (booking_id)
        REFERENCES bookings(id)
        ON DELETE SET NULL,

    UNIQUE KEY uq_feedback_user_venue (user_id, venue_id),

    CONSTRAINT chk_feedback_rating
        CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- CONTACT MESSAGES
-- ============================================================
CREATE TABLE contact_messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,

    status ENUM('New','Read','Replied','Closed')
        NOT NULL DEFAULT 'New',

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_contact_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Demo accounts
INSERT INTO users
(firstname, lastname, email, password, role, is_active)
VALUES
('Admin', 'EventSphere',
 'admin@eventsphere.local',
 '$2y$12$OTA7WVRAql1ezy9jx0IxG.jLGr9731jgiT0ktT5bXy4bUCK8cXA86',
 'admin', 1),

('Demo', 'User',
 'user@eventsphere.local',
 '$2y$12$MKFyad.5YZ2cNjtTb86NW.4E0ZNE.Jg5eb6OMj3N0w.Qf3QxpJVua',
 'user', 1);

-- Event types
INSERT INTO event_types (name, description) VALUES
('Wedding', 'Wedding ceremony and reception'),
('Engagement', 'Engagement ceremony and celebration'),
('Birthday Party', 'Birthday celebration'),
('Reception', 'Wedding reception'),
('Conference', 'Business conference or seminar'),
('Corporate Event', 'Corporate meeting or function'),
('Private Party', 'Private social celebration');

-- Sample Nepal venues
INSERT INTO venues
(name, location, description, capacity, price, image, status)
VALUES
('Banepa Party Venue',
 'Banepa, Kavrepalanchok, Nepal',
 'Elegant venue for weddings, parties and private celebrations.',
 500, 50000.00, 'banepa-party-venue.jpg', 'Active'),

('Sunrise Banquet',
 'Banepa, Kavrepalanchok, Nepal',
 'Modern banquet venue suitable for receptions and corporate events.',
 400, 45000.00, 'sunrise-banquet.jpg', 'Active'),

('Kayastha Banquet',
 'Banepa, Kavrepalanchok, Nepal',
 'Comfortable banquet venue with flexible event arrangements.',
 350, 40000.00, 'kayastha.jpg', 'Active'),

('Smart Party Palace',
 'Banepa, Kavrepalanchok, Nepal',
 'Professional party palace for celebrations and special occasions.',
 600, 55000.00, 'smart.jpg', 'Active'),

('Panchakanya Banquet',
 'Banepa, Kavrepalanchok, Nepal',
 'Spacious venue for social and corporate events.',
 450, 48000.00, 'panchakanya.jpg', 'Active');



-- Compatibility event categories
INSERT INTO event_categories (name,description) VALUES
('Wedding','Wedding and reception events'),('Birthday','Birthday celebrations'),
('Conference','Business conferences'),('Party','Private parties'),('Corporate','Corporate events');

-- One internal service event per venue for legacy pages
INSERT INTO events (category_id,venue_id,title,description,venue,location,event_date,event_time,price,total_seats,available_seats,image,status)
SELECT (SELECT id FROM event_categories WHERE name='Wedding' LIMIT 1),v.id,CONCAT(v.name,' - Booking Services'),CONCAT('Service catalog for ',v.name),v.name,v.location,DATE_ADD(CURDATE(),INTERVAL 30 DAY),'10:00:00',0.00,v.capacity,v.capacity,v.image,'Active' FROM venues v;

-- Link venue food to its compatibility event
INSERT INTO event_services(event_id,service_type,service_name,description,price,pricing_unit,icon,is_available)
SELECT e.id,vs.service_type,vs.service_name,vs.description,vs.price,vs.pricing_unit,vs.icon,vs.is_available FROM events e JOIN venue_services vs ON vs.venue_id=e.venue_id WHERE e.title=CONCAT((SELECT name FROM venues WHERE id=e.venue_id),' - Booking Services') AND NOT EXISTS (SELECT 1 FROM event_services es WHERE es.event_id=e.id);

UPDATE food_items fi JOIN events e ON e.venue_id=fi.venue_id AND e.title=CONCAT((SELECT name FROM venues WHERE id=fi.venue_id),' - Booking Services') SET fi.event_id=e.id;

-- Mirror venue services into event_services for legacy pages
INSERT INTO event_services(event_id,service_type,service_name,description,price,pricing_unit,icon,is_available)
SELECT e.id,vs.service_type,vs.service_name,vs.description,vs.price,vs.pricing_unit,vs.icon,vs.is_available
FROM events e JOIN venue_services vs ON vs.venue_id=e.venue_id
WHERE e.title=CONCAT((SELECT name FROM venues WHERE id=e.venue_id),' - Booking Services');

-- Sample food for every venue
INSERT INTO food_items
(venue_id, item_name, category, description, price)
SELECT v.id, f.item_name, f.category, f.description, f.price
FROM venues v
CROSS JOIN (
    SELECT 'Welcome Juice' AS item_name, 'Welcome Drinks' AS category,
           'Refreshing welcome drink' AS description, 100.00 AS price
    UNION ALL SELECT 'Chicken Momo','Starters','Steamed chicken dumplings',250.00
    UNION ALL SELECT 'Veg Momo','Starters','Fresh vegetable dumplings',200.00
    UNION ALL SELECT 'Chicken Sekuwa','Starters','Grilled Nepali chicken',300.00
    UNION ALL SELECT 'Chicken Curry','Main Course','Nepali-style chicken curry',400.00
    UNION ALL SELECT 'Mutton Curry','Main Course','Slow-cooked mutton curry',550.00
    UNION ALL SELECT 'Paneer Curry','Main Course','Paneer curry',350.00
    UNION ALL SELECT 'Dal','Main Course','Traditional Nepali lentil soup',120.00
    UNION ALL SELECT 'Steamed Rice','Rice & Bread','Fresh steamed rice',150.00
    UNION ALL SELECT 'Chicken Biryani','Rice & Bread','Aromatic chicken biryani',450.00
    UNION ALL SELECT 'Green Salad','Salad','Fresh seasonal salad',120.00
    UNION ALL SELECT 'Gulab Jamun','Desserts','Traditional sweet dessert',180.00
    UNION ALL SELECT 'Kheer','Desserts','Rice pudding',160.00
    UNION ALL SELECT 'Milk Tea','Tea & Coffee','Fresh milk tea',80.00
) AS f;

-- Sample services for every venue
INSERT INTO venue_services
(venue_id, service_type, service_name, description, price, pricing_unit, icon)
SELECT v.id, s.service_type, s.service_name, s.description,
       s.price, s.pricing_unit, s.icon
FROM venues v
CROSS JOIN (
    SELECT 'Decoration' AS service_type,
           'Basic Decoration' AS service_name,
           'Standard stage and table decoration' AS description,
           12000.00 AS price,
           'flat' AS pricing_unit,
           'fa-solid fa-wand-magic-sparkles' AS icon

    UNION ALL SELECT
           'Music & Sound','Sound System',
           'Professional event sound setup',
           10000.00,'flat','fa-solid fa-volume-high'

    UNION ALL SELECT
           'Photography','Event Photography',
           'Professional event photography coverage',
           15000.00,'flat','fa-solid fa-camera'

    UNION ALL SELECT
           'Lighting','Ambient Lighting',
           'Decorative event lighting',
           8000.00,'flat','fa-solid fa-lightbulb'

    UNION ALL SELECT
           'Other','Welcome Drinks Service',
           'Welcome drinks arrangement service',
           5000.00,'flat','fa-solid fa-glass-water'
) AS s;

UPDATE food_items fi JOIN events e ON e.venue_id=fi.venue_id AND e.title=CONCAT((SELECT name FROM venues WHERE id=fi.venue_id),' - Booking Services') SET fi.event_id=e.id WHERE fi.event_id IS NULL;


-- Final compatibility mirror after venue service seed data
INSERT INTO event_services(event_id,service_type,service_name,description,price,pricing_unit,icon,is_available)
SELECT e.id,vs.service_type,vs.service_name,vs.description,vs.price,vs.pricing_unit,vs.icon,vs.is_available
FROM events e JOIN venue_services vs ON vs.venue_id=e.venue_id
WHERE e.title=CONCAT((SELECT name FROM venues WHERE id=e.venue_id),' - Booking Services')
AND NOT EXISTS (SELECT 1 FROM event_services es WHERE es.event_id=e.id);

-- ============================================================
-- BUSINESS RULES
-- ============================================================
-- 1. A user books a VENUE, not a ticket/event.
-- 2. One venue can have many food items and services.
-- 3. Food prices may be calculated per guest.
-- 4. Services can be flat, per guest, or per person.
-- 5. Booking prices are stored as snapshots.
-- 6. Admin can approve bookings and set final_amount.
-- 7. Payment is made after the final amount is available.
-- 8. Venue availability should block conflicting active bookings.
--
-- Recommended availability query:
--
-- SELECT COUNT(*)
-- FROM bookings
-- WHERE venue_id = ?
--   AND event_date = ?
--   AND booking_status IN
--       ('Pending','Approved','Payment Required','Confirmed');
--
-- ============================================================
-- END OF EVENTSPHERE FINAL DATABASE
-- ============================================================
