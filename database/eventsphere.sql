-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 22, 2026 at 05:12 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `eventsphere`
--

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(10) UNSIGNED NOT NULL,
  `booking_reference` varchar(50) NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `event_id` int(10) UNSIGNED DEFAULT NULL,
  `venue_id` int(10) UNSIGNED DEFAULT NULL,
  `event_type_id` int(10) UNSIGNED DEFAULT NULL,
  `event_type` varchar(100) DEFAULT NULL,
  `event_name` varchar(200) DEFAULT NULL,
  `event_date` date NOT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `guest_count` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `special_requirements` text DEFAULT NULL,
  `venue_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `estimated_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `final_amount` decimal(12,2) DEFAULT NULL,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `payment_method` enum('eSewa','Cash / Pay at Venue') DEFAULT NULL,
  `payment_status` enum('Pending','Paid','Failed','Refunded') NOT NULL DEFAULT 'Pending',
  `booking_status` enum('Pending','Approved','Payment Required','Confirmed','Cancelled','Completed') NOT NULL DEFAULT 'Pending',
  `admin_notes` text DEFAULT NULL,
  `transaction_id` varchar(255) DEFAULT NULL,
  `booking_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `booking_reference`, `user_id`, `event_id`, `venue_id`, `event_type_id`, `event_type`, `event_name`, `event_date`, `start_time`, `end_time`, `guest_count`, `quantity`, `special_requirements`, `venue_cost`, `estimated_amount`, `final_amount`, `total_amount`, `payment_method`, `payment_status`, `booking_status`, `admin_notes`, `transaction_id`, `booking_date`, `updated_at`) VALUES
(1, 'BK20260922090243588', 3, 11, 6, 1, 'Wedding', 'Marriage Ceremony', '2026-09-23', '10:00:00', '15:02:00', 492, 492, 'xvc,vb', 42000.00, 42000.00, 42000.00, 42000.00, 'Cash / Pay at Venue', 'Paid', 'Confirmed', NULL, 'CASH-CONFIRMED-BK20260922090243588', '2026-09-22 03:17:43', '2026-12-21 14:15:43'),
(2, 'BK20261222080040868', 4, 12, 6, 3, 'Birthday Party', 'Nikita\'s birthday', '2026-12-23', '03:00:00', '20:00:00', 50, 50, '', 42000.00, 163000.00, 163000.00, 163000.00, 'Cash / Pay at Venue', 'Pending', 'Pending', NULL, 'CASH-BK20261222080040868', '2026-12-22 02:15:40', '2026-12-22 03:57:13');

-- --------------------------------------------------------

--
-- Table structure for table `booking_event_services`
--

CREATE TABLE `booking_event_services` (
  `id` int(10) UNSIGNED NOT NULL,
  `booking_id` int(10) UNSIGNED NOT NULL,
  `event_service_id` int(10) UNSIGNED NOT NULL,
  `unit_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `booking_food_items`
--

CREATE TABLE `booking_food_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `booking_id` int(10) UNSIGNED NOT NULL,
  `food_item_id` int(10) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `unit_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `booking_food_items`
--

INSERT INTO `booking_food_items` (`id`, `booking_id`, `food_item_id`, `quantity`, `unit_price`, `total_price`, `created_at`) VALUES
(11, 2, 116, 1, 180.00, 180.00, '2026-12-22 03:56:09'),
(12, 2, 46, 1, 400.00, 400.00, '2026-12-22 03:56:09'),
(13, 2, 76, 1, 120.00, 120.00, '2026-12-22 03:56:09'),
(14, 2, 66, 1, 350.00, 350.00, '2026-12-22 03:56:09'),
(15, 2, 96, 1, 450.00, 450.00, '2026-12-22 03:56:09'),
(16, 2, 86, 1, 150.00, 150.00, '2026-12-22 03:56:09'),
(17, 2, 106, 1, 120.00, 120.00, '2026-12-22 03:56:09'),
(18, 2, 16, 1, 250.00, 250.00, '2026-12-22 03:56:09'),
(19, 2, 36, 1, 300.00, 300.00, '2026-12-22 03:56:09'),
(20, 2, 6, 1, 100.00, 100.00, '2026-12-22 03:56:09');

-- --------------------------------------------------------

--
-- Table structure for table `booking_services`
--

