
CREATE DATABASE IF NOT EXISTS eventsphere CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE eventsphere;

CREATE TABLE users(
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 email VARCHAR(100) UNIQUE NOT NULL,
 password VARCHAR(255) NOT NULL,
 role ENUM('Admin','User') NOT NULL DEFAULT 'User',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE event_categories(
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL
);

CREATE TABLE events(
 id INT AUTO_INCREMENT PRIMARY KEY,
 category_id INT,
 title VARCHAR(150) NOT NULL,
 description TEXT,
 location VARCHAR(150),
 event_date DATE,
 price DECIMAL(10,2) DEFAULT 0,
 capacity INT DEFAULT 0,
 image VARCHAR(255),
 status ENUM('Active','Inactive') DEFAULT 'Active',
 FOREIGN KEY(category_id) REFERENCES event_categories(id)
);

CREATE TABLE bookings(
 id INT AUTO_INCREMENT PRIMARY KEY,
 booking_reference VARCHAR(30) UNIQUE,
 user_id INT NOT NULL,
 event_id INT NOT NULL,
 quantity INT DEFAULT 1,
 total_amount DECIMAL(10,2) DEFAULT 0,
 booking_status ENUM('Pending','Confirmed','Cancelled') DEFAULT 'Pending',
 booking_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(event_id) REFERENCES events(id) ON DELETE CASCADE
);

CREATE TABLE payments(
 id INT AUTO_INCREMENT PRIMARY KEY,
 booking_id INT NOT NULL,
 amount DECIMAL(10,2) NOT NULL,
 payment_method ENUM('Cash','eSewa','Khalti','Card') DEFAULT 'Cash',
 payment_status ENUM('Pending','Paid','Failed') DEFAULT 'Pending',
 transaction_id VARCHAR(100),
 paid_at TIMESTAMP NULL,
 FOREIGN KEY(booking_id) REFERENCES bookings(id) ON DELETE CASCADE
);

CREATE TABLE food_categories(
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL
);

CREATE TABLE food_items(
 id INT AUTO_INCREMENT PRIMARY KEY,
 category_id INT,
 name VARCHAR(100),
 price DECIMAL(10,2),
 status ENUM('Available','Unavailable') DEFAULT 'Available',
 FOREIGN KEY(category_id) REFERENCES food_categories(id)
);

CREATE TABLE food_orders(
 id INT AUTO_INCREMENT PRIMARY KEY,
 booking_id INT,
 total DECIMAL(10,2) DEFAULT 0,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(booking_id) REFERENCES bookings(id) ON DELETE CASCADE
);

CREATE TABLE booking_food_items(
 id INT AUTO_INCREMENT PRIMARY KEY,
 food_order_id INT,
 food_item_id INT,
 quantity INT DEFAULT 1,
 subtotal DECIMAL(10,2),
 FOREIGN KEY(food_order_id) REFERENCES food_orders(id) ON DELETE CASCADE,
 FOREIGN KEY(food_item_id) REFERENCES food_items(id)
);

CREATE TABLE contact_messages(
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100),
 email VARCHAR(100),
 subject VARCHAR(150),
 message TEXT,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO users(name,email,password,role) VALUES
('Administrator','admin@eventsphere.com','admin123','Admin'),
('John Doe','user@eventsphere.com','user123','User');

INSERT INTO event_categories(name) VALUES
('Wedding'),('Birthday'),('Conference'),('Concert'),('Festival');

INSERT INTO events(category_id,title,description,location,event_date,price,capacity) VALUES
(1,'Royal Wedding Package','Premium wedding event','Kathmandu','2026-12-15',50000,500),
(2,'Birthday Celebration','Kids birthday','Lalitpur','2026-10-01',5000,100),
(3,'Tech Conference','Annual conference','Bhaktapur','2026-11-20',2500,300);

INSERT INTO food_categories(name) VALUES
('Appetizers'),('Main Course'),('Desserts'),('Drinks');

INSERT INTO food_items(category_id,name,price) VALUES
(1,'Spring Rolls',250),
(2,'Chicken Biryani',450),
(3,'Ice Cream',150),
(4,'Soft Drink',80);