CREATE TABLE `booking_services` (
  `id` int(10) UNSIGNED NOT NULL,
  `booking_id` int(10) UNSIGNED NOT NULL,
  `service_id` int(10) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `unit_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

CREATE TABLE `contact_messages` (
  `id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(190) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `status` enum('New','Read','Replied','Closed') NOT NULL DEFAULT 'New',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `events`
--

CREATE TABLE `events` (
  `id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED DEFAULT NULL,
  `event_type_id` int(10) UNSIGNED DEFAULT NULL,
  `venue_id` int(10) UNSIGNED DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `venue` varchar(150) DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `event_date` date NOT NULL,
  `event_time` time DEFAULT NULL,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_seats` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `available_seats` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `image` varchar(255) DEFAULT NULL,
  `status` enum('Active','Inactive','Completed','Cancelled') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `events`
--

INSERT INTO `events` (`id`, `category_id`, `event_type_id`, `venue_id`, `title`, `description`, `venue`, `location`, `event_date`, `event_time`, `price`, `total_seats`, `available_seats`, `image`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 1, 'Banepa Party Venue - Booking Services', 'Service catalog for Banepa Party Venue', 'Banepa Party Venue', 'Banepa, Kavrepalanchok, Nepal', '2026-10-18', '10:00:00', 0.00, 500, 500, 'banepa-party-venue.jpg', 'Active', '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(2, 1, 1, 2, 'Sunrise Banquet - Booking Services', 'Service catalog for Sunrise Banquet', 'Sunrise Banquet', 'Banepa, Kavrepalanchok, Nepal', '2026-10-18', '10:00:00', 0.00, 400, 400, 'sunrise-banquet.jpg', 'Active', '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(3, 1, 1, 3, 'Kayastha Banquet - Booking Services', 'Service catalog for Kayastha Banquet', 'Kayastha Banquet', 'Banepa, Kavrepalanchok, Nepal', '2026-10-18', '10:00:00', 0.00, 350, 350, 'kayastha.jpg', 'Active', '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(4, 1, 1, 4, 'Smart Party Palace - Booking Services', 'Service catalog for Smart Party Palace', 'Smart Party Palace', 'Banepa, Kavrepalanchok, Nepal', '2026-10-18', '10:00:00', 0.00, 600, 600, 'smart.jpg', 'Active', '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(5, 1, 1, 5, 'Panchakanya Banquet - Booking Services', 'Service catalog for Panchakanya Banquet', 'Panchakanya Banquet', 'Banepa, Kavrepalanchok, Nepal', '2026-10-18', '10:00:00', 0.00, 450, 450, 'panchakanya.jpg', 'Active', '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(6, 1, 1, 6, 'Araniko Banquet - Booking Services', 'Service catalog for Araniko Banquet', 'Araniko Banquet', 'Banepa, Kavrepalanchok, Nepal', '2026-10-18', '10:00:00', 0.00, 450, 450, 'araniko-banquet.jpg', 'Active', '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(7, 1, 1, 7, 'Gaganchumbi Party Palace - Booking Services', 'Service catalog for Gaganchumbi Party Palace', 'Gaganchumbi Party Palace', 'Banepa, Kavrepalanchok, Nepal', '2026-10-18', '10:00:00', 0.00, 500, 500, 'gaganchumbi-party.jpg', 'Active', '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(8, 1, 1, 8, 'Bhairabkunda Party Palace - Booking Services', 'Service catalog for Bhairabkunda Party Palace', 'Bhairabkunda Party Palace', 'Banepa, Kavrepalanchok, Nepal', '2026-10-18', '10:00:00', 0.00, 350, 350, 'bhairabkunda-party-palace.jpg', 'Active', '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(9, 1, 1, 9, 'Punyamata Banquet - Booking Services', 'Service catalog for Punyamata Banquet', 'Punyamata Banquet', 'Banepa, Kavrepalanchok, Nepal', '2026-10-18', '10:00:00', 0.00, 400, 400, 'punyamata.jpg', 'Active', '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(10, 1, 1, 10, 'Sopu Hitti Event Venue - Booking Services', 'Service catalog for Sopu Hitti Event Venue', 'Sopu Hitti Event Venue', 'Banepa, Kavrepalanchok, Nepal', '2026-10-18', '10:00:00', 0.00, 300, 300, 'sopu-hitti.jpg', 'Active', '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(11, NULL, 1, 6, 'Marriage Ceremony', 'Customer booking for Araniko Banquet', 'Araniko Banquet', 'Banepa, Kavrepalanchok, Nepal', '2026-09-23', '10:00:00', 0.00, 0, 0, 'araniko-banquet.jpg', 'Active', '2026-09-22 03:17:43', '2026-09-22 03:17:43'),
(12, NULL, 3, 6, 'Nikita\'s birthday', 'Customer booking for Araniko Banquet', 'Araniko Banquet', 'Banepa, Kavrepalanchok, Nepal', '2026-12-23', '03:00:00', 0.00, 0, 0, 'araniko-banquet.jpg', 'Active', '2026-12-22 02:15:40', '2026-12-22 02:15:40');

-- --------------------------------------------------------

--
-- Table structure for table `event_categories`
--

CREATE TABLE `event_categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `event_categories`
--

INSERT INTO `event_categories` (`id`, `name`, `description`, `is_active`, `created_at`) VALUES
(1, 'Wedding', 'Wedding and reception events', 1, '2026-09-18 01:44:53'),
(2, 'Birthday', 'Birthday celebrations', 1, '2026-09-18 01:44:53'),
(3, 'Conference', 'Business conferences', 1, '2026-09-18 01:44:53'),
(4, 'Party', 'Private parties', 1, '2026-09-18 01:44:53'),
(5, 'Corporate', 'Corporate events', 1, '2026-09-18 01:44:53');

-- --------------------------------------------------------

--
-- Table structure for table `event_services`
--

CREATE TABLE `event_services` (
  `id` int(10) UNSIGNED NOT NULL,
  `event_id` int(10) UNSIGNED NOT NULL,
  `event_type_id` int(10) UNSIGNED DEFAULT NULL,
  `service_type` varchar(100) NOT NULL,
  `service_name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `pricing_unit` varchar(50) NOT NULL DEFAULT 'flat',
  `icon` varchar(100) DEFAULT NULL,
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `event_services`
--

INSERT INTO `event_services` (`id`, `event_id`, `service_type`, `service_name`, `description`, `price`, `pricing_unit`, `icon`, `is_available`, `created_at`, `updated_at`) VALUES
(1, 1, 'Decoration', 'Basic Decoration', 'Standard stage and table decoration', 12000.00, 'flat', 'fa-solid fa-wand-magic-sparkles', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(2, 1, 'Music & Sound', 'Sound System', 'Professional event sound setup', 10000.00, 'flat', 'fa-solid fa-volume-high', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(3, 1, 'Photography', 'Event Photography', 'Professional event photography coverage', 15000.00, 'flat', 'fa-solid fa-camera', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(4, 1, 'Lighting', 'Ambient Lighting', 'Decorative event lighting', 8000.00, 'flat', 'fa-solid fa-lightbulb', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(5, 1, 'Other', 'Welcome Drinks Service', 'Welcome drinks arrangement service', 5000.00, 'flat', 'fa-solid fa-glass-water', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(6, 2, 'Decoration', 'Basic Decoration', 'Standard stage and table decoration', 12000.00, 'flat', 'fa-solid fa-wand-magic-sparkles', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(7, 2, 'Music & Sound', 'Sound System', 'Professional event sound setup', 10000.00, 'flat', 'fa-solid fa-volume-high', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(8, 2, 'Photography', 'Event Photography', 'Professional event photography coverage', 15000.00, 'flat', 'fa-solid fa-camera', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(9, 2, 'Lighting', 'Ambient Lighting', 'Decorative event lighting', 8000.00, 'flat', 'fa-solid fa-lightbulb', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(10, 2, 'Other', 'Welcome Drinks Service', 'Welcome drinks arrangement service', 5000.00, 'flat', 'fa-solid fa-glass-water', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(11, 3, 'Decoration', 'Basic Decoration', 'Standard stage and table decoration', 12000.00, 'flat', 'fa-solid fa-wand-magic-sparkles', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(12, 3, 'Music & Sound', 'Sound System', 'Professional event sound setup', 10000.00, 'flat', 'fa-solid fa-volume-high', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(13, 3, 'Photography', 'Event Photography', 'Professional event photography coverage', 15000.00, 'flat', 'fa-solid fa-camera', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(14, 3, 'Lighting', 'Ambient Lighting', 'Decorative event lighting', 8000.00, 'flat', 'fa-solid fa-lightbulb', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(15, 3, 'Other', 'Welcome Drinks Service', 'Welcome drinks arrangement service', 5000.00, 'flat', 'fa-solid fa-glass-water', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(16, 4, 'Decoration', 'Basic Decoration', 'Standard stage and table decoration', 12000.00, 'flat', 'fa-solid fa-wand-magic-sparkles', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(17, 4, 'Music & Sound', 'Sound System', 'Professional event sound setup', 10000.00, 'flat', 'fa-solid fa-volume-high', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(18, 4, 'Photography', 'Event Photography', 'Professional event photography coverage', 15000.00, 'flat', 'fa-solid fa-camera', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(19, 4, 'Lighting', 'Ambient Lighting', 'Decorative event lighting', 8000.00, 'flat', 'fa-solid fa-lightbulb', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(20, 4, 'Other', 'Welcome Drinks Service', 'Welcome drinks arrangement service', 5000.00, 'flat', 'fa-solid fa-glass-water', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(21, 5, 'Decoration', 'Basic Decoration', 'Standard stage and table decoration', 12000.00, 'flat', 'fa-solid fa-wand-magic-sparkles', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(22, 5, 'Music & Sound', 'Sound System', 'Professional event sound setup', 10000.00, 'flat', 'fa-solid fa-volume-high', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(23, 5, 'Photography', 'Event Photography', 'Professional event photography coverage', 15000.00, 'flat', 'fa-solid fa-camera', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(24, 5, 'Lighting', 'Ambient Lighting', 'Decorative event lighting', 8000.00, 'flat', 'fa-solid fa-lightbulb', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(25, 5, 'Other', 'Welcome Drinks Service', 'Welcome drinks arrangement service', 5000.00, 'flat', 'fa-solid fa-glass-water', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(26, 6, 'Decoration', 'Basic Decoration', 'Standard stage and table decoration', 12000.00, 'flat', 'fa-solid fa-wand-magic-sparkles', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(27, 6, 'Music & Sound', 'Sound System', 'Professional event sound setup', 10000.00, 'flat', 'fa-solid fa-volume-high', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(28, 6, 'Photography', 'Event Photography', 'Professional event photography coverage', 15000.00, 'flat', 'fa-solid fa-camera', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(29, 6, 'Lighting', 'Ambient Lighting', 'Decorative event lighting', 8000.00, 'flat', 'fa-solid fa-lightbulb', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(30, 6, 'Other', 'Welcome Drinks Service', 'Welcome drinks arrangement service', 5000.00, 'flat', 'fa-solid fa-glass-water', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(31, 7, 'Decoration', 'Basic Decoration', 'Standard stage and table decoration', 12000.00, 'flat', 'fa-solid fa-wand-magic-sparkles', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(32, 7, 'Music & Sound', 'Sound System', 'Professional event sound setup', 10000.00, 'flat', 'fa-solid fa-volume-high', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(33, 7, 'Photography', 'Event Photography', 'Professional event photography coverage', 15000.00, 'flat', 'fa-solid fa-camera', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(34, 7, 'Lighting', 'Ambient Lighting', 'Decorative event lighting', 8000.00, 'flat', 'fa-solid fa-lightbulb', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(35, 7, 'Other', 'Welcome Drinks Service', 'Welcome drinks arrangement service', 5000.00, 'flat', 'fa-solid fa-glass-water', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(36, 8, 'Decoration', 'Basic Decoration', 'Standard stage and table decoration', 12000.00, 'flat', 'fa-solid fa-wand-magic-sparkles', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(37, 8, 'Music & Sound', 'Sound System', 'Professional event sound setup', 10000.00, 'flat', 'fa-solid fa-volume-high', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(38, 8, 'Photography', 'Event Photography', 'Professional event photography coverage', 15000.00, 'flat', 'fa-solid fa-camera', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(39, 8, 'Lighting', 'Ambient Lighting', 'Decorative event lighting', 8000.00, 'flat', 'fa-solid fa-lightbulb', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(40, 8, 'Other', 'Welcome Drinks Service', 'Welcome drinks arrangement service', 5000.00, 'flat', 'fa-solid fa-glass-water', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(41, 9, 'Decoration', 'Basic Decoration', 'Standard stage and table decoration', 12000.00, 'flat', 'fa-solid fa-wand-magic-sparkles', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(42, 9, 'Music & Sound', 'Sound System', 'Professional event sound setup', 10000.00, 'flat', 'fa-solid fa-volume-high', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(43, 9, 'Photography', 'Event Photography', 'Professional event photography coverage', 15000.00, 'flat', 'fa-solid fa-camera', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(44, 9, 'Lighting', 'Ambient Lighting', 'Decorative event lighting', 8000.00, 'flat', 'fa-solid fa-lightbulb', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(45, 9, 'Other', 'Welcome Drinks Service', 'Welcome drinks arrangement service', 5000.00, 'flat', 'fa-solid fa-glass-water', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(46, 10, 'Decoration', 'Basic Decoration', 'Standard stage and table decoration', 12000.00, 'flat', 'fa-solid fa-wand-magic-sparkles', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(47, 10, 'Music & Sound', 'Sound System', 'Professional event sound setup', 10000.00, 'flat', 'fa-solid fa-volume-high', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(48, 10, 'Photography', 'Event Photography', 'Professional event photography coverage', 15000.00, 'flat', 'fa-solid fa-camera', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(49, 10, 'Lighting', 'Ambient Lighting', 'Decorative event lighting', 8000.00, 'flat', 'fa-solid fa-lightbulb', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(50, 10, 'Other', 'Welcome Drinks Service', 'Welcome drinks arrangement service', 5000.00, 'flat', 'fa-solid fa-glass-water', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53');

-- --------------------------------------------------------

--
-- Table structure for table `event_types`
--

CREATE TABLE `event_types` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `event_types`
--

INSERT INTO `event_types` (`id`, `name`, `description`, `status`, `created_at`) VALUES
(1, 'Wedding', 'Wedding ceremony and reception', 'Active', '2026-09-18 01:44:53'),
(2, 'Engagement', 'Engagement ceremony and celebration', 'Active', '2026-09-18 01:44:53'),
(3, 'Birthday Party', 'Birthday celebration', 'Active', '2026-09-18 01:44:53'),
(4, 'Reception', 'Wedding reception', 'Active', '2026-09-18 01:44:53'),
(5, 'Conference', 'Business conference or seminar', 'Active', '2026-09-18 01:44:53'),
(6, 'Corporate Event', 'Corporate meeting or function', 'Active', '2026-09-18 01:44:53'),
(7, 'Private Party', 'Private social celebration', 'Active', '2026-09-18 01:44:53');

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `venue_id` int(10) UNSIGNED NOT NULL,
  `booking_id` int(10) UNSIGNED DEFAULT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `food_items`
--

CREATE TABLE `food_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `event_id` int(10) UNSIGNED DEFAULT NULL,
  `venue_id` int(10) UNSIGNED NOT NULL,
  `item_name` varchar(150) NOT NULL,
  `category` varchar(100) NOT NULL DEFAULT 'Main Course',
  `description` text DEFAULT NULL,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `image` varchar(255) DEFAULT NULL,
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `food_items`
--

INSERT INTO `food_items` (`id`, `event_id`, `venue_id`, `item_name`, `category`, `description`, `price`, `image`, `is_available`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'Welcome Juice', 'Welcome Drinks', 'Refreshing welcome drink', 100.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(2, 2, 2, 'Welcome Juice', 'Welcome Drinks', 'Refreshing welcome drink', 100.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(3, 3, 3, 'Welcome Juice', 'Welcome Drinks', 'Refreshing welcome drink', 100.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(4, 4, 4, 'Welcome Juice', 'Welcome Drinks', 'Refreshing welcome drink', 100.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(5, 5, 5, 'Welcome Juice', 'Welcome Drinks', 'Refreshing welcome drink', 100.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(6, 6, 6, 'Welcome Juice', 'Welcome Drinks', 'Refreshing welcome drink', 100.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(7, 7, 7, 'Welcome Juice', 'Welcome Drinks', 'Refreshing welcome drink', 100.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(8, 8, 8, 'Welcome Juice', 'Welcome Drinks', 'Refreshing welcome drink', 100.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(9, 9, 9, 'Welcome Juice', 'Welcome Drinks', 'Refreshing welcome drink', 100.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(10, 10, 10, 'Welcome Juice', 'Welcome Drinks', 'Refreshing welcome drink', 100.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(11, 1, 1, 'Chicken Momo', 'Starters', 'Steamed chicken dumplings', 250.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(12, 2, 2, 'Chicken Momo', 'Starters', 'Steamed chicken dumplings', 250.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(13, 3, 3, 'Chicken Momo', 'Starters', 'Steamed chicken dumplings', 250.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(14, 4, 4, 'Chicken Momo', 'Starters', 'Steamed chicken dumplings', 250.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(15, 5, 5, 'Chicken Momo', 'Starters', 'Steamed chicken dumplings', 250.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(16, 6, 6, 'Chicken Momo', 'Starters', 'Steamed chicken dumplings', 250.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(17, 7, 7, 'Chicken Momo', 'Starters', 'Steamed chicken dumplings', 250.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(18, 8, 8, 'Chicken Momo', 'Starters', 'Steamed chicken dumplings', 250.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(19, 9, 9, 'Chicken Momo', 'Starters', 'Steamed chicken dumplings', 250.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(20, 10, 10, 'Chicken Momo', 'Starters', 'Steamed chicken dumplings', 250.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(21, 1, 1, 'Veg Momo', 'Starters', 'Fresh vegetable dumplings', 200.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(22, 2, 2, 'Veg Momo', 'Starters', 'Fresh vegetable dumplings', 200.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(23, 3, 3, 'Veg Momo', 'Starters', 'Fresh vegetable dumplings', 200.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(24, 4, 4, 'Veg Momo', 'Starters', 'Fresh vegetable dumplings', 200.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(25, 5, 5, 'Veg Momo', 'Starters', 'Fresh vegetable dumplings', 200.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(26, 6, 6, 'Veg Momo', 'Starters', 'Fresh vegetable dumplings', 200.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(27, 7, 7, 'Veg Momo', 'Starters', 'Fresh vegetable dumplings', 200.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(28, 8, 8, 'Veg Momo', 'Starters', 'Fresh vegetable dumplings', 200.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(29, 9, 9, 'Veg Momo', 'Starters', 'Fresh vegetable dumplings', 200.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(30, 10, 10, 'Veg Momo', 'Starters', 'Fresh vegetable dumplings', 200.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(31, 1, 1, 'Chicken Sekuwa', 'Starters', 'Grilled Nepali chicken', 300.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(32, 2, 2, 'Chicken Sekuwa', 'Starters', 'Grilled Nepali chicken', 300.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(33, 3, 3, 'Chicken Sekuwa', 'Starters', 'Grilled Nepali chicken', 300.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(34, 4, 4, 'Chicken Sekuwa', 'Starters', 'Grilled Nepali chicken', 300.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(35, 5, 5, 'Chicken Sekuwa', 'Starters', 'Grilled Nepali chicken', 300.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(36, 6, 6, 'Chicken Sekuwa', 'Starters', 'Grilled Nepali chicken', 300.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(37, 7, 7, 'Chicken Sekuwa', 'Starters', 'Grilled Nepali chicken', 300.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(38, 8, 8, 'Chicken Sekuwa', 'Starters', 'Grilled Nepali chicken', 300.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(39, 9, 9, 'Chicken Sekuwa', 'Starters', 'Grilled Nepali chicken', 300.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(40, 10, 10, 'Chicken Sekuwa', 'Starters', 'Grilled Nepali chicken', 300.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(41, 1, 1, 'Chicken Curry', 'Main Course', 'Nepali-style chicken curry', 400.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(42, 2, 2, 'Chicken Curry', 'Main Course', 'Nepali-style chicken curry', 400.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(43, 3, 3, 'Chicken Curry', 'Main Course', 'Nepali-style chicken curry', 400.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(44, 4, 4, 'Chicken Curry', 'Main Course', 'Nepali-style chicken curry', 400.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(45, 5, 5, 'Chicken Curry', 'Main Course', 'Nepali-style chicken curry', 400.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(46, 6, 6, 'Chicken Curry', 'Main Course', 'Nepali-style chicken curry', 400.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(47, 7, 7, 'Chicken Curry', 'Main Course', 'Nepali-style chicken curry', 400.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(48, 8, 8, 'Chicken Curry', 'Main Course', 'Nepali-style chicken curry', 400.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(49, 9, 9, 'Chicken Curry', 'Main Course', 'Nepali-style chicken curry', 400.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(50, 10, 10, 'Chicken Curry', 'Main Course', 'Nepali-style chicken curry', 400.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(51, 1, 1, 'Mutton Curry', 'Main Course', 'Slow-cooked mutton curry', 550.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(52, 2, 2, 'Mutton Curry', 'Main Course', 'Slow-cooked mutton curry', 550.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(53, 3, 3, 'Mutton Curry', 'Main Course', 'Slow-cooked mutton curry', 550.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(54, 4, 4, 'Mutton Curry', 'Main Course', 'Slow-cooked mutton curry', 550.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(55, 5, 5, 'Mutton Curry', 'Main Course', 'Slow-cooked mutton curry', 550.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(56, 6, 6, 'Mutton Curry', 'Main Course', 'Slow-cooked mutton curry', 550.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(57, 7, 7, 'Mutton Curry', 'Main Course', 'Slow-cooked mutton curry', 550.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(58, 8, 8, 'Mutton Curry', 'Main Course', 'Slow-cooked mutton curry', 550.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(59, 9, 9, 'Mutton Curry', 'Main Course', 'Slow-cooked mutton curry', 550.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(60, 10, 10, 'Mutton Curry', 'Main Course', 'Slow-cooked mutton curry', 550.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(61, 1, 1, 'Paneer Curry', 'Main Course', 'Paneer curry', 350.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(62, 2, 2, 'Paneer Curry', 'Main Course', 'Paneer curry', 350.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(63, 3, 3, 'Paneer Curry', 'Main Course', 'Paneer curry', 350.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(64, 4, 4, 'Paneer Curry', 'Main Course', 'Paneer curry', 350.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(65, 5, 5, 'Paneer Curry', 'Main Course', 'Paneer curry', 350.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(66, 6, 6, 'Paneer Curry', 'Main Course', 'Paneer curry', 350.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(67, 7, 7, 'Paneer Curry', 'Main Course', 'Paneer curry', 350.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(68, 8, 8, 'Paneer Curry', 'Main Course', 'Paneer curry', 350.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(69, 9, 9, 'Paneer Curry', 'Main Course', 'Paneer curry', 350.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(70, 10, 10, 'Paneer Curry', 'Main Course', 'Paneer curry', 350.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(71, 1, 1, 'Dal', 'Main Course', 'Traditional Nepali lentil soup', 120.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(72, 2, 2, 'Dal', 'Main Course', 'Traditional Nepali lentil soup', 120.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(73, 3, 3, 'Dal', 'Main Course', 'Traditional Nepali lentil soup', 120.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(74, 4, 4, 'Dal', 'Main Course', 'Traditional Nepali lentil soup', 120.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(75, 5, 5, 'Dal', 'Main Course', 'Traditional Nepali lentil soup', 120.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(76, 6, 6, 'Dal', 'Main Course', 'Traditional Nepali lentil soup', 120.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(77, 7, 7, 'Dal', 'Main Course', 'Traditional Nepali lentil soup', 120.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(78, 8, 8, 'Dal', 'Main Course', 'Traditional Nepali lentil soup', 120.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(79, 9, 9, 'Dal', 'Main Course', 'Traditional Nepali lentil soup', 120.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(80, 10, 10, 'Dal', 'Main Course', 'Traditional Nepali lentil soup', 120.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(81, 1, 1, 'Steamed Rice', 'Rice & Bread', 'Fresh steamed rice', 150.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(82, 2, 2, 'Steamed Rice', 'Rice & Bread', 'Fresh steamed rice', 150.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(83, 3, 3, 'Steamed Rice', 'Rice & Bread', 'Fresh steamed rice', 150.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(84, 4, 4, 'Steamed Rice', 'Rice & Bread', 'Fresh steamed rice', 150.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(85, 5, 5, 'Steamed Rice', 'Rice & Bread', 'Fresh steamed rice', 150.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(86, 6, 6, 'Steamed Rice', 'Rice & Bread', 'Fresh steamed rice', 150.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(87, 7, 7, 'Steamed Rice', 'Rice & Bread', 'Fresh steamed rice', 150.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(88, 8, 8, 'Steamed Rice', 'Rice & Bread', 'Fresh steamed rice', 150.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(89, 9, 9, 'Steamed Rice', 'Rice & Bread', 'Fresh steamed rice', 150.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(90, 10, 10, 'Steamed Rice', 'Rice & Bread', 'Fresh steamed rice', 150.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(91, 1, 1, 'Chicken Biryani', 'Rice & Bread', 'Aromatic chicken biryani', 450.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(92, 2, 2, 'Chicken Biryani', 'Rice & Bread', 'Aromatic chicken biryani', 450.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(93, 3, 3, 'Chicken Biryani', 'Rice & Bread', 'Aromatic chicken biryani', 450.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(94, 4, 4, 'Chicken Biryani', 'Rice & Bread', 'Aromatic chicken biryani', 450.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(95, 5, 5, 'Chicken Biryani', 'Rice & Bread', 'Aromatic chicken biryani', 450.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(96, 6, 6, 'Chicken Biryani', 'Rice & Bread', 'Aromatic chicken biryani', 450.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(97, 7, 7, 'Chicken Biryani', 'Rice & Bread', 'Aromatic chicken biryani', 450.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(98, 8, 8, 'Chicken Biryani', 'Rice & Bread', 'Aromatic chicken biryani', 450.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(99, 9, 9, 'Chicken Biryani', 'Rice & Bread', 'Aromatic chicken biryani', 450.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(100, 10, 10, 'Chicken Biryani', 'Rice & Bread', 'Aromatic chicken biryani', 450.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(101, 1, 1, 'Green Salad', 'Salad', 'Fresh seasonal salad', 120.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(102, 2, 2, 'Green Salad', 'Salad', 'Fresh seasonal salad', 120.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(103, 3, 3, 'Green Salad', 'Salad', 'Fresh seasonal salad', 120.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(104, 4, 4, 'Green Salad', 'Salad', 'Fresh seasonal salad', 120.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(105, 5, 5, 'Green Salad', 'Salad', 'Fresh seasonal salad', 120.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(106, 6, 6, 'Green Salad', 'Salad', 'Fresh seasonal salad', 120.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(107, 7, 7, 'Green Salad', 'Salad', 'Fresh seasonal salad', 120.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(108, 8, 8, 'Green Salad', 'Salad', 'Fresh seasonal salad', 120.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(109, 9, 9, 'Green Salad', 'Salad', 'Fresh seasonal salad', 120.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(110, 10, 10, 'Green Salad', 'Salad', 'Fresh seasonal salad', 120.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(111, 1, 1, 'Gulab Jamun', 'Desserts', 'Traditional sweet dessert', 180.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(112, 2, 2, 'Gulab Jamun', 'Desserts', 'Traditional sweet dessert', 180.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(113, 3, 3, 'Gulab Jamun', 'Desserts', 'Traditional sweet dessert', 180.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(114, 4, 4, 'Gulab Jamun', 'Desserts', 'Traditional sweet dessert', 180.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(115, 5, 5, 'Gulab Jamun', 'Desserts', 'Traditional sweet dessert', 180.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(116, 6, 6, 'Gulab Jamun', 'Desserts', 'Traditional sweet dessert', 180.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(117, 7, 7, 'Gulab Jamun', 'Desserts', 'Traditional sweet dessert', 180.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(118, 8, 8, 'Gulab Jamun', 'Desserts', 'Traditional sweet dessert', 180.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(119, 9, 9, 'Gulab Jamun', 'Desserts', 'Traditional sweet dessert', 180.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(120, 10, 10, 'Gulab Jamun', 'Desserts', 'Traditional sweet dessert', 180.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(121, 1, 1, 'Kheer', 'Desserts', 'Rice pudding', 160.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(122, 2, 2, 'Kheer', 'Desserts', 'Rice pudding', 160.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(123, 3, 3, 'Kheer', 'Desserts', 'Rice pudding', 160.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(124, 4, 4, 'Kheer', 'Desserts', 'Rice pudding', 160.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(125, 5, 5, 'Kheer', 'Desserts', 'Rice pudding', 160.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(126, 6, 6, 'Kheer', 'Desserts', 'Rice pudding', 160.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(127, 7, 7, 'Kheer', 'Desserts', 'Rice pudding', 160.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(128, 8, 8, 'Kheer', 'Desserts', 'Rice pudding', 160.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(129, 9, 9, 'Kheer', 'Desserts', 'Rice pudding', 160.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(130, 10, 10, 'Kheer', 'Desserts', 'Rice pudding', 160.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(131, 1, 1, 'Milk Tea', 'Tea & Coffee', 'Fresh milk tea', 80.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(132, 2, 2, 'Milk Tea', 'Tea & Coffee', 'Fresh milk tea', 80.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(133, 3, 3, 'Milk Tea', 'Tea & Coffee', 'Fresh milk tea', 80.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(134, 4, 4, 'Milk Tea', 'Tea & Coffee', 'Fresh milk tea', 80.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(135, 5, 5, 'Milk Tea', 'Tea & Coffee', 'Fresh milk tea', 80.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(136, 6, 6, 'Milk Tea', 'Tea & Coffee', 'Fresh milk tea', 80.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(137, 7, 7, 'Milk Tea', 'Tea & Coffee', 'Fresh milk tea', 80.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(138, 8, 8, 'Milk Tea', 'Tea & Coffee', 'Fresh milk tea', 80.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(139, 9, 9, 'Milk Tea', 'Tea & Coffee', 'Fresh milk tea', 80.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(140, 10, 10, 'Milk Tea', 'Tea & Coffee', 'Fresh milk tea', 80.00, NULL, 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53');

-- --------------------------------------------------------

--
-- Table structure for table `food_orders`
--

CREATE TABLE `food_orders` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `event_id` int(10) UNSIGNED NOT NULL,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` varchar(50) NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(10) UNSIGNED NOT NULL,
  `booking_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `payment_method` enum('eSewa','Cash / Pay at Venue') NOT NULL,
  `transaction_id` varchar(255) DEFAULT NULL,
  `status` enum('Pending','Paid','Failed','Refunded') NOT NULL DEFAULT 'Pending',
  `gateway_response` longtext DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `booking_id`, `user_id`, `amount`, `payment_method`, `transaction_id`, `status`, `gateway_response`, `paid_at`, `created_at`, `updated_at`) VALUES
(1, 1, 3, 42000.00, 'Cash / Pay at Venue', 'CASH-CONFIRMED-BK20260922090243588', 'Paid', NULL, '2026-12-21 20:00:43', '2026-10-06 00:51:54', '2026-12-21 14:15:43'),
(2, 2, 4, 163000.00, 'Cash / Pay at Venue', NULL, 'Pending', NULL, NULL, '2026-12-22 02:17:27', '2026-12-22 02:17:48');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `firstname` varchar(100) NOT NULL,
  `lastname` varchar(100) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `role` enum('admin','user') NOT NULL DEFAULT 'user',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `firstname`, `lastname`, `email`, `password`, `phone`, `address`, `profile_image`, `role`, `is_active`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 'Admin', 'EventSphere', 'admin@eventsphere.local', '$2y$12$OTA7WVRAql1ezy9jx0IxG.jLGr9731jgiT0ktT5bXy4bUCK8cXA86', NULL, NULL, NULL, 'admin', 1, '2026-12-22 09:41:33', '2026-09-18 01:44:53', '2026-12-22 03:56:33'),
(2, 'Demo', 'User', 'user@eventsphere.local', '$2y$12$MKFyad.5YZ2cNjtTb86NW.4E0ZNE.Jg5eb6OMj3N0w.Qf3QxpJVua', NULL, NULL, NULL, 'user', 1, NULL, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(3, 'Nikesh', 'Manandhar', 'nikeshmanandhar04@gmail.com', '$2y$10$rqR5GHWYKy287AfY9Q0i0u8UgjTUanCGAo7Nmzar/4dnfakTEA86S', NULL, NULL, NULL, 'user', 1, '2026-12-21 08:12:21', '2026-09-22 03:14:42', '2026-12-21 02:27:21'),
(4, 'Nikesh', 'Manandhar', 'nikeshmanandhar0@gmail.com', '$2y$10$yfY3YBCWN2N4tnbYUflBdOM.TNxeMdrEj3BULUldvx0n3/hWIXGna', NULL, NULL, NULL, 'user', 1, '2026-12-22 09:42:02', '2026-12-21 14:14:01', '2026-12-22 03:57:02');

-- --------------------------------------------------------

--

-- In-app customer notifications
CREATE TABLE `notifications` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int(10) UNSIGNED NOT NULL,
  `booking_id` int(10) UNSIGNED DEFAULT NULL,
  `title` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(40) NOT NULL DEFAULT 'booking',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_notifications_user_read` (`user_id`,`is_read`,`created_at`),
  KEY `idx_notifications_booking` (`booking_id`),
  CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_notifications_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Table structure for table `venues`
--

CREATE TABLE `venues` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `location` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `capacity` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `image` varchar(255) DEFAULT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `venues`
--

INSERT INTO `venues` (`id`, `name`, `location`, `description`, `capacity`, `price`, `image`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Banepa Party Venue', 'Banepa, Kavrepalanchok, Nepal', 'Elegant venue for weddings, birthdays, receptions and private celebrations.', 500, 50000.00, 'banepa-party-venue.jpg', 'Active', '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(2, 'Sunrise Banquet', 'Banepa, Kavrepalanchok, Nepal', 'Modern banquet venue suitable for weddings, receptions and corporate events.', 400, 45000.00, 'sunrise-banquet.jpg', 'Active', '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(3, 'Kayastha Banquet', 'Banepa, Kavrepalanchok, Nepal', 'Comfortable banquet venue with flexible arrangements for social and formal events.', 350, 40000.00, 'kayastha.jpg', 'Active', '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(4, 'Smart Party Palace', 'Banepa, Kavrepalanchok, Nepal', 'Professional party palace for celebrations, receptions and special occasions.', 600, 55000.00, 'smart.jpg', 'Active', '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(5, 'Panchakanya Banquet', 'Banepa, Kavrepalanchok, Nepal', 'Spacious venue for weddings, celebrations and corporate functions.', 450, 48000.00, 'panchakanya.jpg', 'Active', '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(6, 'Araniko Banquet', 'Banepa, Kavrepalanchok, Nepal', 'Convenient banquet venue for weddings, parties and community events.', 450, 42000.00, 'araniko-banquet.jpg', 'Active', '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(7, 'Gaganchumbi Party Palace', 'Banepa, Kavrepalanchok, Nepal', 'Stylish event venue for weddings, birthdays, receptions and private functions.', 500, 47000.00, 'gaganchumbi-party.jpg', 'Active', '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(8, 'Bhairabkunda Party Palace', 'Banepa, Kavrepalanchok, Nepal', 'Flexible event space for family celebrations and formal gatherings.', 350, 38000.00, 'bhairabkunda-party-palace.jpg', 'Active', '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(9, 'Punyamata Banquet', 'Banepa, Kavrepalanchok, Nepal', 'Well-equipped banquet venue for celebrations, receptions and meetings.', 400, 43000.00, 'punyamata.jpg', 'Active', '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(10, 'Sopu Hitti Event Venue', 'Banepa, Kavrepalanchok, Nepal', 'Versatile venue for weddings, birthdays, parties and other special events.', 300, 35000.00, 'sopu-hitti.jpg', 'Active', '2026-09-18 01:44:53', '2026-09-18 01:44:53');

-- --------------------------------------------------------

--
-- Table structure for table `venue_services`
--

CREATE TABLE `venue_services` (
  `id` int(10) UNSIGNED NOT NULL,
  `venue_id` int(10) UNSIGNED NOT NULL,
  `event_type_id` int(10) UNSIGNED DEFAULT NULL,
  `service_type` varchar(100) NOT NULL,
  `service_name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `pricing_unit` enum('flat','per_guest','per_person') NOT NULL DEFAULT 'flat',
  `icon` varchar(100) DEFAULT NULL,
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `venue_services`
--

INSERT INTO `venue_services` (`id`, `venue_id`, `service_type`, `service_name`, `description`, `price`, `pricing_unit`, `icon`, `is_available`, `created_at`, `updated_at`) VALUES
(1, 1, 'Decoration', 'Basic Decoration', 'Standard stage and table decoration', 12000.00, 'flat', 'fa-solid fa-wand-magic-sparkles', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(2, 1, 'Music & Sound', 'Sound System', 'Professional event sound setup', 10000.00, 'flat', 'fa-solid fa-volume-high', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(3, 1, 'Photography', 'Event Photography', 'Professional event photography coverage', 15000.00, 'flat', 'fa-solid fa-camera', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(4, 1, 'Lighting', 'Ambient Lighting', 'Decorative event lighting', 8000.00, 'flat', 'fa-solid fa-lightbulb', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(5, 1, 'Other', 'Welcome Drinks Service', 'Welcome drinks arrangement service', 5000.00, 'flat', 'fa-solid fa-glass-water', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(6, 2, 'Decoration', 'Basic Decoration', 'Standard stage and table decoration', 12000.00, 'flat', 'fa-solid fa-wand-magic-sparkles', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(7, 2, 'Music & Sound', 'Sound System', 'Professional event sound setup', 10000.00, 'flat', 'fa-solid fa-volume-high', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(8, 2, 'Photography', 'Event Photography', 'Professional event photography coverage', 15000.00, 'flat', 'fa-solid fa-camera', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(9, 2, 'Lighting', 'Ambient Lighting', 'Decorative event lighting', 8000.00, 'flat', 'fa-solid fa-lightbulb', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(10, 2, 'Other', 'Welcome Drinks Service', 'Welcome drinks arrangement service', 5000.00, 'flat', 'fa-solid fa-glass-water', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(11, 3, 'Decoration', 'Basic Decoration', 'Standard stage and table decoration', 12000.00, 'flat', 'fa-solid fa-wand-magic-sparkles', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(12, 3, 'Music & Sound', 'Sound System', 'Professional event sound setup', 10000.00, 'flat', 'fa-solid fa-volume-high', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(13, 3, 'Photography', 'Event Photography', 'Professional event photography coverage', 15000.00, 'flat', 'fa-solid fa-camera', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(14, 3, 'Lighting', 'Ambient Lighting', 'Decorative event lighting', 8000.00, 'flat', 'fa-solid fa-lightbulb', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(15, 3, 'Other', 'Welcome Drinks Service', 'Welcome drinks arrangement service', 5000.00, 'flat', 'fa-solid fa-glass-water', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(16, 4, 'Decoration', 'Basic Decoration', 'Standard stage and table decoration', 12000.00, 'flat', 'fa-solid fa-wand-magic-sparkles', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(17, 4, 'Music & Sound', 'Sound System', 'Professional event sound setup', 10000.00, 'flat', 'fa-solid fa-volume-high', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(18, 4, 'Photography', 'Event Photography', 'Professional event photography coverage', 15000.00, 'flat', 'fa-solid fa-camera', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(19, 4, 'Lighting', 'Ambient Lighting', 'Decorative event lighting', 8000.00, 'flat', 'fa-solid fa-lightbulb', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(20, 4, 'Other', 'Welcome Drinks Service', 'Welcome drinks arrangement service', 5000.00, 'flat', 'fa-solid fa-glass-water', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(21, 5, 'Decoration', 'Basic Decoration', 'Standard stage and table decoration', 12000.00, 'flat', 'fa-solid fa-wand-magic-sparkles', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(22, 5, 'Music & Sound', 'Sound System', 'Professional event sound setup', 10000.00, 'flat', 'fa-solid fa-volume-high', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(23, 5, 'Photography', 'Event Photography', 'Professional event photography coverage', 15000.00, 'flat', 'fa-solid fa-camera', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(24, 5, 'Lighting', 'Ambient Lighting', 'Decorative event lighting', 8000.00, 'flat', 'fa-solid fa-lightbulb', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(25, 5, 'Other', 'Welcome Drinks Service', 'Welcome drinks arrangement service', 5000.00, 'flat', 'fa-solid fa-glass-water', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(26, 6, 'Decoration', 'Basic Decoration', 'Standard stage and table decoration', 12000.00, 'flat', 'fa-solid fa-wand-magic-sparkles', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(27, 6, 'Music & Sound', 'Sound System', 'Professional event sound setup', 10000.00, 'flat', 'fa-solid fa-volume-high', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(28, 6, 'Photography', 'Event Photography', 'Professional event photography coverage', 15000.00, 'flat', 'fa-solid fa-camera', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(29, 6, 'Lighting', 'Ambient Lighting', 'Decorative event lighting', 8000.00, 'flat', 'fa-solid fa-lightbulb', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(30, 6, 'Other', 'Welcome Drinks Service', 'Welcome drinks arrangement service', 5000.00, 'flat', 'fa-solid fa-glass-water', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(31, 7, 'Decoration', 'Basic Decoration', 'Standard stage and table decoration', 12000.00, 'flat', 'fa-solid fa-wand-magic-sparkles', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(32, 7, 'Music & Sound', 'Sound System', 'Professional event sound setup', 10000.00, 'flat', 'fa-solid fa-volume-high', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(33, 7, 'Photography', 'Event Photography', 'Professional event photography coverage', 15000.00, 'flat', 'fa-solid fa-camera', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(34, 7, 'Lighting', 'Ambient Lighting', 'Decorative event lighting', 8000.00, 'flat', 'fa-solid fa-lightbulb', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(35, 7, 'Other', 'Welcome Drinks Service', 'Welcome drinks arrangement service', 5000.00, 'flat', 'fa-solid fa-glass-water', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(36, 8, 'Decoration', 'Basic Decoration', 'Standard stage and table decoration', 12000.00, 'flat', 'fa-solid fa-wand-magic-sparkles', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(37, 8, 'Music & Sound', 'Sound System', 'Professional event sound setup', 10000.00, 'flat', 'fa-solid fa-volume-high', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(38, 8, 'Photography', 'Event Photography', 'Professional event photography coverage', 15000.00, 'flat', 'fa-solid fa-camera', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(39, 8, 'Lighting', 'Ambient Lighting', 'Decorative event lighting', 8000.00, 'flat', 'fa-solid fa-lightbulb', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(40, 8, 'Other', 'Welcome Drinks Service', 'Welcome drinks arrangement service', 5000.00, 'flat', 'fa-solid fa-glass-water', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(41, 9, 'Decoration', 'Basic Decoration', 'Standard stage and table decoration', 12000.00, 'flat', 'fa-solid fa-wand-magic-sparkles', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(42, 9, 'Music & Sound', 'Sound System', 'Professional event sound setup', 10000.00, 'flat', 'fa-solid fa-volume-high', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(43, 9, 'Photography', 'Event Photography', 'Professional event photography coverage', 15000.00, 'flat', 'fa-solid fa-camera', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(44, 9, 'Lighting', 'Ambient Lighting', 'Decorative event lighting', 8000.00, 'flat', 'fa-solid fa-lightbulb', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(45, 9, 'Other', 'Welcome Drinks Service', 'Welcome drinks arrangement service', 5000.00, 'flat', 'fa-solid fa-glass-water', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(46, 10, 'Decoration', 'Basic Decoration', 'Standard stage and table decoration', 12000.00, 'flat', 'fa-solid fa-wand-magic-sparkles', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(47, 10, 'Music & Sound', 'Sound System', 'Professional event sound setup', 10000.00, 'flat', 'fa-solid fa-volume-high', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(48, 10, 'Photography', 'Event Photography', 'Professional event photography coverage', 15000.00, 'flat', 'fa-solid fa-camera', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(49, 10, 'Lighting', 'Ambient Lighting', 'Decorative event lighting', 8000.00, 'flat', 'fa-solid fa-lightbulb', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53'),
(50, 10, 'Other', 'Welcome Drinks Service', 'Welcome drinks arrangement service', 5000.00, 'flat', 'fa-solid fa-glass-water', 1, '2026-09-18 01:44:53', '2026-09-18 01:44:53');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `booking_reference` (`booking_reference`),
  ADD KEY `fk_booking_event_type` (`event_type_id`),
  ADD KEY `idx_booking_user` (`user_id`),
  ADD KEY `idx_booking_event` (`event_id`),
  ADD KEY `idx_booking_venue_date` (`venue_id`,`event_date`),
  ADD KEY `idx_booking_status` (`booking_status`),
  ADD KEY `idx_payment_status` (`payment_status`);

--
-- Indexes for table `booking_event_services`
--
ALTER TABLE `booking_event_services`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_booking_event_service` (`booking_id`,`event_service_id`),
  ADD KEY `fk_bes_service` (`event_service_id`);

--
-- Indexes for table `booking_food_items`
--
ALTER TABLE `booking_food_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_booking_food` (`booking_id`,`food_item_id`),
  ADD KEY `idx_booking_food_item` (`food_item_id`);

--
-- Indexes for table `booking_services`
--
ALTER TABLE `booking_services`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_booking_service` (`booking_id`,`service_id`),
  ADD KEY `idx_booking_service_item` (`service_id`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_contact_status` (`status`);

--
-- Indexes for table `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_events_category` (`category_id`),
  ADD KEY `idx_events_type` (`event_type_id`),
  ADD KEY `idx_events_venue` (`venue_id`),
  ADD KEY `idx_events_status_date` (`status`,`event_date`);

--
-- Indexes for table `event_categories`
--
ALTER TABLE `event_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `event_services`
--
ALTER TABLE `event_services`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_event_services_event` (`event_id`),
  ADD KEY `idx_event_services_type` (`event_type_id`),
  ADD KEY `idx_event_services_available` (`is_available`);

--
-- Indexes for table `event_types`
--
ALTER TABLE `event_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_feedback_user_venue` (`user_id`,`venue_id`),
  ADD KEY `fk_feedback_venue` (`venue_id`),
  ADD KEY `fk_feedback_booking` (`booking_id`);

--
-- Indexes for table `food_items`
--
ALTER TABLE `food_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_food_venue` (`venue_id`),
  ADD KEY `idx_food_event` (`event_id`),
  ADD KEY `idx_food_available` (`is_available`),
  ADD KEY `idx_food_category` (`category`);

--
-- Indexes for table `food_orders`
--
ALTER TABLE `food_orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_food_orders_user` (`user_id`),
  ADD KEY `fk_food_orders_event` (`event_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `transaction_id` (`transaction_id`),
  ADD KEY `idx_payment_booking` (`booking_id`),
  ADD KEY `idx_payment_user` (`user_id`),
  ADD KEY `idx_payment_status` (`status`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_users_role` (`role`),
  ADD KEY `idx_users_active` (`is_active`);

--
-- Indexes for table `venues`
--
ALTER TABLE `venues`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_venues_status` (`status`),
  ADD KEY `idx_venues_location` (`location`);

--
-- Indexes for table `venue_services`
--
ALTER TABLE `venue_services`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_services_venue` (`venue_id`),
  ADD KEY `idx_services_event_type` (`event_type_id`),
  ADD KEY `idx_services_type` (`service_type`),
  ADD KEY `idx_services_available` (`is_available`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `booking_event_services`
--
ALTER TABLE `booking_event_services`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `booking_food_items`
--
ALTER TABLE `booking_food_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `booking_services`
--
ALTER TABLE `booking_services`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `events`
--
ALTER TABLE `events`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `event_categories`
--
ALTER TABLE `event_categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `event_services`
--
ALTER TABLE `event_services`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=51;

--
-- AUTO_INCREMENT for table `event_types`
--
ALTER TABLE `event_types`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `food_items`
--
ALTER TABLE `food_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=141;

--
-- AUTO_INCREMENT for table `food_orders`
--
ALTER TABLE `food_orders`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `venues`
--
ALTER TABLE `venues`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `venue_services`
--
ALTER TABLE `venue_services`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=51;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `fk_booking_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_booking_event_type` FOREIGN KEY (`event_type_id`) REFERENCES `event_types` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_booking_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_booking_venue` FOREIGN KEY (`venue_id`) REFERENCES `venues` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `booking_event_services`
--
ALTER TABLE `booking_event_services`
  ADD CONSTRAINT `fk_bes_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_bes_service` FOREIGN KEY (`event_service_id`) REFERENCES `event_services` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `booking_food_items`
--
ALTER TABLE `booking_food_items`
  ADD CONSTRAINT `fk_booking_food_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_booking_food_item` FOREIGN KEY (`food_item_id`) REFERENCES `food_items` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `booking_services`
--
ALTER TABLE `booking_services`
  ADD CONSTRAINT `fk_booking_service` FOREIGN KEY (`service_id`) REFERENCES `venue_services` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_booking_service_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `events`
--
ALTER TABLE `events`
  ADD CONSTRAINT `fk_events_category` FOREIGN KEY (`category_id`) REFERENCES `event_categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_events_type` FOREIGN KEY (`event_type_id`) REFERENCES `event_types` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_events_venue` FOREIGN KEY (`venue_id`) REFERENCES `venues` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `event_services`
--
ALTER TABLE `event_services`
  ADD CONSTRAINT `fk_event_services_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_event_services_type` FOREIGN KEY (`event_type_id`) REFERENCES `event_types` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `feedback`
--
ALTER TABLE `feedback`
  ADD CONSTRAINT `fk_feedback_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_feedback_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_feedback_venue` FOREIGN KEY (`venue_id`) REFERENCES `venues` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `food_items`
--
ALTER TABLE `food_items`
  ADD CONSTRAINT `fk_food_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_food_venue` FOREIGN KEY (`venue_id`) REFERENCES `venues` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `food_orders`
--
ALTER TABLE `food_orders`
  ADD CONSTRAINT `fk_food_orders_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_food_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payment_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_payment_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `venue_services`
--
ALTER TABLE `venue_services`
  ADD CONSTRAINT `fk_service_venue` FOREIGN KEY (`venue_id`) REFERENCES `venues` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_venue_services_type` FOREIGN KEY (`event_type_id`) REFERENCES `event_types` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
