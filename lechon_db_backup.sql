-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 27, 2026 at 04:45 AM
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
-- Database: `lechon_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `entity_type` varchar(50) DEFAULT NULL,
  `entity_id` bigint(20) UNSIGNED DEFAULT NULL,
  `details` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`details`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `anomaly_alerts`
--

CREATE TABLE `anomaly_alerts` (
  `alert_id` int(11) NOT NULL,
  `alert_type` varchar(50) NOT NULL,
  `alert_level` enum('CRITICAL','HIGH','MEDIUM','LOW') DEFAULT 'MEDIUM',
  `description` text NOT NULL,
  `affected_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`affected_data`)),
  `action_taken` varchar(255) DEFAULT NULL,
  `resolved_by` int(11) DEFAULT NULL,
  `resolved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `api_tokens`
--

CREATE TABLE `api_tokens` (
  `token_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token_hash` varchar(64) NOT NULL,
  `token_name` varchar(100) DEFAULT NULL,
  `scopes` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`scopes`)),
  `is_active` tinyint(1) DEFAULT 1,
  `expires_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `attendance_date` date NOT NULL,
  `check_in_time` time DEFAULT NULL,
  `break_start` time DEFAULT NULL,
  `break_end` time DEFAULT NULL,
  `check_out_time` time DEFAULT NULL,
  `status` enum('present','absent','late','half_day','on_leave') DEFAULT 'absent',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `late_minutes` int(11) DEFAULT 0,
  `overtime_hours` decimal(5,2) DEFAULT 0.00,
  `hr_status` enum('pending','approved','rejected') DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `employee_id`, `attendance_date`, `check_in_time`, `break_start`, `break_end`, `check_out_time`, `status`, `notes`, `created_at`, `updated_at`, `latitude`, `longitude`, `ip_address`, `late_minutes`, `overtime_hours`, `hr_status`) VALUES
(2, 7, '2026-02-10', '00:13:00', NULL, NULL, '12:13:00', 'present', 'Manual Submission Reason: asd\nProof Path: ../uploads/attendance_proofs/proof_att_7_1770653595.png', '2026-02-09 16:13:15', '2026-02-10 14:41:25', NULL, NULL, NULL, 0, 0.00, 'approved'),
(8, 2, '2025-02-01', '09:00:00', NULL, NULL, '17:00:00', 'present', NULL, '2026-02-10 14:08:05', '2026-02-10 14:08:05', NULL, NULL, NULL, 0, 0.00, 'approved'),
(9, 2, '2025-02-02', '09:00:00', NULL, NULL, '17:00:00', 'present', NULL, '2026-02-10 14:08:05', '2026-02-10 14:08:05', NULL, NULL, NULL, 0, 0.00, 'approved'),
(10, 2, '2025-02-03', '09:30:00', NULL, NULL, '17:00:00', 'present', NULL, '2026-02-10 14:08:05', '2026-02-10 14:08:05', NULL, NULL, NULL, 0, 0.00, 'approved'),
(11, 2, '2025-02-04', '09:00:00', NULL, NULL, '17:00:00', 'present', NULL, '2026-02-10 14:08:05', '2026-02-10 14:08:05', NULL, NULL, NULL, 0, 0.00, 'approved'),
(12, 2, '2025-02-05', '09:00:00', NULL, NULL, '17:00:00', 'present', NULL, '2026-02-10 14:08:05', '2026-02-10 14:08:05', NULL, NULL, NULL, 0, 0.00, 'approved'),
(13, 3, '2025-02-01', '08:00:00', NULL, NULL, '17:00:00', 'present', NULL, '2026-02-10 14:08:05', '2026-02-10 14:08:05', NULL, NULL, NULL, 0, 0.00, 'approved'),
(14, 3, '2025-02-02', '07:45:00', NULL, NULL, '17:30:00', 'present', NULL, '2026-02-10 14:08:05', '2026-02-10 14:08:05', NULL, NULL, NULL, 0, 0.00, 'approved'),
(15, 3, '2025-02-03', '08:30:00', NULL, NULL, '17:00:00', 'present', NULL, '2026-02-10 14:08:05', '2026-02-10 14:08:05', NULL, NULL, NULL, 0, 0.00, 'approved'),
(16, 3, '2025-02-04', '08:00:00', NULL, NULL, '18:00:00', 'present', NULL, '2026-02-10 14:08:05', '2026-02-10 14:08:05', NULL, NULL, NULL, 0, 0.00, 'approved'),
(17, 3, '2025-02-05', '08:15:00', NULL, NULL, '17:00:00', 'present', NULL, '2026-02-10 14:08:05', '2026-02-10 14:08:05', NULL, NULL, NULL, 0, 0.00, 'approved'),
(18, 11, '2026-02-10', '10:00:00', NULL, NULL, '18:40:00', 'present', 'Manual Submission Reason: asd\nProof Path: ../uploads/attendance_proofs/proof_att_11_1770734422.png', '2026-02-10 14:40:22', '2026-02-10 14:40:36', NULL, NULL, NULL, 0, 0.00, 'approved'),
(19, 12, '2026-02-12', '10:00:00', NULL, NULL, '17:00:00', 'present', 'Manual Submission Reason: asasd\nProof Path: ../uploads/attendance_proofs/proof_att_12_1770877515.png', '2026-02-12 06:25:15', '2026-02-12 06:25:58', NULL, NULL, NULL, 0, 0.00, 'approved'),
(20, 13, '2026-02-12', '10:00:00', NULL, NULL, '17:00:00', 'present', 'Manual Submission Reason: asdasdasdasdasd\nProof Path: ../uploads/attendance_proofs/proof_att_13_1770877917.png', '2026-02-12 06:31:57', '2026-02-12 06:32:11', NULL, NULL, NULL, 0, 0.00, 'approved'),
(21, 16, '2026-02-12', '10:00:00', NULL, NULL, '19:00:00', 'present', 'Manual Submission Reason: asdasd\nProof Path: ../uploads/attendance_proofs/proof_att_16_1770879144.png', '2026-02-12 06:52:24', '2026-02-12 06:52:37', NULL, NULL, NULL, 0, 0.00, 'approved'),
(22, 17, '2026-02-12', '10:00:00', NULL, NULL, '19:00:00', 'present', 'Manual Submission Reason: asdasd\nProof Path: ../uploads/attendance_proofs/proof_att_17_1770880454.png', '2026-02-12 07:14:14', '2026-02-12 07:14:49', NULL, NULL, NULL, 0, 0.00, 'approved'),
(23, 7, '2026-02-17', '10:52:00', NULL, NULL, '19:52:00', 'present', 'Manual Submission Reason: asdasd\nProof Path: ../uploads/attendance_proofs/proof_att_7_1771329130.png', '2026-02-17 11:52:10', '2026-02-17 11:52:21', NULL, NULL, NULL, 0, 0.00, 'approved'),
(24, 18, '2026-03-17', '10:00:00', NULL, NULL, '21:30:00', 'present', 'Manual Submission Reason: asdasd\nProof Path: ../uploads/attendance_proofs/proof_att_18_1773754168.jpg', '2026-03-17 13:29:28', '2026-03-17 13:29:47', NULL, NULL, NULL, 0, 0.00, 'approved'),
(25, 19, '2026-03-17', '10:00:00', NULL, NULL, '21:00:00', 'present', 'Manual Submission Reason: asdasd\nProof Path: ../uploads/attendance_proofs/proof_att_19_1773755431.jpg', '2026-03-17 13:50:31', '2026-03-17 13:50:42', NULL, NULL, NULL, 0, 0.00, 'approved');

-- --------------------------------------------------------

--
-- Table structure for table `audit_log`
--

CREATE TABLE `audit_log` (
  `log_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `table_name` varchar(100) NOT NULL,
  `record_id` int(11) DEFAULT NULL,
  `old_value` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_value`)),
  `new_value` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_value`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `status` enum('success','failure') DEFAULT 'success',
  `error_message` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) DEFAULT NULL,
  `module` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `module`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 9, 'USER_ROLE_ASSIGNED', 'users', 'Assigned role to user ID 14', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-02-17 11:36:45'),
(2, 9, 'USER_ROLE_ASSIGNED', 'users', 'Assigned role to user ID 15', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-02-17 11:37:46'),
(3, 9, 'USER_ROLE_ASSIGNED', 'users', 'Assigned role to user ID 15', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-02-17 11:38:05'),
(4, 9, 'ROLE_UPDATED', 'roles', 'Updated role super_admin (ID 1) with 61 permissions', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-25 05:59:02');

-- --------------------------------------------------------

--
-- Table structure for table `bill_of_materials`
--

CREATE TABLE `bill_of_materials` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `material_id` int(11) NOT NULL,
  `quantity_needed` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `business_events`
--

CREATE TABLE `business_events` (
  `event_id` int(11) NOT NULL,
  `event_name` varchar(100) NOT NULL,
  `event_date` date NOT NULL,
  `event_type` enum('holiday','promotion','special_event','maintenance','seasonal') NOT NULL,
  `impact_multiplier` decimal(3,2) DEFAULT 1.00,
  `affected_products` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`affected_products`)),
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `business_events`
--

INSERT INTO `business_events` (`event_id`, `event_name`, `event_date`, `event_type`, `impact_multiplier`, `affected_products`, `description`, `is_active`, `created_at`) VALUES
(1, 'New Year Holiday', '2026-01-01', 'holiday', 0.50, '[\"1\",\"2\",\"3\"]', 'Philippine National Holiday', 1, '2026-03-11 02:34:29'),
(2, 'Sinulog Festival', '2026-01-18', 'seasonal', 1.50, '[\"1\",\"2\"]', 'Visayan celebration - increased demand for lechon', 1, '2026-03-11 02:34:29'),
(3, 'Valentines Day', '2026-02-14', 'seasonal', 1.30, '[\"1\",\"2\",\"21\"]', 'Special occasion, higher orders', 1, '2026-03-11 02:34:29'),
(4, 'Holy Week', '2026-04-12', 'holiday', 0.30, '[\"1\",\"2\",\"3\"]', 'Extended holiday period', 1, '2026-03-11 02:34:29'),
(5, 'Summer Season Start', '2026-06-01', 'seasonal', 1.40, '[\"1\",\"2\",\"3\"]', 'Increased catering events', 1, '2026-03-11 02:34:29'),
(6, 'Christmas Season', '2026-12-01', 'seasonal', 2.00, '[\"1\",\"2\",\"3\",\"4\",\"5\"]', 'Highest demand period - early prep needed', 1, '2026-03-11 02:34:29'),
(7, 'New Year Holiday', '2026-01-01', 'holiday', 0.50, '[\"1\",\"2\",\"3\"]', 'Philippine National Holiday', 1, '2026-03-11 02:36:10'),
(8, 'Sinulog Festival', '2026-01-18', 'seasonal', 1.50, '[\"1\",\"2\"]', 'Visayan celebration - increased demand for lechon', 1, '2026-03-11 02:36:10'),
(9, 'Valentines Day', '2026-02-14', 'seasonal', 1.30, '[\"1\",\"2\",\"21\"]', 'Special occasion, higher orders', 1, '2026-03-11 02:36:10'),
(10, 'Holy Week', '2026-04-12', 'holiday', 0.30, '[\"1\",\"2\",\"3\"]', 'Extended holiday period', 1, '2026-03-11 02:36:10'),
(11, 'Summer Season Start', '2026-06-01', 'seasonal', 1.40, '[\"1\",\"2\",\"3\"]', 'Increased catering events', 1, '2026-03-11 02:36:10'),
(12, 'Christmas Season', '2026-12-01', 'seasonal', 2.00, '[\"1\",\"2\",\"3\",\"4\",\"5\"]', 'Highest demand period - early prep needed', 1, '2026-03-11 02:36:10');

-- --------------------------------------------------------

--
-- Table structure for table `cancellations`
--

CREATE TABLE `cancellations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reservation_id` bigint(20) UNSIGNED DEFAULT NULL,
  `service_request_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reason` enum('Change of mind','Wrong order','Emergency','Other') NOT NULL,
  `other_reason_text` varchar(500) DEFAULT NULL,
  `cancellation_date` datetime NOT NULL DEFAULT current_timestamp(),
  `status` enum('Requested','Cancelled','Rejected') NOT NULL DEFAULT 'Cancelled',
  `rejection_reason` text DEFAULT NULL COMMENT 'Reason provided by admin for rejecting the cancellation',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cancellations`
--

INSERT INTO `cancellations` (`id`, `user_id`, `order_id`, `reservation_id`, `service_request_id`, `reason`, `other_reason_text`, `cancellation_date`, `status`, `rejection_reason`, `created_at`, `updated_at`) VALUES
(1, 9, 81, NULL, NULL, 'Other', 'asdasd', '2026-02-24 21:44:59', 'Requested', NULL, '2026-02-24 13:44:59', '2026-02-24 13:44:59'),
(2, 9, 81, NULL, NULL, 'Other', '', '2026-02-24 21:45:08', 'Requested', NULL, '2026-02-24 13:45:08', '2026-02-24 13:45:08'),
(3, 9, 81, NULL, NULL, 'Other', '', '2026-02-24 21:45:23', 'Requested', NULL, '2026-02-24 13:45:23', '2026-02-24 13:45:23'),
(4, 9, 76, NULL, NULL, 'Other', 'asd', '2026-02-24 21:45:44', 'Cancelled', NULL, '2026-02-24 13:45:44', '2026-02-24 13:45:44'),
(5, 9, 83, NULL, NULL, 'Other', 'asd', '2026-02-24 21:48:25', 'Cancelled', NULL, '2026-02-24 13:48:25', '2026-02-24 13:48:25'),
(6, 9, 84, NULL, NULL, 'Other', '', '2026-02-24 22:08:27', 'Cancelled', NULL, '2026-02-24 14:08:27', '2026-02-24 14:08:27'),
(7, 9, 81, NULL, NULL, 'Other', 'asdasd', '2026-02-24 22:22:21', 'Requested', NULL, '2026-02-24 14:22:21', '2026-02-24 14:22:21'),
(8, 9, 81, NULL, NULL, 'Other', '', '2026-02-24 22:22:25', 'Requested', NULL, '2026-02-24 14:22:25', '2026-02-24 14:22:25'),
(9, 9, 81, NULL, NULL, 'Other', 'asd', '2026-02-24 22:36:40', 'Requested', NULL, '2026-02-24 14:36:40', '2026-02-24 14:36:40'),
(10, 9, 81, NULL, NULL, 'Other', 'asd', '2026-02-24 22:36:44', 'Requested', NULL, '2026-02-24 14:36:44', '2026-02-24 14:36:44'),
(11, 9, 81, NULL, NULL, 'Other', 'asdasd', '2026-02-24 22:37:12', 'Requested', NULL, '2026-02-24 14:37:12', '2026-02-24 14:37:12'),
(12, 9, 81, NULL, NULL, 'Other', 'asdasd', '2026-02-24 22:37:54', 'Requested', NULL, '2026-02-24 14:37:54', '2026-02-24 14:37:54'),
(13, 9, 77, NULL, NULL, 'Other', 'asdasd', '2026-02-24 22:39:32', 'Rejected', 'asd', '2026-02-24 14:39:32', '2026-03-13 05:21:12'),
(14, 9, NULL, 34, NULL, 'Other', 'asdasd', '2026-02-24 23:59:21', 'Cancelled', NULL, '2026-02-24 15:59:21', '2026-02-24 15:59:21'),
(15, 9, 89, NULL, NULL, 'Other', 'asd', '2026-03-13 11:32:22', 'Cancelled', NULL, '2026-03-13 03:32:22', '2026-03-13 03:32:22');

-- --------------------------------------------------------

--
-- Table structure for table `candidates`
--

CREATE TABLE `candidates` (
  `id` int(11) NOT NULL,
  `application_number` varchar(50) NOT NULL,
  `position_id` int(11) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `current_company` varchar(100) DEFAULT NULL,
  `current_position` varchar(100) DEFAULT NULL,
  `years_experience` int(11) DEFAULT NULL,
  `qualifications` text DEFAULT NULL,
  `resume_path` varchar(500) DEFAULT NULL,
  `cover_letter_path` varchar(500) DEFAULT NULL,
  `rating` decimal(3,1) DEFAULT NULL,
  `status` enum('new','reviewed','interviewed','offered','hired','rejected','withdrawn') DEFAULT 'new',
  `interview_date` datetime DEFAULT NULL,
  `interview_notes` text DEFAULT NULL,
  `offer_status` enum('pending','sent','accepted','rejected') DEFAULT 'pending',
  `offer_details` text DEFAULT NULL,
  `source` enum('website','linkedin','job_portal','referral','walk_in') DEFAULT 'website',
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `hired_date` date DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `cart_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `session_id` varchar(100) DEFAULT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `size` varchar(100) DEFAULT NULL,
  `addons` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chat_activity_log`
--

CREATE TABLE `chat_activity_log` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `conversation_id` bigint(20) UNSIGNED NOT NULL,
  `activity_type` enum('assigned','reassigned','escalated','resolved','closed','tagged','status_changed') DEFAULT 'status_changed',
  `user_id` int(11) DEFAULT NULL,
  `action_description` text DEFAULT NULL,
  `old_value` varchar(255) DEFAULT NULL,
  `new_value` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chat_attachments`
--

CREATE TABLE `chat_attachments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `message_id` bigint(20) UNSIGNED NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_type` varchar(50) DEFAULT NULL,
  `file_size` bigint(20) DEFAULT NULL,
  `mime_type` varchar(100) DEFAULT NULL,
  `uploaded_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chat_attachments`
--

INSERT INTO `chat_attachments` (`id`, `message_id`, `file_name`, `file_path`, `file_type`, `file_size`, `mime_type`, `uploaded_by`, `created_at`) VALUES
(1, 6, 'dwas.png', '../uploads/chat_attachments/chat_1_1773895818_4.png', 'png', 886052, 'image/png', 4, '2026-03-19 04:50:18');

-- --------------------------------------------------------

--
-- Table structure for table `chat_conversations`
--

CREATE TABLE `chat_conversations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `customer_id` int(11) NOT NULL,
  `assigned_agent_id` int(11) DEFAULT NULL,
  `order_id` int(11) DEFAULT NULL,
  `refund_id` bigint(20) UNSIGNED DEFAULT NULL,
  `entity_type` enum('general','order','refund') DEFAULT 'general',
  `conversation_type` enum('support','order_tracking','refund_inquiry','complaint') DEFAULT 'support',
  `subject` varchar(255) NOT NULL,
  `status` enum('open','in_progress','resolved','closed') DEFAULT 'open',
  `priority` enum('low','medium','high','urgent') DEFAULT 'medium',
  `is_escalated` tinyint(1) DEFAULT 0,
  `escalated_at` timestamp NULL DEFAULT NULL,
  `escalated_reason` text DEFAULT NULL,
  `first_message_time` timestamp NULL DEFAULT NULL,
  `last_message_time` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `resolved_at` timestamp NULL DEFAULT NULL,
  `satisfaction_rating` int(1) DEFAULT NULL COMMENT '1-5 stars',
  `satisfaction_feedback` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chat_conversations`
--

INSERT INTO `chat_conversations` (`id`, `customer_id`, `assigned_agent_id`, `order_id`, `refund_id`, `entity_type`, `conversation_type`, `subject`, `status`, `priority`, `is_escalated`, `escalated_at`, `escalated_reason`, `first_message_time`, `last_message_time`, `resolved_at`, `satisfaction_rating`, `satisfaction_feedback`, `created_at`, `updated_at`) VALUES
(1, 4, 9, NULL, NULL, 'general', 'support', 'Customer Support Request', 'closed', 'medium', 0, NULL, NULL, '2026-03-19 04:21:24', '2026-03-19 07:25:29', '2026-03-19 07:25:29', NULL, NULL, '2026-03-19 04:21:22', '2026-03-19 07:25:29'),
(2, 4, 9, NULL, NULL, 'general', 'support', 'Customer Support Request', 'in_progress', 'medium', 0, NULL, NULL, '2026-03-19 07:17:05', '2026-03-19 08:35:45', NULL, NULL, NULL, '2026-03-19 07:16:59', '2026-03-19 08:35:45'),
(3, 31, NULL, 109, NULL, 'order', 'order_tracking', 'Support Request', 'in_progress', 'medium', 0, NULL, NULL, '2026-03-23 18:17:04', '2026-03-25 06:06:46', NULL, NULL, NULL, '2026-03-23 18:16:59', '2026-03-25 06:06:46'),
(4, 28, NULL, NULL, NULL, 'general', 'support', 'Customer Support Request', 'open', 'medium', 0, NULL, NULL, NULL, '2026-03-25 14:37:07', NULL, NULL, NULL, '2026-03-25 14:37:07', '2026-03-25 14:37:07');

-- --------------------------------------------------------

--
-- Table structure for table `chat_conversation_metrics`
--

CREATE TABLE `chat_conversation_metrics` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `conversation_id` bigint(20) UNSIGNED NOT NULL,
  `total_messages` int(11) DEFAULT 0,
  `customer_messages` int(11) DEFAULT 0,
  `agent_messages` int(11) DEFAULT 0,
  `total_attachments` int(11) DEFAULT 0,
  `first_response_time` int(11) DEFAULT NULL COMMENT 'seconds until first agent response',
  `average_response_time` int(11) DEFAULT NULL COMMENT 'average seconds between agent responses',
  `conversation_duration` int(11) DEFAULT NULL COMMENT 'total seconds from start to close',
  `customer_satisfaction` int(1) DEFAULT NULL COMMENT '1-5 stars',
  `is_resolved_by_chat` tinyint(1) DEFAULT 0,
  `escalation_count` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chat_messages`
--

CREATE TABLE `chat_messages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `conversation_id` bigint(20) UNSIGNED NOT NULL,
  `sender_id` int(11) NOT NULL,
  `sender_type` enum('customer','agent','system') DEFAULT 'customer',
  `message_text` longtext NOT NULL,
  `message_type` enum('text','image','file','system') DEFAULT 'text',
  `tags` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`tags`)),
  `referenced_order_id` int(11) DEFAULT NULL,
  `referenced_refund_id` bigint(20) UNSIGNED DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chat_messages`
--

INSERT INTO `chat_messages` (`id`, `conversation_id`, `sender_id`, `sender_type`, `message_text`, `message_type`, `tags`, `referenced_order_id`, `referenced_refund_id`, `is_read`, `read_at`, `created_at`, `updated_at`) VALUES
(1, 1, 4, 'customer', 'asd', 'text', NULL, NULL, NULL, 1, '2026-03-19 05:57:28', '2026-03-19 04:21:24', '2026-03-19 05:57:28'),
(2, 1, 4, 'customer', 'ako judoy?', 'text', NULL, NULL, NULL, 1, '2026-03-19 05:57:28', '2026-03-19 04:21:30', '2026-03-19 05:57:28'),
(3, 1, 4, 'customer', 'asd', 'text', NULL, NULL, NULL, 1, '2026-03-19 05:57:28', '2026-03-19 04:27:41', '2026-03-19 05:57:28'),
(4, 1, 4, 'customer', 'asd', 'text', NULL, NULL, NULL, 1, '2026-03-19 05:57:28', '2026-03-19 04:35:58', '2026-03-19 05:57:28'),
(5, 1, 4, 'customer', 'asdasd', 'text', NULL, NULL, NULL, 1, '2026-03-19 05:57:28', '2026-03-19 04:36:00', '2026-03-19 05:57:28'),
(6, 1, 4, 'customer', '[File: dwas.png]', 'file', NULL, NULL, NULL, 1, '2026-03-19 05:57:28', '2026-03-19 04:50:18', '2026-03-19 05:57:28'),
(7, 1, 4, 'customer', 'asddda', 'text', NULL, NULL, NULL, 1, '2026-03-19 05:57:28', '2026-03-19 04:54:50', '2026-03-19 05:57:28'),
(8, 1, 4, 'customer', 'asdsad', 'text', NULL, NULL, NULL, 1, '2026-03-19 05:57:28', '2026-03-19 04:54:54', '2026-03-19 05:57:28'),
(9, 1, 4, 'customer', 'pare?', 'text', NULL, NULL, NULL, 1, '2026-03-19 05:57:28', '2026-03-19 05:29:19', '2026-03-19 05:57:28'),
(10, 1, 4, 'customer', 'hello', 'text', NULL, NULL, NULL, 1, '2026-03-19 05:57:28', '2026-03-19 05:49:29', '2026-03-19 05:57:28'),
(11, 1, 9, 'system', 'Agent assigned to conversation', 'text', NULL, NULL, NULL, 1, '2026-03-19 05:57:48', '2026-03-19 05:57:31', '2026-03-19 05:57:48'),
(12, 1, 9, 'system', 'Agent assigned to conversation', 'text', NULL, NULL, NULL, 1, '2026-03-19 05:57:48', '2026-03-19 05:57:40', '2026-03-19 05:57:48'),
(13, 1, 4, 'customer', 'hello?', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:05:04', '2026-03-19 05:57:55', '2026-03-19 07:05:04'),
(14, 1, 4, 'customer', 'helopooo', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:05:04', '2026-03-19 05:58:16', '2026-03-19 07:05:04'),
(15, 1, 4, 'customer', '???', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:05:04', '2026-03-19 06:31:41', '2026-03-19 07:05:04'),
(16, 1, 4, 'customer', 'bakit walang nag chachat? mahal mo pa ba ako?', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:05:04', '2026-03-19 06:45:46', '2026-03-19 07:05:04'),
(17, 1, 4, 'customer', 'asdasdasda', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:05:04', '2026-03-19 06:49:48', '2026-03-19 07:05:04'),
(18, 1, 4, 'customer', 'asdasd', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:05:04', '2026-03-19 06:59:06', '2026-03-19 07:05:04'),
(19, 1, 4, 'customer', 'bakit ba ayaw gumana? huhuhu', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:05:04', '2026-03-19 06:59:23', '2026-03-19 07:05:04'),
(20, 1, 9, 'agent', 'asd', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:05:38', '2026-03-19 07:05:35', '2026-03-19 07:05:38'),
(21, 1, 4, 'customer', 'asd', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:05:45', '2026-03-19 07:05:41', '2026-03-19 07:05:45'),
(22, 1, 9, 'agent', 'Hello! How can I help you today?', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:05:57', '2026-03-19 07:05:55', '2026-03-19 07:05:57'),
(23, 1, 9, 'agent', 'Could you please provide your order number?', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:06:04', '2026-03-19 07:06:04', '2026-03-19 07:06:04'),
(24, 1, 4, 'customer', '123', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:06:13', '2026-03-19 07:06:08', '2026-03-19 07:06:13'),
(25, 1, 9, 'agent', 'Is there anything else I can assist you with?', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:06:14', '2026-03-19 07:06:13', '2026-03-19 07:06:14'),
(26, 1, 4, 'customer', '123', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:07:11', '2026-03-19 07:06:19', '2026-03-19 07:07:11'),
(27, 1, 9, 'agent', 'Your order is out for delivery.', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:07:11', '2026-03-19 07:07:11', '2026-03-19 07:07:11'),
(28, 1, 9, 'agent', 'Could you please provide your order number?', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:07:34', '2026-03-19 07:07:25', '2026-03-19 07:07:34'),
(29, 1, 9, 'agent', 'aalis tayo sa tunay na mujndo?', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:10:20', '2026-03-19 07:09:49', '2026-03-19 07:10:20'),
(30, 1, 9, 'agent', 'Conversation closed', 'system', NULL, NULL, NULL, 1, '2026-03-19 07:10:20', '2026-03-19 07:10:07', '2026-03-19 07:10:20'),
(31, 1, 4, 'customer', 'awe', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:10:25', '2026-03-19 07:10:23', '2026-03-19 07:10:25'),
(32, 1, 9, 'agent', 'mahal mo b a ako?', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:14:43', '2026-03-19 07:14:37', '2026-03-19 07:14:43'),
(33, 1, 4, 'customer', 'hindi po ate', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:14:47', '2026-03-19 07:14:46', '2026-03-19 07:14:47'),
(34, 2, 4, 'customer', 'asd', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:17:08', '2026-03-19 07:17:05', '2026-03-19 07:17:08'),
(35, 2, 9, 'system', 'Agent assigned to conversation', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:17:59', '2026-03-19 07:17:58', '2026-03-19 07:17:59'),
(36, 2, 9, 'agent', 'Could you please provide your order number?', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:18:02', '2026-03-19 07:18:01', '2026-03-19 07:18:02'),
(37, 2, 4, 'customer', 'ORD-20260317-69B95DB', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:22:31', '2026-03-19 07:22:24', '2026-03-19 07:22:31'),
(38, 2, 9, 'agent', 'Your order is currently being prepared.', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:22:40', '2026-03-19 07:22:40', '2026-03-19 07:22:40'),
(39, 2, 9, 'agent', 'asdd', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:26:07', '2026-03-19 07:25:11', '2026-03-19 07:26:07'),
(40, 2, 9, 'agent', 'asd', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:26:07', '2026-03-19 07:25:14', '2026-03-19 07:26:07'),
(41, 1, 9, 'agent', 'Conversation closed', 'system', NULL, NULL, NULL, 1, '2026-03-19 08:22:40', '2026-03-19 07:25:29', '2026-03-19 08:22:40'),
(42, 2, 9, 'agent', 'hello?', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:27:08', '2026-03-19 07:27:07', '2026-03-19 07:27:08'),
(43, 2, 4, 'customer', 'hello?', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:27:17', '2026-03-19 07:27:15', '2026-03-19 07:27:17'),
(44, 2, 4, 'customer', 'asdasdsad', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:37:46', '2026-03-19 07:37:44', '2026-03-19 07:37:46'),
(45, 2, 9, 'agent', 'asdasdsad', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:37:49', '2026-03-19 07:37:49', '2026-03-19 07:37:49'),
(46, 2, 9, 'agent', 'asdsad', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:53:01', '2026-03-19 07:43:10', '2026-03-19 07:53:01'),
(47, 2, 9, 'agent', 'adssad', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:53:01', '2026-03-19 07:43:11', '2026-03-19 07:53:01'),
(48, 2, 4, 'customer', 'hi?', 'text', NULL, NULL, NULL, 1, '2026-03-19 07:59:19', '2026-03-19 07:53:06', '2026-03-19 07:59:19'),
(49, 2, 9, 'agent', 'asd', 'text', NULL, NULL, NULL, 1, '2026-03-19 08:06:54', '2026-03-19 08:06:52', '2026-03-19 08:06:54'),
(50, 2, 4, 'customer', 'asdad', 'text', NULL, NULL, NULL, 1, '2026-03-19 08:06:57', '2026-03-19 08:06:56', '2026-03-19 08:06:57'),
(51, 2, 4, 'customer', 'asdasda', 'text', NULL, NULL, NULL, 1, '2026-03-19 08:11:37', '2026-03-19 08:11:35', '2026-03-19 08:11:37'),
(52, 2, 4, 'customer', 'asdasda', 'text', NULL, NULL, NULL, 1, '2026-03-19 08:22:50', '2026-03-19 08:11:41', '2026-03-19 08:22:50'),
(53, 2, 4, 'customer', 'asd', 'text', NULL, NULL, NULL, 1, '2026-03-19 08:22:50', '2026-03-19 08:22:29', '2026-03-19 08:22:50'),
(54, 2, 4, 'customer', 'asd', 'text', NULL, NULL, NULL, 1, '2026-03-23 18:05:18', '2026-03-19 08:35:45', '2026-03-23 18:05:18'),
(55, 3, 31, 'customer', 'hello?', 'text', NULL, NULL, NULL, 0, NULL, '2026-03-23 18:17:04', '2026-03-23 18:17:04'),
(56, 3, 31, 'customer', '???', 'text', NULL, NULL, NULL, 0, NULL, '2026-03-23 18:24:31', '2026-03-23 18:24:31'),
(57, 3, 31, 'customer', 'kamusta?', 'text', NULL, NULL, NULL, 0, NULL, '2026-03-23 18:24:43', '2026-03-23 18:24:43'),
(58, 3, 31, 'customer', 'san na yung order ko?', 'text', NULL, NULL, NULL, 0, NULL, '2026-03-25 06:06:46', '2026-03-25 06:06:46');

-- --------------------------------------------------------

--
-- Table structure for table `chat_notifications`
--

CREATE TABLE `chat_notifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `conversation_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `notification_type` enum('new_message','customer_message','agent_message','conversation_update') DEFAULT 'new_message',
  `is_read` tinyint(1) DEFAULT 0,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chat_quick_responses`
--

CREATE TABLE `chat_quick_responses` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `agent_id` int(11) DEFAULT NULL,
  `category` enum('greeting','order_status','refund','complaint','general','closing') DEFAULT 'general',
  `title` varchar(100) NOT NULL,
  `content` longtext NOT NULL,
  `is_global` tinyint(1) DEFAULT 1,
  `usage_count` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chat_quick_responses`
--

INSERT INTO `chat_quick_responses` (`id`, `agent_id`, `category`, `title`, `content`, `is_global`, `usage_count`, `is_active`, `created_at`, `updated_at`) VALUES
(1, NULL, 'greeting', 'Welcome', 'Hello! Thank you for contacting our support team. How can I help you today?', 1, 0, 1, '2026-03-19 06:55:42', '2026-03-19 06:55:42'),
(2, NULL, 'greeting', 'Greeting with Hours', 'Hi there! 👋 Thanks for reaching out. Our support team is here to help. What can we do for you?', 1, 0, 1, '2026-03-19 06:55:42', '2026-03-19 06:55:42'),
(3, NULL, 'order_status', 'Order Preparing', 'Your order is currently being prepared by our kitchen team. We\'ll have it ready soon! 🍳', 1, 0, 1, '2026-03-19 06:55:42', '2026-03-19 06:55:42'),
(4, NULL, 'order_status', 'Order Ready for Pickup', 'Great news! Your order is ready for pickup. You can collect it anytime at your preferred location.', 1, 0, 1, '2026-03-19 06:55:42', '2026-03-19 06:55:42'),
(5, NULL, 'order_status', 'Out for Delivery', 'Your order is now out for delivery! 🚗 The driver will arrive shortly. Please keep your phone handy.', 1, 0, 1, '2026-03-19 06:55:42', '2026-03-19 06:55:42'),
(6, NULL, 'order_status', 'Delivered', 'Your order has been delivered! 📦 We hope you enjoy your lechon. Please rate your experience!', 1, 0, 1, '2026-03-19 06:55:42', '2026-03-19 06:55:42'),
(7, NULL, 'refund', 'Refund Initiated', 'We\'ve processed your refund request. Please allow 3-5 business days for the amount to reflect in your account.', 1, 0, 1, '2026-03-19 06:55:42', '2026-03-19 06:55:42'),
(8, NULL, 'refund', 'Refund Details', 'Your refund status is currently being reviewed. We\'ll update you as soon as a decision is made.', 1, 0, 1, '2026-03-19 06:55:42', '2026-03-19 06:55:42'),
(9, NULL, 'complaint', 'We Apologize', 'We sincerely apologize for the inconvenience you experienced. Let\'s work together to resolve this.', 1, 0, 1, '2026-03-19 06:55:42', '2026-03-19 06:55:42'),
(10, NULL, 'complaint', 'Investigation', 'Thank you for reporting this. We\'re investigating the matter and will provide you with an update soon.', 1, 0, 1, '2026-03-19 06:55:42', '2026-03-19 06:55:42'),
(11, NULL, 'closing', 'Closing 1', 'Is there anything else I can help you with today?', 1, 0, 1, '2026-03-19 06:55:42', '2026-03-19 06:55:42'),
(12, NULL, 'closing', 'Closing 2', 'Thank you for choosing us! If you need anything else, feel free to reach out anytime.', 1, 0, 1, '2026-03-19 06:55:42', '2026-03-19 06:55:42'),
(13, NULL, 'general', 'Please Provide Order Number', 'Could you please provide your order number so I can look into this for you?', 1, 0, 1, '2026-03-19 06:55:42', '2026-03-19 06:55:42'),
(14, NULL, 'general', 'Checking Status', 'I\'m checking on that for you right now. Please give me just a moment.', 1, 0, 1, '2026-03-19 06:55:42', '2026-03-19 06:55:42');

-- --------------------------------------------------------

--
-- Table structure for table `chat_read_receipts`
--

CREATE TABLE `chat_read_receipts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `message_id` bigint(20) UNSIGNED NOT NULL,
  `read_by_user_id` int(11) NOT NULL,
  `read_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chat_refund_requests`
--

CREATE TABLE `chat_refund_requests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `conversation_id` bigint(20) UNSIGNED NOT NULL,
  `refund_id` bigint(20) UNSIGNED DEFAULT NULL,
  `order_id` int(11) NOT NULL,
  `requested_by` int(11) NOT NULL,
  `reason` text DEFAULT NULL,
  `screenshot_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`screenshot_paths`)),
  `status` enum('pending','approved','rejected','completed') DEFAULT 'pending',
  `admin_notes` text DEFAULT NULL,
  `processed_by` int(11) DEFAULT NULL,
  `processed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chat_typing_indicators`
--

CREATE TABLE `chat_typing_indicators` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `conversation_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `is_typing` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_notifications`
--

CREATE TABLE `customer_notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `notification_type` enum('order_confirmed','order_processing','driver_assigned','driver_on_the_way','driver_arriving','order_delivered','order_failed','order_cancelled') NOT NULL,
  `title` varchar(200) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `notification_channel` enum('sms','email','push','in_app') DEFAULT 'in_app',
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `read_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_notification_preferences`
--

CREATE TABLE `customer_notification_preferences` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `sms_notifications` tinyint(1) DEFAULT 1,
  `email_notifications` tinyint(1) DEFAULT 1,
  `push_notifications` tinyint(1) DEFAULT 0,
  `in_app_notifications` tinyint(1) DEFAULT 1,
  `notify_on_order_confirmed` tinyint(1) DEFAULT 1,
  `notify_on_processing` tinyint(1) DEFAULT 1,
  `notify_on_driver_assigned` tinyint(1) DEFAULT 1,
  `notify_on_pickup` tinyint(1) DEFAULT 1,
  `notify_on_on_the_way` tinyint(1) DEFAULT 1,
  `notify_on_arriving` tinyint(1) DEFAULT 1,
  `notify_on_delivered` tinyint(1) DEFAULT 1,
  `notify_on_failed` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `decisions_recommendations`
--

CREATE TABLE `decisions_recommendations` (
  `recommendation_id` int(11) NOT NULL,
  `decision_category` enum('inventory','staffing','production','pricing','marketing','logistics') NOT NULL,
  `recommendation_text` text NOT NULL,
  `priority` enum('critical','high','medium','low') DEFAULT 'medium',
  `confidence_score` decimal(5,2) DEFAULT NULL,
  `recommendation_date` date NOT NULL,
  `action_start_date` date DEFAULT NULL,
  `action_end_date` date DEFAULT NULL,
  `expected_impact` varchar(100) DEFAULT NULL,
  `expected_impact_value` decimal(10,2) DEFAULT NULL,
  `status` enum('pending','implemented','in_progress','rejected','expired') DEFAULT 'pending',
  `implementation_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `decision_comparisons`
--

CREATE TABLE `decision_comparisons` (
  `comparison_id` int(11) NOT NULL,
  `comparison_name` varchar(255) NOT NULL,
  `options` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`options`)),
  `comparison_matrix` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`comparison_matrix`)),
  `best_option` int(11) DEFAULT NULL,
  `analysis` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`analysis`)),
  `user_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `decision_history`
--

CREATE TABLE `decision_history` (
  `history_id` int(11) NOT NULL,
  `recommendation_id` int(11) DEFAULT NULL,
  `action_taken` text DEFAULT NULL,
  `actual_result` text DEFAULT NULL,
  `result_value` decimal(10,2) DEFAULT NULL,
  `expected_vs_actual_variance` decimal(5,2) DEFAULT NULL,
  `outcome` enum('positive','neutral','negative','pending') DEFAULT 'pending',
  `responsible_user_id` int(11) DEFAULT NULL,
  `action_date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `decision_implementations`
--

CREATE TABLE `decision_implementations` (
  `implementation_id` int(11) NOT NULL,
  `recommendation_id` int(11) NOT NULL,
  `implemented_by` int(11) DEFAULT NULL,
  `implementation_status` enum('planned','in_progress','completed','failed','rejected') DEFAULT 'planned',
  `planned_date` date DEFAULT NULL,
  `actual_start_date` date DEFAULT NULL,
  `actual_completion_date` date DEFAULT NULL,
  `planned_budget` decimal(10,2) DEFAULT NULL,
  `actual_cost` decimal(10,2) DEFAULT NULL,
  `planned_duration_days` int(11) DEFAULT NULL,
  `actual_duration_days` int(11) DEFAULT NULL,
  `outcome_notes` text DEFAULT NULL,
  `metrics_before` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metrics_before`)),
  `metrics_after` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metrics_after`)),
  `actual_roi` decimal(5,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `decision_scores`
--

CREATE TABLE `decision_scores` (
  `score_id` int(11) NOT NULL,
  `recommendation_id` int(11) NOT NULL,
  `demand_certainty` decimal(5,2) DEFAULT NULL,
  `cost_efficiency` decimal(5,2) DEFAULT NULL,
  `implementation_speed` decimal(5,2) DEFAULT NULL,
  `risk_level` decimal(5,2) DEFAULT NULL,
  `strategic_fit` decimal(5,2) DEFAULT NULL,
  `total_score` decimal(5,2) NOT NULL,
  `ranking` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `deduction_rates`
--

CREATE TABLE `deduction_rates` (
  `id` int(11) NOT NULL,
  `year` int(11) NOT NULL,
  `month` int(11) DEFAULT NULL,
  `rate_type` enum('sss','philhealth','pagibig','bir') NOT NULL,
  `employee_rate` decimal(5,3) DEFAULT 0.000,
  `employer_rate` decimal(5,3) DEFAULT 0.000,
  `salary_ceiling` decimal(12,2) DEFAULT NULL,
  `minimum_salary` decimal(12,2) DEFAULT NULL,
  `flat_rate` decimal(12,2) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `deduction_rates`
--

INSERT INTO `deduction_rates` (`id`, `year`, `month`, `rate_type`, `employee_rate`, `employer_rate`, `salary_ceiling`, `minimum_salary`, `flat_rate`, `notes`, `active`, `created_at`, `updated_at`) VALUES
(1, 2026, NULL, 'sss', 0.045, 0.095, 29500.00, 1000.00, NULL, NULL, 1, '2026-01-19 08:30:10', '2026-01-19 08:30:10'),
(2, 2026, NULL, 'philhealth', 0.025, 0.025, 100000.00, 10000.00, NULL, NULL, 1, '2026-01-19 08:30:10', '2026-01-19 08:30:10'),
(3, 2026, NULL, 'pagibig', 0.010, 0.020, 5000.00, 1000.00, NULL, NULL, 1, '2026-01-19 08:30:10', '2026-01-19 08:30:10');

-- --------------------------------------------------------

--
-- Table structure for table `delivery_chat_messages`
--

CREATE TABLE `delivery_chat_messages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` int(11) NOT NULL,
  `tracking_id` int(11) DEFAULT NULL,
  `sender_user_id` int(11) NOT NULL,
  `sender_role` enum('customer','driver') NOT NULL,
  `message_text` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `delivery_chat_messages`
--

INSERT INTO `delivery_chat_messages` (`id`, `order_id`, `tracking_id`, `sender_user_id`, `sender_role`, `message_text`, `is_read`, `created_at`) VALUES
(1, 105, 9, 9, 'customer', 'asdad', 0, '2026-03-23 17:43:52'),
(2, 106, 10, 30, 'driver', 'otw na po', 1, '2026-03-23 17:45:34'),
(3, 106, 10, 9, 'customer', 'ok po ingat', 1, '2026-03-23 17:45:43'),
(4, 106, 10, 30, 'driver', '<3', 1, '2026-03-23 17:45:48'),
(5, 106, 10, 30, 'driver', 'lapit na po ako mam', 1, '2026-03-23 17:46:07'),
(6, 107, 11, 30, 'driver', 'otw', 0, '2026-03-23 17:53:33'),
(7, 108, 12, 30, 'driver', 'wtf', 0, '2026-03-23 18:09:09'),
(8, 109, 13, 31, 'customer', 'asd', 0, '2026-03-23 18:09:21');

-- --------------------------------------------------------

--
-- Table structure for table `delivery_driver_assignments`
--

CREATE TABLE `delivery_driver_assignments` (
  `id` int(11) NOT NULL,
  `tracking_id` int(11) NOT NULL,
  `driver_id` varchar(100) NOT NULL,
  `driver_name` varchar(100) DEFAULT NULL,
  `driver_phone` varchar(20) DEFAULT NULL,
  `driver_email` varchar(100) DEFAULT NULL,
  `driver_rating` decimal(3,2) DEFAULT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `accepted_at` datetime DEFAULT NULL,
  `started_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `is_current` tinyint(1) DEFAULT 1,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `delivery_methods`
--

CREATE TABLE `delivery_methods` (
  `id` int(11) NOT NULL,
  `method_name` varchar(100) NOT NULL,
  `provider_id` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `delivery_methods`
--

INSERT INTO `delivery_methods` (`id`, `method_name`, `provider_id`, `description`, `is_active`, `created_at`) VALUES
(1, 'Standard Delivery', 1, NULL, 1, '2026-01-22 16:01:26'),
(2, 'Express Delivery', 1, NULL, 1, '2026-01-22 16:01:26'),
(3, 'Pickup', 1, NULL, 1, '2026-01-22 16:01:26'),
(4, 'FoodPanda Delivery', 2, NULL, 0, '2026-01-22 16:01:26'),
(5, 'GrabFood Delivery', 3, NULL, 0, '2026-01-22 16:01:26');

-- --------------------------------------------------------

--
-- Stand-in structure for view `delivery_ratings`
-- (See below for the actual view)
--
CREATE TABLE `delivery_ratings` (
`id` int(11)
,`order_id` int(11)
,`user_id` int(11)
,`rating` tinyint(1)
,`comment` text
,`created_at` timestamp
);

-- --------------------------------------------------------

--
-- Table structure for table `delivery_reviews`
--

CREATE TABLE `delivery_reviews` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(1) NOT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `delivery_reviews`
--

INSERT INTO `delivery_reviews` (`id`, `order_id`, `user_id`, `rating`, `comment`, `created_at`) VALUES
(1, 99, 1, 5, 'mabait malaki tiite', '2026-03-17 06:52:49'),
(2, 102, 9, 5, 'laki tite', '2026-03-17 13:58:49'),
(3, 104, 9, 5, '', '2026-03-23 17:07:12'),
(4, 106, 9, 5, '', '2026-03-23 17:47:11'),
(5, 107, 9, 5, '', '2026-03-23 17:54:42');

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` int(11) NOT NULL,
  `department_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `manager_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `department_name`, `description`, `manager_id`, `created_at`, `updated_at`) VALUES
(1, 'Finance', 'Finance', 1, '2026-01-23 07:00:14', '2026-02-10 14:38:31'),
(2, 'Delivery', 'Sino ka?', 4, '2026-02-01 11:22:28', '2026-02-01 11:22:28'),
(3, 'Receptionist', '', NULL, '2026-02-10 14:38:48', '2026-02-10 14:38:48'),
(4, 'Lechonero', '', NULL, '2026-02-10 14:38:56', '2026-02-10 14:38:56'),
(5, 'Assistant', '', NULL, '2026-02-10 14:39:06', '2026-02-10 14:39:06');

-- --------------------------------------------------------

--
-- Table structure for table `driver_assignment_history`
--

CREATE TABLE `driver_assignment_history` (
  `id` int(11) NOT NULL,
  `tracking_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `driver_id` int(11) DEFAULT NULL,
  `assignment_method` enum('automatic','manual','system_reassign') DEFAULT 'manual',
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `assignment_score` int(11) DEFAULT NULL COMMENT 'Score determining suitability for assignment 0-100',
  `assignment_criteria` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Details of criteria used for assignment' CHECK (json_valid(`assignment_criteria`)),
  `reason_if_unassigned` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `driver_availability`
--

CREATE TABLE `driver_availability` (
  `id` int(11) NOT NULL,
  `driver_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `available_from` time DEFAULT NULL,
  `available_to` time DEFAULT NULL,
  `max_deliveries_per_day` int(11) DEFAULT 10,
  `current_deliveries_count` int(11) DEFAULT 0,
  `is_available` tinyint(1) DEFAULT 1,
  `status` enum('available','on_break','offline','unavailable') DEFAULT 'available',
  `last_location_latitude` decimal(10,8) DEFAULT NULL,
  `last_location_longitude` decimal(11,8) DEFAULT NULL,
  `last_location_update` timestamp NULL DEFAULT NULL,
  `current_order_count` int(11) DEFAULT 0,
  `estimated_completion_time` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `driver_delivery_stats`
--

CREATE TABLE `driver_delivery_stats` (
  `driver_id` int(11) NOT NULL,
  `total_deliveries` int(11) NOT NULL DEFAULT 0,
  `successful_deliveries` int(11) NOT NULL DEFAULT 0,
  `failed_deliveries` int(11) NOT NULL DEFAULT 0,
  `total_distance_km` decimal(10,2) NOT NULL DEFAULT 0.00,
  `avg_delivery_time_minutes` decimal(10,2) NOT NULL DEFAULT 0.00,
  `avg_rating` decimal(3,2) NOT NULL DEFAULT 0.00,
  `success_rate` decimal(5,2) GENERATED ALWAYS AS (if(`total_deliveries` > 0,`successful_deliveries` / `total_deliveries` * 100,0)) STORED,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `driver_delivery_stats`
--

INSERT INTO `driver_delivery_stats` (`driver_id`, `total_deliveries`, `successful_deliveries`, `failed_deliveries`, `total_distance_km`, `avg_delivery_time_minutes`, `avg_rating`, `last_updated`) VALUES
(18, 2, 2, 0, 0.00, 0.00, 0.00, '2026-03-17 13:38:24'),
(19, 4, 4, 0, 0.00, 0.00, 0.00, '2026-03-23 17:54:35');

-- --------------------------------------------------------

--
-- Table structure for table `employees`
--

CREATE TABLE `employees` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `employee_id` varchar(50) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `position` varchar(100) NOT NULL,
  `hire_date` date NOT NULL,
  `employment_type` enum('full_time','part_time','contract','temporary') DEFAULT 'full_time',
  `employment_basis` enum('monthly','daily') DEFAULT 'monthly',
  `salary` decimal(12,2) DEFAULT NULL,
  `daily_rate` decimal(10,2) DEFAULT 0.00,
  `address` text DEFAULT NULL,
  `emergency_contact` varchar(100) DEFAULT NULL,
  `emergency_phone` varchar(20) DEFAULT NULL,
  `status` enum('active','inactive','on_leave','terminated') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `sss_number` varchar(50) DEFAULT NULL,
  `philhealth_number` varchar(50) DEFAULT NULL,
  `pagibig_number` varchar(50) DEFAULT NULL,
  `tin_number` varchar(50) DEFAULT NULL,
  `vehicle_details` varchar(255) DEFAULT NULL COMMENT 'Vehicle details like plate number, model, etc.'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`id`, `user_id`, `employee_id`, `first_name`, `last_name`, `email`, `phone`, `department_id`, `position`, `hire_date`, `employment_type`, `employment_basis`, `salary`, `daily_rate`, `address`, `emergency_contact`, `emergency_phone`, `status`, `created_at`, `updated_at`, `sss_number`, `philhealth_number`, `pagibig_number`, `tin_number`, `vehicle_details`) VALUES
(2, NULL, 'EMP-20260127-4585', 'Local', 'One', 'localone@gmail.com', '09123456789', 1, 'Staff', '2005-03-23', 'full_time', 'monthly', 890.00, 0.00, NULL, NULL, NULL, 'active', '2026-01-27 13:24:35', '2026-01-27 13:24:35', NULL, NULL, NULL, NULL, NULL),
(3, 9, 'EMP-20260130-9786', 'justine', 'santos', 'asd@gmail.com', '09917471283', 1, 'asd', '2026-01-30', 'full_time', 'daily', 0.00, 500.00, NULL, NULL, NULL, 'inactive', '2026-01-30 08:30:54', '2026-03-16 05:38:50', '123', '123', '123', '123', NULL),
(6, 14, 'EMP-20260206-5297', 'justine', 'santos', 'employee@gmail.com', '09917471283', 2, 'employee', '2026-02-06', 'full_time', 'daily', 0.00, 600.00, NULL, NULL, NULL, 'terminated', '2026-02-06 10:26:32', '2026-03-13 05:59:13', '', '', '', '', NULL),
(7, 15, 'EMP-20260210-2435', 'asd', 'asd', 'asdasd@gmail.com', '123123123', 2, 'employee', '2026-02-10', 'full_time', 'daily', 0.00, 700.00, NULL, NULL, NULL, 'active', '2026-02-09 16:12:00', '2026-02-09 16:12:00', '', '', '', '', NULL),
(8, NULL, 'EMP-20250101-0001', 'John', 'Doe', 'john.doe@company.com', NULL, NULL, 'Software Developer', '2024-01-15', 'full_time', 'monthly', 50000.00, 0.00, NULL, NULL, NULL, 'active', '2026-02-10 14:08:05', '2026-02-10 14:08:05', NULL, NULL, NULL, NULL, NULL),
(9, NULL, 'EMP-20250101-0002', 'Jane', 'Smith', 'jane.smith@company.com', NULL, NULL, 'Project Manager', '2024-02-01', 'full_time', 'monthly', 60000.00, 0.00, NULL, NULL, NULL, 'active', '2026-02-10 14:08:05', '2026-02-10 14:08:05', NULL, NULL, NULL, NULL, NULL),
(10, 19, 'EMP-20250101-0003', 'Bob', 'Johnson', 'bob.johnson@company.com', NULL, NULL, 'Hourly Staff', '2024-03-10', 'full_time', 'daily', 0.00, 1500.00, NULL, NULL, NULL, 'active', '2026-02-10 14:08:05', '2026-02-10 14:39:27', NULL, NULL, NULL, NULL, NULL),
(11, 18, 'EMP-20260210-7429', 'justine', 'santos', 'justinehero03@gmail.com', '12345678901', 2, 'employee', '2026-02-10', 'full_time', 'daily', 0.00, 90.00, NULL, NULL, NULL, 'active', '2026-02-10 14:11:30', '2026-02-10 14:11:30', '', '', '', '', NULL),
(12, NULL, 'EMP-20260212-8174', 'Employee', 'One', 'employeeone@gmail.com', '09123456789', 3, 'Staff', '2026-02-11', 'full_time', 'monthly', 0.00, 480.00, NULL, NULL, NULL, 'active', '2026-02-12 06:24:39', '2026-02-12 06:24:39', '', '', '', '', NULL),
(13, NULL, 'EMP-20260212-1941', 'Employee', 'Two', 'employeetwo@gmail.com', '09112345678', 3, 'Staff', '2026-02-01', 'full_time', 'daily', 0.00, 600.00, NULL, NULL, NULL, 'active', '2026-02-12 06:31:28', '2026-02-12 06:31:28', '', '', '', '', NULL),
(16, 26, 'EMP-20260212-5171', 'Local', 'Employee', 'localemployee@gmail.com', '09987654321', 3, 'Receipt', '2026-01-31', 'full_time', 'daily', 0.00, 600.00, NULL, NULL, NULL, 'active', '2026-02-12 06:51:46', '2026-02-12 06:51:46', '', '', '', '', NULL),
(17, 27, 'EMP-20260212-7349', 'Local Two', 'Employee', 'localemployee2@gmail.com', '09912345678', 3, 'Receipt', '2026-01-31', 'full_time', 'daily', 0.00, 600.00, NULL, NULL, NULL, 'active', '2026-02-12 07:13:42', '2026-02-12 07:13:42', '', '', '', '', NULL),
(18, 29, 'EMP-20260317-2059', 'justine', 'budoy', 'asd123123@gmail.com', '09917471283', 2, 'driver', '2026-03-17', 'full_time', 'monthly', 0.00, 900.00, NULL, NULL, NULL, 'active', '2026-03-17 05:43:54', '2026-03-17 05:43:54', '', '', '', '', NULL),
(19, 30, 'EMP-20260317-3382', 'justine', 'asdasd', 'asdasd123123@gmail.com', '09917471283', 2, 'driver', '2026-03-17', 'full_time', 'daily', 0.00, 900.00, NULL, NULL, NULL, 'active', '2026-03-17 13:49:25', '2026-03-17 13:49:25', '', '', '', '', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `employees_geo_tracking`
--

CREATE TABLE `employees_geo_tracking` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `current_latitude` decimal(10,8) DEFAULT NULL,
  `current_longitude` decimal(11,8) DEFAULT NULL,
  `current_location_address` varchar(255) DEFAULT NULL,
  `accuracy_meters` float DEFAULT NULL,
  `battery_percentage` int(11) DEFAULT NULL,
  `tracking_status` enum('active','inactive','low_battery') DEFAULT 'active',
  `last_update` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employees_geo_tracking`
--

INSERT INTO `employees_geo_tracking` (`id`, `employee_id`, `current_latitude`, `current_longitude`, `current_location_address`, `accuracy_meters`, `battery_percentage`, `tracking_status`, `last_update`, `created_at`) VALUES
(1, 19, 14.32473751, 120.98059722, NULL, 122, NULL, 'active', '2026-03-23 18:24:59', '2026-03-23 17:43:00');

-- --------------------------------------------------------

--
-- Table structure for table `employee_deductions`
--

CREATE TABLE `employee_deductions` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `deduction_type` enum('loan','cash_advance','other') NOT NULL,
  `description` varchar(255) NOT NULL,
  `amount_per_payroll` decimal(10,2) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `status` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employee_deductions`
--

INSERT INTO `employee_deductions` (`id`, `employee_id`, `deduction_type`, `description`, `amount_per_payroll`, `start_date`, `end_date`, `status`, `created_at`, `updated_at`) VALUES
(1, 7, 'cash_advance', 'asdasd', 50.00, '2026-03-01', '2026-03-15', 'active', '2026-03-12 16:09:04', '2026-03-12 16:09:04');

-- --------------------------------------------------------

--
-- Table structure for table `employee_turnover`
--

CREATE TABLE `employee_turnover` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `separation_type` enum('resignation','termination','retirement','contract_end') DEFAULT 'resignation',
  `resignation_date` date DEFAULT NULL,
  `last_working_day` date DEFAULT NULL,
  `notice_period_days` int(11) DEFAULT NULL,
  `resignation_reason` text DEFAULT NULL,
  `resignation_notes` text DEFAULT NULL,
  `termination_reason` text DEFAULT NULL,
  `exit_interview_date` date DEFAULT NULL,
  `exit_interview_notes` text DEFAULT NULL,
  `exit_clearance_status` enum('pending','completed','pending_items') DEFAULT 'pending',
  `clearance_notes` text DEFAULT NULL,
  `rehire_eligible` enum('yes','no','conditional') DEFAULT 'yes',
  `rehire_conditions` text DEFAULT NULL,
  `final_paycheck_date` date DEFAULT NULL,
  `benefits_continuation` text DEFAULT NULL,
  `severance_package` decimal(12,2) DEFAULT NULL,
  `processed_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `expenses`
--

CREATE TABLE `expenses` (
  `id` int(11) NOT NULL,
  `category` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `vendor` varchar(100) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `receipt_image` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `is_recurring` tinyint(1) DEFAULT 0,
  `expense_date` datetime NOT NULL,
  `recorded_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `expenses`
--

INSERT INTO `expenses` (`id`, `category`, `description`, `vendor`, `amount`, `payment_method`, `receipt_image`, `status`, `is_recurring`, `expense_date`, `recorded_by`, `created_at`) VALUES
(1, 'Utilities', '', NULL, 123123.00, NULL, NULL, 'pending', 0, '2026-01-30 00:00:00', 9, '2026-01-30 08:17:21'),
(2, 'Utilities', 'asd', NULL, 123123.00, NULL, NULL, 'approved', 0, '2026-02-01 00:00:00', 9, '2026-02-01 09:18:12'),
(3, 'Raw Materials', 'mnice', 'abc', 15555.00, 'Cash', NULL, 'approved', 0, '2026-02-01 00:00:00', 9, '2026-02-01 10:28:39'),
(4, 'Labor', 'asdasd', 'abc', 151515.00, 'Cash', NULL, 'approved', 0, '2026-02-01 00:00:00', 9, '2026-02-01 10:34:46'),
(5, 'Marketing', 'para sa kaunlaran.', '', 1000.00, 'Cash', NULL, 'approved', 0, '2026-02-01 00:00:00', 9, '2026-02-01 11:31:31'),
(6, 'Payroll', 'Payroll for justine santos (Feb 2026)', NULL, 0.00, NULL, NULL, 'approved', 0, '2026-02-10 00:00:00', 9, '2026-02-10 14:34:53'),
(7, 'Payroll', 'Payroll for asd asd (Feb 2026)', NULL, 1137.50, NULL, NULL, 'approved', 0, '2026-02-10 00:00:00', 9, '2026-02-10 14:35:52'),
(8, 'Payroll', 'Payroll for asd asd (Feb 2026)', NULL, 1137.50, NULL, NULL, 'approved', 0, '2026-02-10 00:00:00', 9, '2026-02-10 14:37:07'),
(9, 'Payroll', 'Payroll for justine santos (Feb 2026)', NULL, 99.38, NULL, NULL, 'approved', 0, '2026-02-10 00:00:00', 9, '2026-02-10 14:42:52'),
(10, 'Payroll', 'Payroll for asd asd (Feb 2026)', NULL, 1137.50, NULL, NULL, 'approved', 0, '2026-02-10 00:00:00', 9, '2026-02-10 14:47:58'),
(11, 'Payroll', 'Payroll for asd asd (Feb 2026)', NULL, 1137.50, NULL, NULL, 'approved', 0, '2026-02-10 00:00:00', 9, '2026-02-10 14:59:19'),
(12, 'Payroll', 'Payroll for asd asd (Feb 2026)', NULL, 1137.50, NULL, NULL, 'approved', 0, '2026-02-10 00:00:00', 9, '2026-02-10 15:34:33'),
(13, 'Payroll', 'Payroll for Local Employee (Feb 2026)', NULL, 693.75, NULL, NULL, 'approved', 0, '2026-02-12 00:00:00', 6, '2026-02-12 06:54:56'),
(14, 'Payroll', 'Payroll for Local Two Employee (Feb 2026)', NULL, 693.75, NULL, NULL, 'approved', 0, '2026-02-12 00:00:00', 6, '2026-02-12 07:22:20'),
(15, 'Payroll', 'Payroll for asd asd (Feb 2026)', NULL, 1137.50, NULL, NULL, 'approved', 0, '2026-02-16 00:00:00', 9, '2026-02-16 14:53:35'),
(16, 'Payroll', 'Payroll for asd asd (Feb 2026)', NULL, 1137.50, NULL, NULL, 'approved', 0, '2026-02-17 00:00:00', 9, '2026-02-17 11:48:07'),
(17, 'Payroll', 'Payroll for asd asd (Feb 2026)', NULL, 0.00, NULL, NULL, 'approved', 0, '2026-02-17 00:00:00', 9, '2026-02-17 12:13:14'),
(18, 'Payroll', 'Payroll for asd asd (Feb 2026)', NULL, 1946.88, NULL, NULL, 'approved', 0, '2026-02-17 00:00:00', 9, '2026-02-17 12:13:55'),
(19, 'Raw Materials', 'Lechon', 'John Pork', 50000.00, 'Cash', 'uploads/receipts/6994784f45200.png', 'approved', 0, '2026-02-17 00:00:00', 9, '2026-02-17 14:16:47'),
(20, 'Raw Materials', 'Lechon', 'John Pork', 50000.00, 'Cash', 'uploads/receipts/69947853c9238.png', 'approved', 0, '2026-02-17 00:00:00', 9, '2026-02-17 14:16:51'),
(21, 'Payroll', 'Payroll for justine asdasd (Mar 2026)', NULL, 1293.75, NULL, NULL, 'approved', 0, '2026-03-17 00:00:00', 9, '2026-03-17 13:53:30'),
(22, 'Payroll', 'Payroll for justine budoy (Mar 2026)', NULL, 0.00, NULL, NULL, 'approved', 0, '2026-03-17 00:00:00', 9, '2026-03-17 13:53:34');

-- --------------------------------------------------------

--
-- Table structure for table `finance_signature_audit_log`
--

CREATE TABLE `finance_signature_audit_log` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `admin_user_id` int(11) NOT NULL,
  `signed_by` varchar(100) NOT NULL,
  `signature_input` varchar(150) NOT NULL,
  `signature_image_path` varchar(255) DEFAULT NULL,
  `action_key` varchar(50) NOT NULL COMMENT 'approve_refund, reject_cancellation, approve_payroll, etc.',
  `action_type` enum('approve','reject') NOT NULL,
  `entity_type` enum('refund','cancellation','payroll') NOT NULL,
  `entity_id` bigint(20) UNSIGNED NOT NULL,
  `decision_note` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `signed_at` datetime NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `food_delivery_integrations`
--

CREATE TABLE `food_delivery_integrations` (
  `id` int(11) NOT NULL,
  `platform_name` varchar(50) NOT NULL,
  `api_key` varchar(255) DEFAULT NULL,
  `api_secret` varchar(255) DEFAULT NULL,
  `partner_id` varchar(120) DEFAULT NULL,
  `restaurant_id` varchar(120) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 0,
  `sandbox_mode` tinyint(1) NOT NULL DEFAULT 1,
  `webhook_secret` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `food_delivery_integrations`
--

INSERT INTO `food_delivery_integrations` (`id`, `platform_name`, `api_key`, `api_secret`, `partner_id`, `restaurant_id`, `is_active`, `sandbox_mode`, `webhook_secret`, `created_at`, `updated_at`) VALUES
(1, 'FoodPanda', NULL, NULL, NULL, NULL, 0, 1, NULL, '2026-03-25 05:20:46', '2026-03-25 05:20:46'),
(2, 'GrabFood', NULL, NULL, NULL, NULL, 0, 1, NULL, '2026-03-25 05:20:46', '2026-03-25 05:20:46');

-- --------------------------------------------------------

--
-- Table structure for table `forecasting_config`
--

CREATE TABLE `forecasting_config` (
  `config_id` int(11) NOT NULL,
  `config_key` varchar(100) NOT NULL,
  `config_value` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `forecasting_config`
--

INSERT INTO `forecasting_config` (`config_id`, `config_key`, `config_value`, `description`, `updated_at`) VALUES
(1, 'min_forecast_days', '7', 'Minimum forecast period in days', '2026-03-11 02:34:29'),
(2, 'max_forecast_days', '365', 'Maximum forecast period in days', '2026-03-11 02:34:29'),
(3, 'confidence_threshold', '0.75', 'Minimum confidence score for recommendations', '2026-03-11 02:34:29'),
(4, 'model_type', 'exponential_smoothing', 'Default forecasting model', '2026-03-11 02:34:29'),
(5, 'update_frequency', 'daily', 'How often to regenerate forecasts', '2026-03-11 02:34:29'),
(6, 'enable_seasonal_adjustment', 'true', 'Apply seasonal adjustments', '2026-03-11 02:34:29'),
(7, 'enable_event_adjustment', 'true', 'Adjust forecasts based on events', '2026-03-11 02:34:29');

-- --------------------------------------------------------

--
-- Table structure for table `forecasts`
--

CREATE TABLE `forecasts` (
  `forecast_id` int(11) NOT NULL,
  `forecast_type` enum('daily_orders','product_demand','revenue','inventory_need','staffing_need') NOT NULL,
  `forecast_period_days` int(11) NOT NULL DEFAULT 7,
  `forecast_start_date` date NOT NULL,
  `forecast_end_date` date NOT NULL,
  `metric_name` varchar(100) DEFAULT NULL,
  `predicted_value` decimal(10,2) DEFAULT NULL,
  `confidence_level` decimal(5,2) DEFAULT 0.85,
  `model_used` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `forecasts`
--

INSERT INTO `forecasts` (`forecast_id`, `forecast_type`, `forecast_period_days`, `forecast_start_date`, `forecast_end_date`, `metric_name`, `predicted_value`, `confidence_level`, `model_used`, `created_at`, `updated_at`) VALUES
(1, 'daily_orders', 7, '2026-03-12', '2026-03-12', 'daily_orders', 0.35, 0.86, 'exponential_smoothing', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(2, 'daily_orders', 7, '2026-03-13', '2026-03-13', 'daily_orders', 0.34, 0.81, 'exponential_smoothing', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(3, 'daily_orders', 7, '2026-03-14', '2026-03-14', 'daily_orders', 0.33, 0.77, 'exponential_smoothing', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(4, 'daily_orders', 7, '2026-03-15', '2026-03-15', 'daily_orders', 0.32, 0.73, 'exponential_smoothing', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(5, 'daily_orders', 7, '2026-03-16', '2026-03-16', 'daily_orders', 0.30, 0.69, 'exponential_smoothing', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(6, 'daily_orders', 7, '2026-03-17', '2026-03-17', 'daily_orders', 0.29, 0.64, 'exponential_smoothing', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(7, 'daily_orders', 7, '2026-03-18', '2026-03-18', 'daily_orders', 0.28, 0.60, 'exponential_smoothing', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(8, 'daily_orders', 7, '2026-03-12', '2026-03-12', 'daily_orders', 0.35, 0.86, 'exponential_smoothing', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(9, 'daily_orders', 7, '2026-03-13', '2026-03-13', 'daily_orders', 0.34, 0.81, 'exponential_smoothing', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(10, 'daily_orders', 7, '2026-03-14', '2026-03-14', 'daily_orders', 0.33, 0.77, 'exponential_smoothing', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(11, 'daily_orders', 7, '2026-03-15', '2026-03-15', 'daily_orders', 0.32, 0.73, 'exponential_smoothing', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(12, 'daily_orders', 7, '2026-03-16', '2026-03-16', 'daily_orders', 0.30, 0.69, 'exponential_smoothing', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(13, 'daily_orders', 7, '2026-03-17', '2026-03-17', 'daily_orders', 0.29, 0.64, 'exponential_smoothing', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(14, 'daily_orders', 7, '2026-03-18', '2026-03-18', 'daily_orders', 0.28, 0.60, 'exponential_smoothing', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(15, 'revenue', 7, '2026-03-12', '2026-03-12', 'revenue', 4703.69, 0.86, 'aov_multiplier', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(16, 'revenue', 7, '2026-03-13', '2026-03-13', 'revenue', 4569.30, 0.81, 'aov_multiplier', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(17, 'revenue', 7, '2026-03-14', '2026-03-14', 'revenue', 4434.91, 0.77, 'aov_multiplier', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(18, 'revenue', 7, '2026-03-15', '2026-03-15', 'revenue', 4300.52, 0.73, 'aov_multiplier', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(19, 'revenue', 7, '2026-03-16', '2026-03-16', 'revenue', 4031.74, 0.69, 'aov_multiplier', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(20, 'revenue', 7, '2026-03-17', '2026-03-17', 'revenue', 3897.34, 0.64, 'aov_multiplier', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(21, 'revenue', 7, '2026-03-18', '2026-03-18', 'revenue', 3762.95, 0.60, 'aov_multiplier', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(22, 'daily_orders', 7, '2026-03-12', '2026-03-12', 'daily_orders', 0.35, 0.86, 'exponential_smoothing', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(23, 'daily_orders', 7, '2026-03-13', '2026-03-13', 'daily_orders', 0.34, 0.81, 'exponential_smoothing', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(24, 'daily_orders', 7, '2026-03-14', '2026-03-14', 'daily_orders', 0.33, 0.77, 'exponential_smoothing', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(25, 'daily_orders', 7, '2026-03-15', '2026-03-15', 'daily_orders', 0.32, 0.73, 'exponential_smoothing', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(26, 'daily_orders', 7, '2026-03-16', '2026-03-16', 'daily_orders', 0.30, 0.69, 'exponential_smoothing', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(27, 'daily_orders', 7, '2026-03-17', '2026-03-17', 'daily_orders', 0.29, 0.64, 'exponential_smoothing', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(28, 'daily_orders', 7, '2026-03-18', '2026-03-18', 'daily_orders', 0.28, 0.60, 'exponential_smoothing', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(29, 'daily_orders', 7, '2026-03-12', '2026-03-12', 'daily_orders', 0.35, 0.86, 'exponential_smoothing', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(30, 'daily_orders', 7, '2026-03-13', '2026-03-13', 'daily_orders', 0.34, 0.81, 'exponential_smoothing', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(31, 'daily_orders', 7, '2026-03-14', '2026-03-14', 'daily_orders', 0.33, 0.77, 'exponential_smoothing', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(32, 'daily_orders', 7, '2026-03-15', '2026-03-15', 'daily_orders', 0.32, 0.73, 'exponential_smoothing', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(33, 'daily_orders', 7, '2026-03-16', '2026-03-16', 'daily_orders', 0.30, 0.69, 'exponential_smoothing', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(34, 'daily_orders', 7, '2026-03-17', '2026-03-17', 'daily_orders', 0.29, 0.64, 'exponential_smoothing', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(35, 'daily_orders', 7, '2026-03-18', '2026-03-18', 'daily_orders', 0.28, 0.60, 'exponential_smoothing', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(36, 'revenue', 7, '2026-03-12', '2026-03-12', 'revenue', 4703.69, 0.86, 'aov_multiplier', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(37, 'revenue', 7, '2026-03-13', '2026-03-13', 'revenue', 4569.30, 0.81, 'aov_multiplier', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(38, 'revenue', 7, '2026-03-14', '2026-03-14', 'revenue', 4434.91, 0.77, 'aov_multiplier', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(39, 'revenue', 7, '2026-03-15', '2026-03-15', 'revenue', 4300.52, 0.73, 'aov_multiplier', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(40, 'revenue', 7, '2026-03-16', '2026-03-16', 'revenue', 4031.74, 0.69, 'aov_multiplier', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(41, 'revenue', 7, '2026-03-17', '2026-03-17', 'revenue', 3897.34, 0.64, 'aov_multiplier', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(42, 'revenue', 7, '2026-03-18', '2026-03-18', 'revenue', 3762.95, 0.60, 'aov_multiplier', '2026-03-11 02:36:17', '2026-03-11 02:36:17'),
(43, 'daily_orders', 7, '2026-03-12', '2026-03-12', 'daily_orders', 0.35, 0.86, 'exponential_smoothing', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(44, 'daily_orders', 7, '2026-03-13', '2026-03-13', 'daily_orders', 0.34, 0.81, 'exponential_smoothing', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(45, 'daily_orders', 7, '2026-03-14', '2026-03-14', 'daily_orders', 0.33, 0.77, 'exponential_smoothing', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(46, 'daily_orders', 7, '2026-03-15', '2026-03-15', 'daily_orders', 0.32, 0.73, 'exponential_smoothing', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(47, 'daily_orders', 7, '2026-03-16', '2026-03-16', 'daily_orders', 0.30, 0.69, 'exponential_smoothing', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(48, 'daily_orders', 7, '2026-03-17', '2026-03-17', 'daily_orders', 0.29, 0.64, 'exponential_smoothing', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(49, 'daily_orders', 7, '2026-03-18', '2026-03-18', 'daily_orders', 0.28, 0.60, 'exponential_smoothing', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(50, 'daily_orders', 7, '2026-03-12', '2026-03-12', 'daily_orders', 0.35, 0.86, 'exponential_smoothing', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(51, 'daily_orders', 7, '2026-03-13', '2026-03-13', 'daily_orders', 0.34, 0.81, 'exponential_smoothing', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(52, 'daily_orders', 7, '2026-03-14', '2026-03-14', 'daily_orders', 0.33, 0.77, 'exponential_smoothing', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(53, 'daily_orders', 7, '2026-03-15', '2026-03-15', 'daily_orders', 0.32, 0.73, 'exponential_smoothing', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(54, 'daily_orders', 7, '2026-03-16', '2026-03-16', 'daily_orders', 0.30, 0.69, 'exponential_smoothing', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(55, 'daily_orders', 7, '2026-03-17', '2026-03-17', 'daily_orders', 0.29, 0.64, 'exponential_smoothing', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(56, 'daily_orders', 7, '2026-03-18', '2026-03-18', 'daily_orders', 0.28, 0.60, 'exponential_smoothing', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(57, 'revenue', 7, '2026-03-12', '2026-03-12', 'revenue', 4703.69, 0.86, 'aov_multiplier', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(58, 'revenue', 7, '2026-03-13', '2026-03-13', 'revenue', 4569.30, 0.81, 'aov_multiplier', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(59, 'revenue', 7, '2026-03-14', '2026-03-14', 'revenue', 4434.91, 0.77, 'aov_multiplier', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(60, 'revenue', 7, '2026-03-15', '2026-03-15', 'revenue', 4300.52, 0.73, 'aov_multiplier', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(61, 'revenue', 7, '2026-03-16', '2026-03-16', 'revenue', 4031.74, 0.69, 'aov_multiplier', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(62, 'revenue', 7, '2026-03-17', '2026-03-17', 'revenue', 3897.34, 0.64, 'aov_multiplier', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(63, 'revenue', 7, '2026-03-18', '2026-03-18', 'revenue', 3762.95, 0.60, 'aov_multiplier', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(64, 'daily_orders', 7, '2026-03-12', '2026-03-12', 'daily_orders', 0.35, 0.86, 'exponential_smoothing', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(65, 'daily_orders', 7, '2026-03-13', '2026-03-13', 'daily_orders', 0.34, 0.81, 'exponential_smoothing', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(66, 'daily_orders', 7, '2026-03-14', '2026-03-14', 'daily_orders', 0.33, 0.77, 'exponential_smoothing', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(67, 'daily_orders', 7, '2026-03-15', '2026-03-15', 'daily_orders', 0.32, 0.73, 'exponential_smoothing', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(68, 'daily_orders', 7, '2026-03-16', '2026-03-16', 'daily_orders', 0.30, 0.69, 'exponential_smoothing', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(69, 'daily_orders', 7, '2026-03-17', '2026-03-17', 'daily_orders', 0.29, 0.64, 'exponential_smoothing', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(70, 'daily_orders', 7, '2026-03-18', '2026-03-18', 'daily_orders', 0.28, 0.60, 'exponential_smoothing', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(71, 'daily_orders', 7, '2026-03-12', '2026-03-12', 'daily_orders', 0.35, 0.86, 'exponential_smoothing', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(72, 'daily_orders', 7, '2026-03-13', '2026-03-13', 'daily_orders', 0.34, 0.81, 'exponential_smoothing', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(73, 'daily_orders', 7, '2026-03-14', '2026-03-14', 'daily_orders', 0.33, 0.77, 'exponential_smoothing', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(74, 'daily_orders', 7, '2026-03-15', '2026-03-15', 'daily_orders', 0.32, 0.73, 'exponential_smoothing', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(75, 'daily_orders', 7, '2026-03-16', '2026-03-16', 'daily_orders', 0.30, 0.69, 'exponential_smoothing', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(76, 'daily_orders', 7, '2026-03-17', '2026-03-17', 'daily_orders', 0.29, 0.64, 'exponential_smoothing', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(77, 'daily_orders', 7, '2026-03-18', '2026-03-18', 'daily_orders', 0.28, 0.60, 'exponential_smoothing', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(78, 'revenue', 7, '2026-03-12', '2026-03-12', 'revenue', 4703.69, 0.86, 'aov_multiplier', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(79, 'revenue', 7, '2026-03-13', '2026-03-13', 'revenue', 4569.30, 0.81, 'aov_multiplier', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(80, 'revenue', 7, '2026-03-14', '2026-03-14', 'revenue', 4434.91, 0.77, 'aov_multiplier', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(81, 'revenue', 7, '2026-03-15', '2026-03-15', 'revenue', 4300.52, 0.73, 'aov_multiplier', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(82, 'revenue', 7, '2026-03-16', '2026-03-16', 'revenue', 4031.74, 0.69, 'aov_multiplier', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(83, 'revenue', 7, '2026-03-17', '2026-03-17', 'revenue', 3897.34, 0.64, 'aov_multiplier', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(84, 'revenue', 7, '2026-03-18', '2026-03-18', 'revenue', 3762.95, 0.60, 'aov_multiplier', '2026-03-11 03:50:42', '2026-03-11 03:50:42'),
(85, 'daily_orders', 7, '2026-03-12', '2026-03-12', 'daily_orders', 0.35, 0.86, 'exponential_smoothing', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(86, 'daily_orders', 7, '2026-03-13', '2026-03-13', 'daily_orders', 0.34, 0.81, 'exponential_smoothing', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(87, 'daily_orders', 7, '2026-03-14', '2026-03-14', 'daily_orders', 0.33, 0.77, 'exponential_smoothing', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(88, 'daily_orders', 7, '2026-03-15', '2026-03-15', 'daily_orders', 0.32, 0.73, 'exponential_smoothing', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(89, 'daily_orders', 7, '2026-03-16', '2026-03-16', 'daily_orders', 0.30, 0.69, 'exponential_smoothing', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(90, 'daily_orders', 7, '2026-03-17', '2026-03-17', 'daily_orders', 0.29, 0.64, 'exponential_smoothing', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(91, 'daily_orders', 7, '2026-03-18', '2026-03-18', 'daily_orders', 0.28, 0.60, 'exponential_smoothing', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(92, 'daily_orders', 7, '2026-03-12', '2026-03-12', 'daily_orders', 0.35, 0.86, 'exponential_smoothing', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(93, 'daily_orders', 7, '2026-03-13', '2026-03-13', 'daily_orders', 0.34, 0.81, 'exponential_smoothing', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(94, 'daily_orders', 7, '2026-03-14', '2026-03-14', 'daily_orders', 0.33, 0.77, 'exponential_smoothing', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(95, 'daily_orders', 7, '2026-03-15', '2026-03-15', 'daily_orders', 0.32, 0.73, 'exponential_smoothing', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(96, 'daily_orders', 7, '2026-03-16', '2026-03-16', 'daily_orders', 0.30, 0.69, 'exponential_smoothing', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(97, 'daily_orders', 7, '2026-03-17', '2026-03-17', 'daily_orders', 0.29, 0.64, 'exponential_smoothing', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(98, 'daily_orders', 7, '2026-03-18', '2026-03-18', 'daily_orders', 0.28, 0.60, 'exponential_smoothing', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(99, 'revenue', 7, '2026-03-12', '2026-03-12', 'revenue', 4703.69, 0.86, 'aov_multiplier', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(100, 'revenue', 7, '2026-03-13', '2026-03-13', 'revenue', 4569.30, 0.81, 'aov_multiplier', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(101, 'revenue', 7, '2026-03-14', '2026-03-14', 'revenue', 4434.91, 0.77, 'aov_multiplier', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(102, 'revenue', 7, '2026-03-15', '2026-03-15', 'revenue', 4300.52, 0.73, 'aov_multiplier', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(103, 'revenue', 7, '2026-03-16', '2026-03-16', 'revenue', 4031.74, 0.69, 'aov_multiplier', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(104, 'revenue', 7, '2026-03-17', '2026-03-17', 'revenue', 3897.34, 0.64, 'aov_multiplier', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(105, 'revenue', 7, '2026-03-18', '2026-03-18', 'revenue', 3762.95, 0.60, 'aov_multiplier', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(106, 'daily_orders', 7, '2026-03-12', '2026-03-12', 'daily_orders', 0.35, 0.86, 'exponential_smoothing', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(107, 'daily_orders', 7, '2026-03-13', '2026-03-13', 'daily_orders', 0.34, 0.81, 'exponential_smoothing', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(108, 'daily_orders', 7, '2026-03-14', '2026-03-14', 'daily_orders', 0.33, 0.77, 'exponential_smoothing', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(109, 'daily_orders', 7, '2026-03-15', '2026-03-15', 'daily_orders', 0.32, 0.73, 'exponential_smoothing', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(110, 'daily_orders', 7, '2026-03-16', '2026-03-16', 'daily_orders', 0.30, 0.69, 'exponential_smoothing', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(111, 'daily_orders', 7, '2026-03-17', '2026-03-17', 'daily_orders', 0.29, 0.64, 'exponential_smoothing', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(112, 'daily_orders', 7, '2026-03-18', '2026-03-18', 'daily_orders', 0.28, 0.60, 'exponential_smoothing', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(113, 'daily_orders', 7, '2026-03-12', '2026-03-12', 'daily_orders', 0.35, 0.86, 'exponential_smoothing', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(114, 'daily_orders', 7, '2026-03-13', '2026-03-13', 'daily_orders', 0.34, 0.81, 'exponential_smoothing', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(115, 'daily_orders', 7, '2026-03-14', '2026-03-14', 'daily_orders', 0.33, 0.77, 'exponential_smoothing', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(116, 'daily_orders', 7, '2026-03-15', '2026-03-15', 'daily_orders', 0.32, 0.73, 'exponential_smoothing', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(117, 'daily_orders', 7, '2026-03-16', '2026-03-16', 'daily_orders', 0.30, 0.69, 'exponential_smoothing', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(118, 'daily_orders', 7, '2026-03-17', '2026-03-17', 'daily_orders', 0.29, 0.64, 'exponential_smoothing', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(119, 'daily_orders', 7, '2026-03-18', '2026-03-18', 'daily_orders', 0.28, 0.60, 'exponential_smoothing', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(120, 'revenue', 7, '2026-03-12', '2026-03-12', 'revenue', 4703.69, 0.86, 'aov_multiplier', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(121, 'revenue', 7, '2026-03-13', '2026-03-13', 'revenue', 4569.30, 0.81, 'aov_multiplier', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(122, 'revenue', 7, '2026-03-14', '2026-03-14', 'revenue', 4434.91, 0.77, 'aov_multiplier', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(123, 'revenue', 7, '2026-03-15', '2026-03-15', 'revenue', 4300.52, 0.73, 'aov_multiplier', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(124, 'revenue', 7, '2026-03-16', '2026-03-16', 'revenue', 4031.74, 0.69, 'aov_multiplier', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(125, 'revenue', 7, '2026-03-17', '2026-03-17', 'revenue', 3897.34, 0.64, 'aov_multiplier', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(126, 'revenue', 7, '2026-03-18', '2026-03-18', 'revenue', 3762.95, 0.60, 'aov_multiplier', '2026-03-11 03:50:49', '2026-03-11 03:50:49'),
(127, 'daily_orders', 7, '2026-03-12', '2026-03-12', 'daily_orders', 0.35, 0.86, 'exponential_smoothing', '2026-03-11 03:50:50', '2026-03-11 03:50:50'),
(128, 'daily_orders', 7, '2026-03-13', '2026-03-13', 'daily_orders', 0.34, 0.81, 'exponential_smoothing', '2026-03-11 03:50:50', '2026-03-11 03:50:50'),
(129, 'daily_orders', 7, '2026-03-14', '2026-03-14', 'daily_orders', 0.33, 0.77, 'exponential_smoothing', '2026-03-11 03:50:50', '2026-03-11 03:50:50'),
(130, 'daily_orders', 7, '2026-03-15', '2026-03-15', 'daily_orders', 0.32, 0.73, 'exponential_smoothing', '2026-03-11 03:50:50', '2026-03-11 03:50:50'),
(131, 'daily_orders', 7, '2026-03-16', '2026-03-16', 'daily_orders', 0.30, 0.69, 'exponential_smoothing', '2026-03-11 03:50:50', '2026-03-11 03:50:50'),
(132, 'daily_orders', 7, '2026-03-17', '2026-03-17', 'daily_orders', 0.29, 0.64, 'exponential_smoothing', '2026-03-11 03:50:50', '2026-03-11 03:50:50'),
(133, 'daily_orders', 7, '2026-03-18', '2026-03-18', 'daily_orders', 0.28, 0.60, 'exponential_smoothing', '2026-03-11 03:50:50', '2026-03-11 03:50:50'),
(134, 'daily_orders', 7, '2026-03-12', '2026-03-12', 'daily_orders', 0.35, 0.86, 'exponential_smoothing', '2026-03-11 03:50:50', '2026-03-11 03:50:50'),
(135, 'daily_orders', 7, '2026-03-13', '2026-03-13', 'daily_orders', 0.34, 0.81, 'exponential_smoothing', '2026-03-11 03:50:50', '2026-03-11 03:50:50'),
(136, 'daily_orders', 7, '2026-03-14', '2026-03-14', 'daily_orders', 0.33, 0.77, 'exponential_smoothing', '2026-03-11 03:50:50', '2026-03-11 03:50:50'),
(137, 'daily_orders', 7, '2026-03-15', '2026-03-15', 'daily_orders', 0.32, 0.73, 'exponential_smoothing', '2026-03-11 03:50:50', '2026-03-11 03:50:50'),
(138, 'daily_orders', 7, '2026-03-16', '2026-03-16', 'daily_orders', 0.30, 0.69, 'exponential_smoothing', '2026-03-11 03:50:50', '2026-03-11 03:50:50'),
(139, 'daily_orders', 7, '2026-03-17', '2026-03-17', 'daily_orders', 0.29, 0.64, 'exponential_smoothing', '2026-03-11 03:50:50', '2026-03-11 03:50:50'),
(140, 'daily_orders', 7, '2026-03-18', '2026-03-18', 'daily_orders', 0.28, 0.60, 'exponential_smoothing', '2026-03-11 03:50:50', '2026-03-11 03:50:50'),
(141, 'revenue', 7, '2026-03-12', '2026-03-12', 'revenue', 4703.69, 0.86, 'aov_multiplier', '2026-03-11 03:50:50', '2026-03-11 03:50:50'),
(142, 'revenue', 7, '2026-03-13', '2026-03-13', 'revenue', 4569.30, 0.81, 'aov_multiplier', '2026-03-11 03:50:50', '2026-03-11 03:50:50'),
(143, 'revenue', 7, '2026-03-14', '2026-03-14', 'revenue', 4434.91, 0.77, 'aov_multiplier', '2026-03-11 03:50:50', '2026-03-11 03:50:50'),
(144, 'revenue', 7, '2026-03-15', '2026-03-15', 'revenue', 4300.52, 0.73, 'aov_multiplier', '2026-03-11 03:50:50', '2026-03-11 03:50:50'),
(145, 'revenue', 7, '2026-03-16', '2026-03-16', 'revenue', 4031.74, 0.69, 'aov_multiplier', '2026-03-11 03:50:50', '2026-03-11 03:50:50'),
(146, 'revenue', 7, '2026-03-17', '2026-03-17', 'revenue', 3897.34, 0.64, 'aov_multiplier', '2026-03-11 03:50:50', '2026-03-11 03:50:50'),
(147, 'revenue', 7, '2026-03-18', '2026-03-18', 'revenue', 3762.95, 0.60, 'aov_multiplier', '2026-03-11 03:50:50', '2026-03-11 03:50:50');

-- --------------------------------------------------------

--
-- Table structure for table `forecast_accuracy_metrics`
--

CREATE TABLE `forecast_accuracy_metrics` (
  `metric_id` int(11) NOT NULL,
  `forecast_id` int(11) DEFAULT NULL,
  `forecast_type` varchar(50) DEFAULT NULL,
  `predicted_value` decimal(10,2) DEFAULT NULL,
  `actual_value` decimal(10,2) DEFAULT NULL,
  `mean_absolute_error` decimal(10,2) DEFAULT NULL,
  `mean_absolute_percentage_error` decimal(5,2) DEFAULT NULL,
  `root_mean_squared_error` decimal(10,2) DEFAULT NULL,
  `accuracy_score` decimal(5,2) DEFAULT NULL,
  `evaluation_date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `franchise_applications`
--

CREATE TABLE `franchise_applications` (
  `id` int(11) NOT NULL,
  `application_number` varchar(50) NOT NULL,
  `user_id` int(11) NOT NULL,
  `business_name` varchar(255) NOT NULL,
  `business_type` enum('sole_proprietorship','partnership','corporation','llc') NOT NULL,
  `tin_number` varchar(50) NOT NULL,
  `dti_sec_number` varchar(100) NOT NULL,
  `bir_registration_number` varchar(100) NOT NULL,
  `mayors_permit` varchar(100) DEFAULT NULL,
  `business_address` text NOT NULL,
  `proposed_location` text NOT NULL,
  `contact_person` varchar(255) NOT NULL,
  `contact_phone` varchar(50) NOT NULL,
  `contact_email` varchar(255) NOT NULL,
  `capital_investment` decimal(12,2) NOT NULL,
  `business_experience` text NOT NULL,
  `marketing_plan` text NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `admin_notes` text DEFAULT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `franchise_applications`
--

INSERT INTO `franchise_applications` (`id`, `application_number`, `user_id`, `business_name`, `business_type`, `tin_number`, `dti_sec_number`, `bir_registration_number`, `mayors_permit`, `business_address`, `proposed_location`, `contact_person`, `contact_phone`, `contact_email`, `capital_investment`, `business_experience`, `marketing_plan`, `status`, `admin_notes`, `admin_id`, `reviewed_at`, `created_at`, `updated_at`) VALUES
(16, 'FR-20260126-000010294', 10, 'Lydias', 'sole_proprietorship', '123-123-231-232', '123123123123123213', '23223322323', NULL, 'asdasdas', 'asdasda', 'Local Account', '09123456789', '0', 600000.00, 'asdasdas', 'dasdasdasdsad', 'approved', '', 6, '2026-01-26 07:04:47', '2026-01-26 07:04:24', '2026-01-26 07:04:47'),
(17, 'FR-20260127-000011637', 11, 'Linda', 'sole_proprietorship', '123-123-231-232', '32323232332', '23223322323', NULL, 'asdasd', 'asdasdasdas', 'Local One', '09123456789', '0', 500000.00, 'asdasas', 'asasasas', 'rejected', 'bad', 6, '2026-01-27 11:59:37', '2026-01-27 11:59:08', '2026-01-27 11:59:37'),
(18, 'FR-20260127-000011132', 11, 'Linda', 'sole_proprietorship', '341-131-221-331', '123123123123123213', '23223322323', NULL, 'asdasd', 'asdasd', 'Local One', '09123456789', '0', 4000000.00, 'asdasdasd', 'asasdasasas', 'approved', 'Great', 6, '2026-01-27 12:00:52', '2026-01-27 12:00:36', '2026-01-27 12:00:52'),
(21, 'FR-20260325-000031-E7D2', 31, 'justine business', 'partnership', '123', '123', '123', '123', 'asd', 'asd', 'justine santos', '09917471283', 'justinehero033@gmail.com', 1000000.00, 'asd', 'asd', 'approved', 'asdasd', 9, '2026-03-25 06:03:10', '2026-03-25 06:02:09', '2026-03-25 06:03:10');

-- --------------------------------------------------------

--
-- Table structure for table `franchise_documents`
--

CREATE TABLE `franchise_documents` (
  `id` int(11) NOT NULL,
  `application_id` int(11) NOT NULL,
  `document_type` enum('dti_doc','bir_doc','mayor_doc','valid_id','address_proof','bank_proof') NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `franchise_documents`
--

INSERT INTO `franchise_documents` (`id`, `application_id`, `document_type`, `file_name`, `file_path`, `uploaded_at`) VALUES
(91, 16, 'dti_doc', '16_dti_doc_1769411064_etst.png', 'uploads/franchise_documents/16_dti_doc_1769411064_etst.png', '2026-01-26 07:04:24'),
(92, 16, 'bir_doc', '16_bir_doc_1769411064_etst.png', 'uploads/franchise_documents/16_bir_doc_1769411064_etst.png', '2026-01-26 07:04:24'),
(93, 16, 'mayor_doc', '16_mayor_doc_1769411064_etst.png', 'uploads/franchise_documents/16_mayor_doc_1769411064_etst.png', '2026-01-26 07:04:24'),
(94, 16, 'valid_id', '16_valid_id_1769411064_etst.png', 'uploads/franchise_documents/16_valid_id_1769411064_etst.png', '2026-01-26 07:04:24'),
(95, 16, 'address_proof', '16_address_proof_1769411064_etst.png', 'uploads/franchise_documents/16_address_proof_1769411064_etst.png', '2026-01-26 07:04:24'),
(96, 16, 'bank_proof', '16_bank_proof_1769411064_etst.png', 'uploads/franchise_documents/16_bank_proof_1769411064_etst.png', '2026-01-26 07:04:24'),
(97, 17, 'dti_doc', '17_dti_doc_1769515148_etst.png', 'uploads/franchise_documents/17_dti_doc_1769515148_etst.png', '2026-01-27 11:59:08'),
(98, 17, 'bir_doc', '17_bir_doc_1769515148_etst.png', 'uploads/franchise_documents/17_bir_doc_1769515148_etst.png', '2026-01-27 11:59:08'),
(99, 17, 'mayor_doc', '17_mayor_doc_1769515148_etst.png', 'uploads/franchise_documents/17_mayor_doc_1769515148_etst.png', '2026-01-27 11:59:08'),
(100, 17, 'valid_id', '17_valid_id_1769515148_etst.png', 'uploads/franchise_documents/17_valid_id_1769515148_etst.png', '2026-01-27 11:59:08'),
(101, 17, 'address_proof', '17_address_proof_1769515148_etst.png', 'uploads/franchise_documents/17_address_proof_1769515148_etst.png', '2026-01-27 11:59:08'),
(102, 17, 'bank_proof', '17_bank_proof_1769515148_etst.png', 'uploads/franchise_documents/17_bank_proof_1769515148_etst.png', '2026-01-27 11:59:08'),
(103, 18, 'dti_doc', '18_dti_doc_1769515236_etst.png', 'uploads/franchise_documents/18_dti_doc_1769515236_etst.png', '2026-01-27 12:00:36'),
(104, 18, 'bir_doc', '18_bir_doc_1769515236_etst.png', 'uploads/franchise_documents/18_bir_doc_1769515236_etst.png', '2026-01-27 12:00:36'),
(105, 18, 'mayor_doc', '18_mayor_doc_1769515236_etst.png', 'uploads/franchise_documents/18_mayor_doc_1769515236_etst.png', '2026-01-27 12:00:36'),
(106, 18, 'valid_id', '18_valid_id_1769515236_etst.png', 'uploads/franchise_documents/18_valid_id_1769515236_etst.png', '2026-01-27 12:00:36'),
(107, 18, 'address_proof', '18_address_proof_1769515236_etst.png', 'uploads/franchise_documents/18_address_proof_1769515236_etst.png', '2026-01-27 12:00:36'),
(108, 18, 'bank_proof', '18_bank_proof_1769515236_etst.png', 'uploads/franchise_documents/18_bank_proof_1769515236_etst.png', '2026-01-27 12:00:36'),
(109, 21, 'dti_doc', '21_dti_doc_1774418529_6866_dwa.png', 'uploads/franchise_documents/21_dti_doc_1774418529_6866_dwa.png', '2026-03-25 06:02:09'),
(110, 21, 'bir_doc', '21_bir_doc_1774418529_4966_dwa.png', 'uploads/franchise_documents/21_bir_doc_1774418529_4966_dwa.png', '2026-03-25 06:02:09'),
(111, 21, 'mayor_doc', '21_mayor_doc_1774418529_3263_dwa.png', 'uploads/franchise_documents/21_mayor_doc_1774418529_3263_dwa.png', '2026-03-25 06:02:09'),
(112, 21, 'valid_id', '21_valid_id_1774418529_8334_dwa.png', 'uploads/franchise_documents/21_valid_id_1774418529_8334_dwa.png', '2026-03-25 06:02:09'),
(113, 21, 'address_proof', '21_address_proof_1774418529_2846_dwa.png', 'uploads/franchise_documents/21_address_proof_1774418529_2846_dwa.png', '2026-03-25 06:02:09'),
(114, 21, 'bank_proof', '21_bank_proof_1774418529_8585_dwa.png', 'uploads/franchise_documents/21_bank_proof_1774418529_8585_dwa.png', '2026-03-25 06:02:09');

-- --------------------------------------------------------

--
-- Table structure for table `hr_reports_cache`
--

CREATE TABLE `hr_reports_cache` (
  `id` int(11) NOT NULL,
  `report_type` varchar(100) NOT NULL,
  `report_month` int(11) DEFAULT NULL,
  `report_year` int(11) DEFAULT NULL,
  `report_data` longtext DEFAULT NULL,
  `filters` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`filters`)),
  `generated_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inventory`
--

CREATE TABLE `inventory` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `current_stock` int(11) NOT NULL DEFAULT 0,
  `min_stock_level` int(11) NOT NULL DEFAULT 10,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_archived` tinyint(1) DEFAULT 0,
  `inventory_date` date NOT NULL DEFAULT curdate()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inventory`
--

INSERT INTO `inventory` (`id`, `product_id`, `current_stock`, `min_stock_level`, `last_updated`, `is_archived`, `inventory_date`) VALUES
(1, 12, 0, 10, '2026-01-19 07:35:14', 0, '2026-02-16'),
(2, 13, 0, 10, '2026-01-19 07:35:14', 0, '2026-02-16'),
(3, 3, 0, 10, '2026-01-19 07:35:14', 0, '2026-02-16'),
(4, 4, 0, 10, '2026-01-19 07:35:14', 0, '2026-02-16'),
(5, 5, 0, 10, '2026-01-19 07:35:14', 0, '2026-02-16'),
(6, 6, 10, 10, '2026-01-29 08:20:18', 0, '2026-02-16'),
(7, 7, 0, 10, '2026-02-17 13:40:40', 0, '2026-02-16'),
(8, 8, 0, 10, '2026-01-19 07:35:14', 0, '2026-02-16'),
(9, 9, 0, 10, '2026-01-19 07:35:14', 0, '2026-02-16'),
(10, 10, 0, 10, '2026-01-19 07:35:14', 0, '2026-02-16'),
(11, 11, 0, 10, '2026-02-17 11:40:40', 0, '2026-02-16'),
(12, 1, 100, 10, '2026-02-01 09:51:00', 0, '2026-02-16'),
(13, 2, 0, 10, '2026-02-17 10:00:22', 1, '2026-02-16'),
(14, 17, 1, 5, '2026-01-26 06:39:57', 0, '2026-02-16'),
(15, 14, 5, 5, '2026-02-17 10:01:36', 1, '2026-02-16'),
(16, 20, 10, 5, '2026-02-01 12:01:51', 0, '2026-02-16'),
(17, 19, 5, 5, '2026-02-16 15:19:43', 0, '2026-02-16'),
(18, 2, 7, 5, '2026-02-17 13:59:37', 0, '2026-02-17'),
(19, 14, 14, 5, '2026-02-17 10:25:07', 0, '2026-02-17'),
(20, 7, 4, 5, '2026-02-17 15:28:34', 0, '2026-02-17'),
(21, 1, 1, 5, '2026-02-17 14:57:29', 0, '2026-02-17'),
(26, 4, -6, 5, '2026-02-17 12:45:48', 0, '2026-02-17'),
(27, 11, 0, 5, '2026-02-17 14:00:35', 0, '2026-02-17'),
(28, 6, 7, 5, '2026-02-17 14:43:07', 0, '2026-02-17'),
(29, 3, 3, 5, '2026-02-17 14:36:52', 0, '2026-02-17'),
(30, 11, 5, 5, '2026-02-24 14:08:09', 0, '2026-02-24'),
(31, 2, 2, 5, '2026-02-24 14:08:09', 0, '2026-02-24'),
(32, 7, 5, 5, '2026-02-24 15:17:19', 0, '2026-02-24'),
(33, 11, 0, 5, '2026-02-24 17:08:21', 0, '2026-02-25'),
(34, 21, 6, 5, '2026-03-11 02:17:49', 0, '2026-03-11'),
(35, 11, 10, 5, '2026-03-11 06:04:37', 0, '2026-03-11'),
(36, 2, 10, 5, '2026-03-11 06:04:42', 0, '2026-03-11'),
(37, 7, 10, 5, '2026-03-11 06:04:46', 0, '2026-03-11'),
(38, 6, 10, 5, '2026-03-11 06:05:19', 0, '2026-03-11'),
(39, 21, 3, 5, '2026-03-13 03:32:06', 0, '2026-03-13'),
(40, 2, -1, 5, '2026-03-16 06:33:26', 0, '2026-03-16'),
(41, 3, 42, 5, '2026-03-16 09:08:45', 0, '2026-03-16'),
(42, 11, 12208, 5, '2026-03-17 14:48:00', 0, '2026-03-17'),
(43, 5, 11, 5, '2026-03-19 05:53:09', 0, '2026-03-19'),
(44, 26, 6, 5, '2026-03-23 18:07:14', 0, '2026-03-24'),
(45, 1, 10, 5, '2026-03-25 14:23:05', 0, '2026-03-25'),
(46, 2, 10, 5, '2026-03-25 14:23:05', 0, '2026-03-25'),
(47, 3, 10, 5, '2026-03-25 14:23:05', 0, '2026-03-25'),
(48, 4, 10, 5, '2026-03-25 14:23:05', 0, '2026-03-25'),
(49, 5, 9, 5, '2026-03-25 14:36:12', 0, '2026-03-25'),
(50, 6, 10, 5, '2026-03-25 14:23:05', 0, '2026-03-25'),
(51, 7, 10, 5, '2026-03-25 14:23:05', 0, '2026-03-25'),
(52, 8, 10, 10, '2026-03-25 14:23:05', 0, '2026-03-25'),
(53, 9, 10, 10, '2026-03-25 14:23:05', 0, '2026-03-25'),
(54, 11, 10, 5, '2026-03-25 14:23:05', 0, '2026-03-25'),
(55, 12, 10, 10, '2026-03-25 14:23:05', 0, '2026-03-25'),
(56, 13, 10, 10, '2026-03-25 14:23:05', 0, '2026-03-25'),
(57, 14, 10, 5, '2026-03-25 14:23:05', 0, '2026-03-25'),
(58, 21, 10, 5, '2026-03-25 14:23:05', 0, '2026-03-25'),
(59, 22, 10, 5, '2026-03-25 14:23:05', 0, '2026-03-25'),
(60, 23, 10, 5, '2026-03-25 14:23:05', 0, '2026-03-25'),
(61, 24, 10, 5, '2026-03-25 14:23:05', 0, '2026-03-25'),
(62, 25, 10, 5, '2026-03-25 14:23:05', 0, '2026-03-25'),
(63, 26, 10, 5, '2026-03-25 14:23:05', 0, '2026-03-25'),
(64, 27, 10, 5, '2026-03-25 14:23:05', 0, '2026-03-25'),
(76, 5, 9, 5, '2026-03-25 17:36:39', 0, '2026-03-26'),
(77, 1, 10, 5, '2026-03-27 03:16:52', 0, '2026-03-27'),
(78, 2, 10, 5, '2026-03-27 03:16:52', 0, '2026-03-27'),
(79, 3, 10, 5, '2026-03-27 03:16:52', 0, '2026-03-27'),
(80, 4, 10, 5, '2026-03-27 03:16:52', 0, '2026-03-27'),
(81, 5, 10, 5, '2026-03-27 03:16:52', 0, '2026-03-27'),
(82, 6, 10, 5, '2026-03-27 03:16:52', 0, '2026-03-27'),
(83, 7, 10, 5, '2026-03-27 03:16:52', 0, '2026-03-27'),
(84, 8, 10, 10, '2026-03-27 03:16:52', 0, '2026-03-27'),
(85, 9, 10, 10, '2026-03-27 03:16:52', 0, '2026-03-27'),
(86, 11, 10, 5, '2026-03-27 03:16:52', 0, '2026-03-27'),
(87, 12, 10, 10, '2026-03-27 03:16:52', 0, '2026-03-27'),
(88, 13, 10, 10, '2026-03-27 03:16:52', 0, '2026-03-27'),
(89, 14, 10, 5, '2026-03-27 03:16:52', 0, '2026-03-27'),
(90, 21, 10, 5, '2026-03-27 03:16:52', 0, '2026-03-27'),
(91, 22, 10, 5, '2026-03-27 03:16:52', 0, '2026-03-27'),
(92, 23, 10, 5, '2026-03-27 03:16:52', 0, '2026-03-27'),
(93, 24, 10, 5, '2026-03-27 03:16:52', 0, '2026-03-27'),
(94, 25, 10, 5, '2026-03-27 03:16:52', 0, '2026-03-27'),
(95, 26, 10, 5, '2026-03-27 03:16:52', 0, '2026-03-27'),
(96, 27, 10, 5, '2026-03-27 03:16:52', 0, '2026-03-27');

-- --------------------------------------------------------

--
-- Table structure for table `inventory_history`
--

CREATE TABLE `inventory_history` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `adjustment_type` enum('received','add','reduce','damage','correction','created','restored','archived','automation') NOT NULL DEFAULT 'correction',
  `quantity_changed` int(11) NOT NULL,
  `previous_stock` int(11) NOT NULL,
  `new_stock` int(11) NOT NULL,
  `notes` text DEFAULT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inventory_history`
--

INSERT INTO `inventory_history` (`id`, `product_id`, `adjustment_type`, `quantity_changed`, `previous_stock`, `new_stock`, `notes`, `admin_id`, `created_at`) VALUES
(1, 11, 'add', 123123, 0, 123123, '', 9, '2026-01-22 07:17:16'),
(2, 11, 'add', 123123, 123123, 246246, '', 9, '2026-01-22 07:17:21'),
(3, 2, 'add', 30, 0, 30, 'barely stocks', 6, '2026-01-23 07:35:28'),
(4, 17, '', 1, 0, 1, 'Initial inventory created', 6, '2026-01-26 06:39:57'),
(5, 6, 'received', 5, 0, 5, '', 9, '2026-01-29 08:20:10'),
(6, 6, 'received', 5, 5, 10, '', 9, '2026-01-29 08:20:18'),
(7, 14, '', 100, 0, 100, 'Initial inventory created', 9, '2026-01-30 08:55:55'),
(8, 7, 'add', 16, 0, 16, '', 9, '2026-02-01 09:50:32'),
(9, 1, 'add', 100, 0, 100, '1000', 9, '2026-02-01 09:51:00'),
(10, 20, '', 10, 0, 10, 'Initial inventory created', 9, '2026-02-01 12:01:51'),
(11, 11, 'received', 12, 246246, 246258, '', 9, '2026-02-01 12:02:50'),
(12, 11, 'received', 12, 246258, 246270, '', 9, '2026-02-01 12:04:49'),
(13, 14, '', 0, 100, 100, 'Inventory archived', 9, '2026-02-01 12:05:06'),
(14, 14, '', 5, 0, 5, 'Inventory restored from archive', 9, '2026-02-16 15:19:18'),
(15, 19, '', 5, 0, 5, 'Initial inventory created', 9, '2026-02-16 15:19:43'),
(16, 7, 'reduce', 1, 16, 15, 'asd (Date: 2026-02-16)', 9, '2026-02-16 15:41:26'),
(17, 7, 'reduce', 1, 15, 14, 'asd (Date: 2026-02-16)', 9, '2026-02-16 15:47:38'),
(18, 7, 'reduce', 1, 14, 13, ' (Date: 2026-02-16)', 9, '2026-02-16 15:47:59'),
(19, 2, 'reduce', 1, 30, 29, ' (Date: 2026-02-16)', 9, '2026-02-16 15:49:08'),
(20, 2, 'reduce', 28, 29, 1, ' (Date: 2026-02-16)', 9, '2026-02-16 15:49:17'),
(21, 2, 'reduce', 28, 1, 0, ' (Date: 2026-02-16)', 9, '2026-02-16 15:53:12'),
(22, 2, 'add', 1, 1, 2, ' (Date: 2026-02-17)', 9, '2026-02-17 09:59:39'),
(23, 2, 'add', 1, 2, 3, ' (Date: 2026-02-17)', 9, '2026-02-17 09:59:43'),
(24, 2, 'add', 10, 3, 13, 'asd (Date: 2026-02-17)', 9, '2026-02-17 09:59:55'),
(25, 2, 'add', 10, 13, 23, 'asd (Date: 2026-02-17)', 9, '2026-02-17 10:00:03'),
(26, 2, 'reduce', 5, 23, 18, ' (Date: 2026-02-17)', 9, '2026-02-17 10:00:17'),
(27, 2, '', 0, 0, 0, 'Inventory archived', 9, '2026-02-17 10:00:22'),
(28, 2, '', 0, 18, 18, 'Inventory archived', 9, '2026-02-17 10:00:22'),
(30, 2, '', 5, 0, 5, 'Inventory restored from archive', 9, '2026-02-17 10:00:33'),
(31, 14, 'reduce', 4, 4, 0, ' (Date: 2026-02-17)', 9, '2026-02-17 10:01:24'),
(32, 14, 'reduce', 4, 0, 0, ' (Date: 2026-02-17)', 9, '2026-02-17 10:01:29'),
(33, 14, '', 0, 5, 5, 'Inventory archived', 9, '2026-02-17 10:01:36'),
(34, 14, '', 0, 0, 0, 'Inventory archived', 9, '2026-02-17 10:01:36'),
(36, 14, '', 4, 0, 4, 'Inventory restored from archive', 9, '2026-02-17 10:01:42'),
(37, 7, '', 5, 0, 5, 'Initial inventory created', 9, '2026-02-17 10:24:29'),
(38, 2, 'add', 5, 5, 10, '123 (Date: 2026-02-17)', 9, '2026-02-17 10:24:54'),
(39, 14, 'received', 5, 4, 9, '123 (Date: 2026-02-17)', 9, '2026-02-17 10:25:03'),
(40, 14, 'received', 5, 9, 14, '123 (Date: 2026-02-17)', 9, '2026-02-17 10:25:07'),
(41, 1, '', 5, 0, 5, 'Initial inventory created', 9, '2026-02-17 10:25:30'),
(42, 7, 'add', 1, 5, 6, ' (Date: 2026-02-17)', 9, '2026-02-17 10:51:42'),
(43, 7, 'add', 1, 6, 7, ' (Date: 2026-02-17)', 9, '2026-02-17 10:52:39'),
(44, 7, 'add', 1, 7, 8, ' (Date: 2026-02-17)', 9, '2026-02-17 10:58:10'),
(45, 7, 'add', 1, 8, 9, ' (Date: 2026-02-17)', 9, '2026-02-17 10:58:13'),
(46, 1, 'reduce', 1, 5, 4, ' (Date: 2026-02-17)', 9, '2026-02-17 11:08:47'),
(47, 1, 'reduce', 1, 4, 3, ' (Date: 2026-02-17)', 9, '2026-02-17 11:08:50'),
(48, 1, 'reduce', 1, 3, 2, ' (Date: 2026-02-17)', 9, '2026-02-17 11:20:45'),
(49, 1, 'reduce', 2, 2, 0, ' (Date: 2026-02-17)', 9, '2026-02-17 12:27:10'),
(50, 1, 'reduce', 2, 0, 0, ' (Date: 2026-02-17)', 9, '2026-02-17 12:27:15'),
(51, 1, 'add', 5, 0, 5, ' (Date: 2026-02-17)', 9, '2026-02-17 12:35:59'),
(52, 1, 'add', 5, 5, 10, ' (Date: 2026-02-17)', 9, '2026-02-17 12:41:01'),
(53, 7, 'received', 5, 8, 13, ' (Date: 2026-02-17)', 9, '2026-02-17 13:33:12'),
(54, 7, 'received', 5, 13, 18, ' (Date: 2026-02-17)', 9, '2026-02-17 13:34:11'),
(55, 11, '', 19, 0, 19, 'Initial inventory created', 9, '2026-02-17 13:38:24'),
(56, 7, 'reduce', 13, 13, 0, ' (Date: 2026-02-16)', 9, '2026-02-17 13:40:40'),
(57, 7, 'reduce', 15, 18, 3, ' (Date: 2026-02-17)', 9, '2026-02-17 13:40:49'),
(58, 7, 'reduce', 1, 3, 2, 'Order #ORD-20260217-699472F', NULL, '2026-02-17 13:54:22'),
(59, 2, 'reduce', 3, 10, 7, 'Order #ORD-20260217-6994743', NULL, '2026-02-17 13:59:37'),
(60, 11, 'reduce', 19, 19, 0, 'Order #ORD-20260217-6994747', NULL, '2026-02-17 14:00:35'),
(61, 3, 'add', 5, -2, 3, ' (Date: 2026-02-17)', 9, '2026-02-17 14:36:52'),
(62, 6, 'add', 14, -3, 11, ' (Date: 2026-02-17)', 9, '2026-02-17 14:37:01'),
(63, 6, 'reduce', 1, 11, 10, 'Order #ORD-20260217-69947E0', NULL, '2026-02-17 14:42:11'),
(64, 6, 'reduce', 3, 10, 7, 'Order #ORD-20260217-69947E6', NULL, '2026-02-17 14:43:07'),
(65, 7, 'add', 5, 0, 5, ' (Date: 2026-02-17)', 9, '2026-02-17 14:46:01'),
(66, 1, 'reduce', 4, 5, 1, 'Order #ORD-20260217-699481C', NULL, '2026-02-17 14:57:29'),
(67, 7, 'reduce', 1, 5, 4, 'Order #ORD-20260217-6994890', NULL, '2026-02-17 15:28:34'),
(68, 11, '', 15, 0, 15, 'Initial inventory created', 9, '2026-02-24 12:18:24'),
(69, 11, 'reduce', 4, 15, 11, 'Order #ORD-20260224-699D971', NULL, '2026-02-24 12:18:52'),
(70, 11, 'reduce', 2, 11, 9, 'Order #ORD-20260224-699D99C', NULL, '2026-02-24 12:30:23'),
(71, 11, 'reduce', 1, 9, 8, 'Order #ORD-20260224-699D9A0', NULL, '2026-02-24 12:31:18'),
(72, 2, '', 5, 0, 5, 'Initial inventory created', 9, '2026-02-24 13:28:39'),
(73, 11, 'reduce', 1, 8, 7, 'Order #ORD-20260224-699DA79', NULL, '2026-02-24 13:29:14'),
(74, 2, 'reduce', 1, 5, 4, 'Order #ORD-20260224-699DA79', NULL, '2026-02-24 13:29:14'),
(75, 11, 'reduce', 1, 7, 6, 'Order #ORD-20260224-699DAC0', NULL, '2026-02-24 13:48:11'),
(76, 2, 'reduce', 1, 4, 3, 'Order #ORD-20260224-699DAC0', NULL, '2026-02-24 13:48:11'),
(77, 11, 'reduce', 1, 6, 5, 'Order #ORD-20260224-699DB0B', NULL, '2026-02-24 14:08:09'),
(78, 2, 'reduce', 1, 3, 2, 'Order #ORD-20260224-699DB0B', NULL, '2026-02-24 14:08:09'),
(79, 7, '', 5, 0, 5, 'Initial inventory created', 9, '2026-02-24 15:17:19'),
(80, 11, '', 5, 0, 5, 'Initial inventory created', 9, '2026-02-24 17:00:46'),
(81, 11, 'reduce', 5, 5, 0, 'Walk-in Order #WALK-20260225-21F93E80', NULL, '2026-02-24 17:08:21'),
(82, 21, '', 10, 0, 10, 'Initial inventory created', 9, '2026-03-11 02:17:08'),
(83, 21, 'reduce', 3, 10, 7, 'Walk-in Order #WALK-20260311-14D15AA8', NULL, '2026-03-11 02:17:29'),
(84, 21, 'reduce', 1, 7, 6, 'Walk-in Order #WALK-20260311-8309CEFB', NULL, '2026-03-11 02:17:49'),
(85, 11, '', 10, 0, 10, 'Initial inventory created', 9, '2026-03-11 06:04:37'),
(86, 2, '', 10, 0, 10, 'Initial inventory created', 9, '2026-03-11 06:04:42'),
(87, 7, '', 10, 0, 10, 'Initial inventory created', 9, '2026-03-11 06:04:46'),
(88, 6, '', 10, 0, 10, 'Initial inventory created', 9, '2026-03-11 06:05:19'),
(89, 21, '', 5, 0, 5, 'Initial inventory created', 9, '2026-03-12 16:13:03'),
(90, 21, 'reduce', 1, 5, 4, 'Order #ORD-20260313-69B37B9', NULL, '2026-03-13 02:51:35'),
(91, 21, 'reduce', 1, 4, 3, 'Order #ORD-20260313-69B3851', NULL, '2026-03-13 03:32:06'),
(92, 2, '', 5, 0, 5, 'Initial inventory created', 9, '2026-03-16 05:45:01'),
(93, 2, 'reduce', 1, 5, 4, 'Order #ORD-20260316-69B7993', NULL, '2026-03-16 05:46:47'),
(94, 2, 'reduce', 1, 4, 3, 'Order #ORD-20260316-69B79F4', NULL, '2026-03-16 06:12:42'),
(95, 2, 'reduce', 1, 3, 2, 'Order #ORD-20260316-69B7A2C', NULL, '2026-03-16 06:33:25'),
(96, 2, 'reduce', 1, 2, 1, 'Order #ORD-20260316-69B7A2C', NULL, '2026-03-16 06:33:25'),
(97, 2, 'reduce', 1, 1, 0, 'Order #ORD-20260316-69B7A2C', NULL, '2026-03-16 06:33:26'),
(98, 2, 'reduce', 1, 0, -1, 'Order #ORD-20260316-69B7A2C', NULL, '2026-03-16 06:33:26'),
(99, 3, '', 50, 0, 50, 'Initial inventory created', 9, '2026-03-16 06:46:27'),
(100, 3, 'reduce', 1, 50, 49, 'Order #ORD-20260316-69B7A8C', NULL, '2026-03-16 06:53:08'),
(101, 3, 'reduce', 2, 49, 47, 'Order #ORD-20260316-69B7AA8', NULL, '2026-03-16 07:00:38'),
(102, 3, 'reduce', 1, 47, 46, 'Order #ORD-20260316-69B7ADA', NULL, '2026-03-16 07:13:56'),
(103, 3, 'reduce', 1, 46, 45, 'Order #ORD-20260316-69B7B22', NULL, '2026-03-16 07:33:10'),
(104, 3, 'reduce', 3, 45, 42, 'Order #ORD-20260316-69B7C88', NULL, '2026-03-16 09:08:45'),
(105, 11, '', 12213, 0, 12213, 'Initial inventory created', 1, '2026-03-17 05:45:10'),
(106, 11, 'reduce', 1, 12213, 12212, 'Order #ORD-20260317-69B8EA7', NULL, '2026-03-17 05:45:43'),
(107, 11, 'reduce', 1, 12212, 12211, 'Order #ORD-20260317-69B9049', NULL, '2026-03-17 07:37:05'),
(108, 11, 'reduce', 1, 12211, 12210, 'Order #ORD-20260317-69B958F', NULL, '2026-03-17 13:37:23'),
(109, 11, 'reduce', 1, 12210, 12209, 'Order #ORD-20260317-69B95DB', NULL, '2026-03-17 13:57:24'),
(110, 11, 'reduce', 1, 12209, 12208, 'Walk-in Order #WALK-20260317-A2FF528E', NULL, '2026-03-17 14:48:00'),
(111, 5, '', 11, 0, 11, 'Initial inventory created', 9, '2026-03-19 05:53:09'),
(112, 26, '', 12, 0, 12, 'Initial inventory created', 9, '2026-03-23 17:01:45'),
(113, 26, 'reduce', 1, 12, 11, 'Order #ORD-20260324-69C1728', NULL, '2026-03-23 17:04:16'),
(114, 26, 'reduce', 1, 11, 10, 'Order #ORD-20260324-69C17BB', NULL, '2026-03-23 17:43:35'),
(115, 26, 'reduce', 1, 10, 9, 'Order #ORD-20260324-69C17C1', NULL, '2026-03-23 17:45:13'),
(116, 26, 'reduce', 1, 9, 8, 'Order #ORD-20260324-69C17DF', NULL, '2026-03-23 17:53:03'),
(117, 26, 'reduce', 1, 8, 7, 'Order #ORD-20260324-69C17FE', NULL, '2026-03-23 18:02:14'),
(118, 26, 'reduce', 1, 7, 6, 'Order #ORD-20260324-69C1814', NULL, '2026-03-23 18:07:14'),
(119, 5, 'reduce', 1, 10, 9, 'Order #ORD-20260325-69C3F2C', NULL, '2026-03-25 14:36:12'),
(120, 5, 'reduce', 1, 10, 9, 'Order #ORD-20260326-69C41C0', NULL, '2026-03-25 17:36:39');

-- --------------------------------------------------------

--
-- Stand-in structure for view `job_openings`
-- (See below for the actual view)
--
CREATE TABLE `job_openings` (
`id` int(11)
,`position_title` varchar(100)
,`job_title` varchar(100)
,`department_id` int(11)
,`description` text
,`requirements` text
,`salary_range_min` decimal(12,2)
,`salary_range_max` decimal(12,2)
,`employment_type` varchar(50)
,`status` enum('open','filled','closed','on_hold')
,`posted_date` date
,`closing_date` date
,`created_by` int(11)
,`created_at` timestamp
,`updated_at` timestamp
);

-- --------------------------------------------------------

--
-- Table structure for table `job_positions`
--

CREATE TABLE `job_positions` (
  `id` int(11) NOT NULL,
  `position_title` varchar(100) NOT NULL,
  `department_id` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `requirements` text DEFAULT NULL,
  `salary_range_min` decimal(12,2) DEFAULT NULL,
  `salary_range_max` decimal(12,2) DEFAULT NULL,
  `employment_type` varchar(50) DEFAULT NULL,
  `status` enum('open','filled','closed','on_hold') DEFAULT 'open',
  `posted_date` date NOT NULL,
  `closing_date` date DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `kpi_metrics`
--

CREATE TABLE `kpi_metrics` (
  `metric_id` int(11) NOT NULL,
  `metric_name` varchar(100) NOT NULL,
  `metric_value` decimal(10,2) DEFAULT NULL,
  `metric_date` date NOT NULL,
  `period_type` enum('daily','weekly','monthly','quarterly') DEFAULT 'daily',
  `notes` text DEFAULT NULL,
  `recorded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kpi_metrics`
--

INSERT INTO `kpi_metrics` (`metric_id`, `metric_name`, `metric_value`, `metric_date`, `period_type`, `notes`, `recorded_at`) VALUES
(1, 'forecast_accuracy', 87.50, '2026-03-11', 'daily', 'Daily forecast accuracy measure', '2026-03-11 05:22:18'),
(2, 'decision_implementation_rate', 91.20, '2026-03-11', 'daily', 'Percentage of decisions implemented', '2026-03-11 05:22:18'),
(3, 'avg_roi_from_decisions', 23.00, '2026-03-11', 'daily', 'Average ROI from implemented decisions', '2026-03-11 05:22:18'),
(4, 'system_uptime', 99.90, '2026-03-11', 'daily', 'System availability percentage', '2026-03-11 05:22:18');

-- --------------------------------------------------------

--
-- Table structure for table `leave_balance`
--

CREATE TABLE `leave_balance` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `leave_type` enum('sick','vacation','personal','maternity','paternity','emergency') NOT NULL,
  `year` int(11) NOT NULL,
  `initial_balance` decimal(5,2) DEFAULT 0.00,
  `used_days` decimal(5,2) DEFAULT 0.00,
  `balance_remaining` decimal(5,2) DEFAULT 0.00,
  `carry_over` decimal(5,2) DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `leave_requests`
--

CREATE TABLE `leave_requests` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `leave_type` varchar(100) DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `reason` text DEFAULT NULL,
  `proof_path` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','rejected','cancelled') DEFAULT 'pending',
  `reviewed_by` int(11) DEFAULT NULL,
  `review_notes` text DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `leave_balance_before` decimal(5,2) DEFAULT NULL,
  `leave_balance_after` decimal(5,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `leave_requests`
--

INSERT INTO `leave_requests` (`id`, `employee_id`, `leave_type`, `start_date`, `end_date`, `reason`, `proof_path`, `status`, `reviewed_by`, `review_notes`, `reviewed_at`, `created_at`, `updated_at`, `leave_balance_before`, `leave_balance_after`) VALUES
(1, 7, 'Sick Leave', '2026-02-10', '2026-02-14', 'asd', '../uploads/leave_proofs/proof_7_1770653574.png', 'rejected', 9, '', '2026-02-10 15:16:49', '2026-02-09 16:12:54', '2026-02-10 15:16:49', NULL, NULL),
(2, 7, 'Sick Leave', '2026-02-17', '2026-02-21', 'asdasd', '../uploads/leave_proofs/proof_7_1771328956.png', 'approved', 9, NULL, '2026-02-17 11:49:39', '2026-02-17 11:49:16', '2026-02-17 11:49:39', NULL, NULL),
(3, 7, 'Sick Leave', '2026-02-17', '2026-02-17', 'asdasd', '../uploads/leave_proofs/proof_7_1771329165.png', 'rejected', 9, '', '2026-02-17 12:13:07', '2026-02-17 11:52:45', '2026-02-17 12:13:07', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `leave_types`
--

CREATE TABLE `leave_types` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `requires_proof` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 if proof is mandatory, 0 otherwise',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `leave_types`
--

INSERT INTO `leave_types` (`id`, `name`, `description`, `requires_proof`, `is_active`, `created_at`) VALUES
(1, 'Sick Leave', 'Leave taken due to illness or medical appointments.', 1, 1, '2026-02-09 15:41:53'),
(2, 'Vacation Leave', 'Paid time off for leisure and personal travel.', 0, 1, '2026-02-09 15:41:53'),
(3, 'Emergency Leave', 'Leave for unforeseen urgent personal or family matters.', 1, 1, '2026-02-09 15:41:53'),
(4, 'Personal Leave', 'Leave for personal reasons not covered by other types.', 0, 1, '2026-02-09 15:41:53'),
(5, 'Maternity Leave', 'Leave for new mothers, as per company policy and law.', 1, 1, '2026-02-09 15:41:53'),
(6, 'Paternity Leave', 'Leave for new fathers, as per company policy and law.', 1, 1, '2026-02-09 15:41:53'),
(7, 'Bereavement Leave', 'Leave taken due to the death of a close family member.', 0, 1, '2026-02-09 15:41:53');

-- --------------------------------------------------------

--
-- Table structure for table `login_history`
--

CREATE TABLE `login_history` (
  `login_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `login_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `logout_time` timestamp NULL DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `login_status` enum('success','failure') DEFAULT 'success',
  `failure_reason` varchar(100) DEFAULT NULL,
  `session_id` varchar(64) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `logistics_api_logs`
--

CREATE TABLE `logistics_api_logs` (
  `id` int(11) NOT NULL,
  `provider_name` varchar(100) DEFAULT NULL,
  `request_type` varchar(50) DEFAULT NULL,
  `request_data` longtext DEFAULT NULL,
  `response_data` longtext DEFAULT NULL,
  `http_status_code` int(11) DEFAULT NULL,
  `success` tinyint(1) DEFAULT NULL,
  `error_message` text DEFAULT NULL,
  `execution_time_ms` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `logistics_api_logs`
--

INSERT INTO `logistics_api_logs` (`id`, `provider_name`, `request_type`, `request_data`, `response_data`, `http_status_code`, `success`, `error_message`, `execution_time_ms`, `created_at`) VALUES
(1, 'SYSTEM', 'create_tracking', '{\"order_id\":96,\"tracking_id\":1}', NULL, NULL, 0, '', NULL, '2026-03-16 07:13:56'),
(2, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09917471283\",\"message\":\"A driver has been assigned to your order.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-16 07:13:56'),
(3, 'SYSTEM', 'create_tracking', '{\"order_id\":97,\"tracking_id\":2}', NULL, NULL, 0, '', NULL, '2026-03-16 07:33:10'),
(4, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09917471283\",\"message\":\"A driver has been assigned to your order.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-16 07:33:10'),
(5, 'SYSTEM', 'create_tracking', '{\"order_id\":98,\"tracking_id\":3}', NULL, NULL, 0, '', NULL, '2026-03-16 09:08:45'),
(6, 'SYSTEM', 'create_tracking', '{\"order_id\":99,\"tracking_id\":4}', NULL, NULL, 0, '', NULL, '2026-03-17 05:45:43'),
(7, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09171234567\",\"message\":\"A driver has been assigned to your order.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-17 05:45:43'),
(8, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09171234567\",\"message\":\"Your driver is on the way to your location.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-17 05:45:54'),
(9, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09171234567\",\"message\":\"Your driver is arriving soon. Please be ready.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-17 05:45:56'),
(10, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09917471283\",\"message\":\"Your order delivery has been cancelled.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-17 07:35:34'),
(11, 'SYSTEM', 'create_tracking', '{\"order_id\":100,\"tracking_id\":5}', NULL, NULL, 0, '', NULL, '2026-03-17 07:37:05'),
(12, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09171234567\",\"message\":\"A driver has been assigned to your order.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-17 07:37:05'),
(13, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09171234567\",\"message\":\"Your driver is on the way to your location.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-17 07:37:38'),
(14, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09171234567\",\"message\":\"Your driver is arriving soon. Please be ready.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-17 07:37:40'),
(15, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09917471283\",\"message\":\"Your order delivery has been cancelled.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-17 07:41:19'),
(16, 'SYSTEM', 'create_tracking', '{\"order_id\":101,\"tracking_id\":6}', NULL, NULL, 0, '', NULL, '2026-03-17 13:37:23'),
(17, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09917471283\",\"message\":\"A driver has been assigned to your order.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-17 13:37:24'),
(18, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09917471283\",\"message\":\"Your driver is on the way to your location.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-17 13:38:05'),
(19, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09917471283\",\"message\":\"Your driver is arriving soon. Please be ready.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-17 13:38:07'),
(20, 'SYSTEM', 'create_tracking', '{\"order_id\":102,\"tracking_id\":7}', NULL, NULL, 0, '', NULL, '2026-03-17 13:57:24'),
(21, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09917471283\",\"message\":\"A driver has been assigned to your order.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-17 13:57:24'),
(22, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09917471283\",\"message\":\"Your driver is on the way to your location.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-17 13:58:15'),
(23, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09917471283\",\"message\":\"Your driver is arriving soon. Please be ready.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-17 13:58:18'),
(24, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09917471283\",\"message\":\"A driver has been assigned to your order.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-18 14:49:42'),
(25, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09917471283\",\"message\":\"A driver has been assigned to your order.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-18 14:51:22'),
(26, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09917471283\",\"message\":\"A driver has been assigned to your order.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-18 14:51:39'),
(27, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09917471283\",\"message\":\"A driver has been assigned to your order.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-18 14:59:50'),
(28, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09917471283\",\"message\":\"A driver has been assigned to your order.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-18 15:00:01'),
(29, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09917471283\",\"message\":\"A driver has been assigned to your order.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-18 15:02:05'),
(30, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09917471283\",\"message\":\"A driver has been assigned to your order.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-18 15:02:11'),
(31, 'SYSTEM', 'create_tracking', '{\"order_id\":104,\"tracking_id\":8}', NULL, NULL, 0, '', NULL, '2026-03-23 17:04:16'),
(32, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09917471283\",\"message\":\"A driver has been assigned to your order.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-23 17:04:16'),
(33, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09917471283\",\"message\":\"Your driver is on the way to your location.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-23 17:05:12'),
(34, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09917471283\",\"message\":\"Your driver is arriving soon. Please be ready.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-23 17:05:23'),
(35, 'SYSTEM', 'create_tracking', '{\"order_id\":105,\"tracking_id\":9}', NULL, NULL, 0, '', NULL, '2026-03-23 17:43:35'),
(36, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09917471283\",\"message\":\"A driver has been assigned to your order.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-23 17:43:35'),
(37, 'SYSTEM', 'create_tracking', '{\"order_id\":106,\"tracking_id\":10}', NULL, NULL, 0, '', NULL, '2026-03-23 17:45:13'),
(38, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09917471283\",\"message\":\"A driver has been assigned to your order.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-23 17:45:13'),
(39, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09917471283\",\"message\":\"Your driver is on the way to your location.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-23 17:46:11'),
(40, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09917471283\",\"message\":\"Your driver is arriving soon. Please be ready.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-23 17:46:16'),
(41, 'SYSTEM', 'create_tracking', '{\"order_id\":107,\"tracking_id\":11}', NULL, NULL, 0, '', NULL, '2026-03-23 17:53:03'),
(42, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09917471283\",\"message\":\"A driver has been assigned to your order.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-23 17:53:03'),
(43, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09917471283\",\"message\":\"Your driver is on the way to your location.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-23 17:53:42'),
(44, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09917471283\",\"message\":\"Your driver is arriving soon. Please be ready.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-23 17:54:30'),
(45, 'SYSTEM', 'create_tracking', '{\"order_id\":108,\"tracking_id\":12}', NULL, NULL, 0, '', NULL, '2026-03-23 18:02:14'),
(46, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09917471283\",\"message\":\"A driver has been assigned to your order.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-23 18:02:14'),
(47, 'SYSTEM', 'create_tracking', '{\"order_id\":109,\"tracking_id\":13}', NULL, NULL, 0, '', NULL, '2026-03-23 18:07:14'),
(48, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09917471283\",\"message\":\"A driver has been assigned to your order.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-23 18:07:14'),
(49, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09917471283\",\"message\":\"Your driver is on the way to your location.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-23 18:17:19'),
(50, 'SYSTEM', 'send_sms_failed', '{\"phone\":\"09917471283\",\"message\":\"Your driver is on the way to your location.\"}', NULL, NULL, 0, 'Twilio client not initialized or configured.', NULL, '2026-03-23 18:17:19'),
(51, 'SYSTEM', 'create_tracking', '{\"order_id\":111,\"tracking_id\":14}', NULL, NULL, 0, '', NULL, '2026-03-25 17:36:39');

-- --------------------------------------------------------

--
-- Table structure for table `logistics_audit_log`
--

CREATE TABLE `logistics_audit_log` (
  `id` int(11) NOT NULL,
  `tracking_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `action` varchar(100) NOT NULL,
  `actor_type` varchar(50) DEFAULT NULL,
  `actor_id` varchar(100) DEFAULT NULL,
  `old_value` text DEFAULT NULL,
  `new_value` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `logistics_audit_log`
--

INSERT INTO `logistics_audit_log` (`id`, `tracking_id`, `order_id`, `action`, `actor_type`, `actor_id`, `old_value`, `new_value`, `created_at`) VALUES
(1, 4, 99, 'status_updated', 'system', '18', NULL, 'Status updated to: delivered', '2026-03-17 07:30:03'),
(2, 5, 100, 'status_updated', 'system', '18', NULL, 'Status updated to: delivered', '2026-03-17 13:23:10'),
(3, 5, 100, 'proof_delivered', 'employee', '18', NULL, 'POD submitted: good condition by asd', '2026-03-17 13:23:10'),
(4, 6, 101, 'status_updated', 'system', '18', NULL, 'Status updated to: delivered', '2026-03-17 13:38:24'),
(5, 6, 101, 'proof_delivered', 'employee', '18', NULL, 'POD submitted: good condition by asd', '2026-03-17 13:38:24'),
(6, 7, 102, 'status_updated', 'system', '19', NULL, 'Status updated to: delivered', '2026-03-17 13:58:33'),
(7, 7, 102, 'proof_delivered', 'employee', '19', NULL, 'POD submitted: good condition by asdasd', '2026-03-17 13:58:33'),
(8, 8, 104, 'status_updated', 'system', '19', NULL, 'Status updated to: delivered', '2026-03-23 17:05:37'),
(9, 8, 104, 'proof_delivered', 'employee', '19', NULL, 'POD submitted: good condition by asdsad', '2026-03-23 17:05:37'),
(10, 10, 106, 'status_updated', 'system', '19', NULL, 'Status updated to: delivered', '2026-03-23 17:46:54'),
(11, 10, 106, 'proof_delivered', 'employee', '19', NULL, 'POD submitted: good condition by asdasd', '2026-03-23 17:46:54'),
(12, 11, 107, 'status_updated', 'system', '19', NULL, 'Status updated to: delivered', '2026-03-23 17:54:35'),
(13, 11, 107, 'proof_delivered', 'employee', '19', NULL, 'POD submitted: good condition by adasd', '2026-03-23 17:54:35');

-- --------------------------------------------------------

--
-- Table structure for table `logistics_issues`
--

CREATE TABLE `logistics_issues` (
  `id` int(11) NOT NULL,
  `tracking_id` int(11) NOT NULL,
  `issue_type` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `resolved` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `logistics_providers`
--

CREATE TABLE `logistics_providers` (
  `id` int(11) NOT NULL,
  `provider_name` varchar(100) NOT NULL,
  `api_key` varchar(255) DEFAULT NULL,
  `api_secret` varchar(255) DEFAULT NULL,
  `sandbox_mode` tinyint(1) DEFAULT 1,
  `is_active` tinyint(1) DEFAULT 1,
  `base_url` varchar(255) DEFAULT NULL,
  `webhook_url` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `logistics_providers`
--

INSERT INTO `logistics_providers` (`id`, `provider_name`, `api_key`, `api_secret`, `sandbox_mode`, `is_active`, `base_url`, `webhook_url`, `created_at`, `updated_at`) VALUES
(1, 'In-House Delivery', NULL, NULL, 1, 1, NULL, NULL, '2026-01-22 16:01:26', '2026-01-22 16:01:26'),
(2, 'FoodPanda', NULL, NULL, 1, 0, NULL, NULL, '2026-01-22 16:01:26', '2026-01-22 16:01:26'),
(3, 'GrabFood', NULL, NULL, 1, 0, NULL, NULL, '2026-01-22 16:01:26', '2026-01-22 16:01:26');

-- --------------------------------------------------------

--
-- Table structure for table `logistics_tracking`
--

CREATE TABLE `logistics_tracking` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `tracking_number` varchar(100) DEFAULT NULL,
  `logistics_provider_id` int(11) DEFAULT NULL,
  `delivery_method_id` int(11) DEFAULT NULL,
  `driver_id` int(11) DEFAULT NULL,
  `driver_name` varchar(100) DEFAULT NULL,
  `driver_phone` varchar(20) DEFAULT NULL,
  `driver_vehicle` varchar(100) DEFAULT NULL,
  `current_status` enum('pending','assigned','picked_up','on_the_way','arriving','delivered','failed','cancelled') DEFAULT 'pending',
  `status_timestamp` timestamp NOT NULL DEFAULT current_timestamp(),
  `pickup_time` datetime DEFAULT NULL,
  `delivery_time` datetime DEFAULT NULL,
  `estimated_delivery` datetime DEFAULT NULL,
  `current_latitude` decimal(10,8) DEFAULT NULL,
  `current_longitude` decimal(11,8) DEFAULT NULL,
  `last_location_update` timestamp NULL DEFAULT NULL,
  `special_instructions` text DEFAULT NULL,
  `external_tracking_id` varchar(100) DEFAULT NULL,
  `external_tracking_url` varchar(255) DEFAULT NULL,
  `total_distance_km` decimal(8,2) DEFAULT NULL,
  `cost` decimal(10,2) DEFAULT NULL,
  `proof_of_delivery_path` varchar(255) DEFAULT NULL,
  `proof_of_delivery_timestamp` timestamp NULL DEFAULT NULL,
  `customer_signature_path` varchar(255) DEFAULT NULL,
  `customer_name_confirmed` varchar(100) DEFAULT NULL,
  `delivery_notes` text DEFAULT NULL,
  `failed_reason` varchar(255) DEFAULT NULL,
  `failed_timestamp` timestamp NULL DEFAULT NULL,
  `attempts` int(11) NOT NULL DEFAULT 0,
  `last_attempt_timestamp` datetime DEFAULT NULL,
  `automatic_assignment` tinyint(1) DEFAULT 0,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `logistics_tracking`
--

INSERT INTO `logistics_tracking` (`id`, `order_id`, `tracking_number`, `logistics_provider_id`, `delivery_method_id`, `driver_id`, `driver_name`, `driver_phone`, `driver_vehicle`, `current_status`, `status_timestamp`, `pickup_time`, `delivery_time`, `estimated_delivery`, `current_latitude`, `current_longitude`, `last_location_update`, `special_instructions`, `external_tracking_id`, `external_tracking_url`, `total_distance_km`, `cost`, `proof_of_delivery_path`, `proof_of_delivery_timestamp`, `customer_signature_path`, `customer_name_confirmed`, `delivery_notes`, `failed_reason`, `failed_timestamp`, `attempts`, `last_attempt_timestamp`, `automatic_assignment`, `notes`, `created_at`, `updated_at`) VALUES
(1, 96, NULL, 1, 1, 7, 'asd asd', '123123123', '', 'assigned', '2026-03-16 07:13:56', NULL, NULL, NULL, NULL, NULL, '2026-03-18 15:02:11', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, 0, NULL, '2026-03-16 07:13:56', '2026-03-18 15:02:11'),
(2, 97, NULL, 1, 1, 11, 'justine santos', '12345678901', '', 'cancelled', '2026-03-16 07:33:10', NULL, NULL, NULL, NULL, NULL, '2026-03-17 07:41:19', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, 0, NULL, '2026-03-16 07:33:10', '2026-03-17 07:41:19'),
(3, 98, NULL, 1, 1, NULL, NULL, NULL, NULL, 'cancelled', '2026-03-16 09:08:45', NULL, NULL, NULL, NULL, NULL, '2026-03-17 07:35:34', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, 0, NULL, '2026-03-16 09:08:45', '2026-03-17 07:35:34'),
(4, 99, NULL, 1, 1, 18, 'justine budoy', '09917471283', '', 'delivered', '2026-03-17 05:45:43', NULL, '2026-03-17 15:30:03', NULL, 14.32470875, 120.98059100, '2026-03-17 05:45:56', '', NULL, NULL, NULL, NULL, 'proof_of_delivery/POD_ORD-20260317-69B8EA7_eed154542951afbd8eab27b3d9628b5f.jpg', '2026-03-17 07:30:03', 'proof_of_delivery/SIG_99_326ebd5da48a4166c162d1de20525c8a.png', NULL, NULL, NULL, NULL, 0, NULL, 0, 'Condition: Good\nDriver Notes: asd', '2026-03-17 05:45:43', '2026-03-17 07:30:03'),
(5, 100, NULL, 1, 1, 18, 'justine budoy', '09917471283', '', 'delivered', '2026-03-17 07:37:05', NULL, '2026-03-17 21:23:10', NULL, 14.32470875, 120.98059100, '2026-03-17 07:37:40', 'asd', NULL, NULL, NULL, NULL, 'proof_of_delivery/POD_ORD-20260317-69B9049_5a87fa2fdc8ba8c05fc1702160473ca8.jpg', '2026-03-17 13:23:10', 'proof_of_delivery/SIG_100_bc6c331d45ad1135059bab9dccbeaa8b.png', NULL, NULL, NULL, NULL, 0, NULL, 0, 'Condition: Good\nDriver Notes: asd', '2026-03-17 07:37:05', '2026-03-17 13:23:10'),
(6, 101, NULL, 1, 1, 18, 'justine budoy', '09917471283', '', 'delivered', '2026-03-17 13:37:23', NULL, '2026-03-17 21:38:24', NULL, 14.32477650, 120.98059100, '2026-03-17 13:38:07', '', NULL, NULL, NULL, NULL, 'proof_of_delivery/POD_ORD-20260317-69B958F_fc0ea574e74fb98dde2b4142489da3a2.jpg', '2026-03-17 13:38:24', 'proof_of_delivery/SIG_101_d0d4ab947959f53a061c47aff0848c35.png', NULL, NULL, NULL, NULL, 0, NULL, 0, 'Condition: Good\nDriver Notes: asd', '2026-03-17 13:37:23', '2026-03-17 13:38:24'),
(7, 102, NULL, 1, 1, 19, 'justine asdasd', '09917471283', '', 'delivered', '2026-03-17 13:57:24', NULL, '2026-03-17 21:58:33', NULL, 14.32478267, 120.98060014, '2026-03-17 13:58:18', 'asd', NULL, NULL, NULL, NULL, 'proof_of_delivery/POD_ORD-20260317-69B95DB_2dee74a68b354746aeb9bf27086c9d15.jpg', '2026-03-17 13:58:33', 'proof_of_delivery/SIG_102_be808fc56da1f7584b62ae794c579e36.png', NULL, NULL, NULL, NULL, 0, NULL, 0, 'Condition: Good\nDriver Notes: asdads', '2026-03-17 13:57:24', '2026-03-17 13:58:33'),
(8, 104, NULL, 1, 1, 19, 'justine asdasd', '09917471283', '', 'delivered', '2026-03-23 17:04:16', NULL, '2026-03-24 01:05:37', NULL, 14.32477625, 120.98059450, '2026-03-23 17:05:23', '', NULL, NULL, NULL, NULL, 'proof_of_delivery/POD_ORD-20260324-69C1728_df42289d9a98a2b5c7b06d920ed63c0b.jpg', '2026-03-23 17:05:37', 'proof_of_delivery/SIG_104_7bbfbf9e9feca90f1daf765dc8487381.png', NULL, NULL, NULL, NULL, 0, NULL, 0, 'Condition: Good\nDriver Notes: asdasd', '2026-03-23 17:04:16', '2026-03-23 17:05:37'),
(9, 105, NULL, 1, 1, 11, 'justine santos', '12345678901', '', 'assigned', '2026-03-23 17:43:35', NULL, NULL, NULL, NULL, NULL, '2026-03-23 17:43:35', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, 0, NULL, '2026-03-23 17:43:35', '2026-03-23 17:43:35'),
(10, 106, NULL, 1, 1, 19, 'justine asdasd', '09917471283', '', 'delivered', '2026-03-23 17:45:13', NULL, '2026-03-24 01:46:54', NULL, 14.32477600, 120.98059800, '2026-03-23 17:46:45', '', NULL, NULL, NULL, NULL, 'proof_of_delivery/POD_ORD-20260324-69C17C1_42c18f08828197dcf44819f98eb2f523.jpg', '2026-03-23 17:46:54', 'proof_of_delivery/SIG_106_19d7ff1306c545505fff5d6c5ec1dc2b.png', NULL, NULL, NULL, NULL, 0, NULL, 0, 'Condition: Good\nDriver Notes: asdasd', '2026-03-23 17:45:13', '2026-03-23 17:50:00'),
(11, 107, NULL, 1, 1, 19, 'justine asdasd', '09917471283', '', 'delivered', '2026-03-23 17:53:03', NULL, '2026-03-24 01:54:35', NULL, 14.32477600, 120.98059800, '2026-03-23 17:54:30', '', NULL, NULL, NULL, NULL, 'proof_of_delivery/POD_ORD-20260324-69C17DF_37b38310fce4eab558d41c04847e8799.jpg', '2026-03-23 17:54:35', 'proof_of_delivery/SIG_107_5d3556f8874d445d0e066613be4ac4f2.png', NULL, NULL, NULL, NULL, 0, NULL, 0, 'Condition: Good\nDriver Notes: ads', '2026-03-23 17:53:03', '2026-03-23 17:54:35'),
(12, 108, NULL, 1, 1, 19, 'justine asdasd', '09917471283', '', 'on_the_way', '2026-03-23 18:02:14', NULL, NULL, NULL, 14.32473751, 120.98059722, '2026-03-23 18:24:59', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, 0, NULL, '2026-03-23 18:02:14', '2026-03-23 18:24:59'),
(13, 109, NULL, 1, 1, 18, 'justine budoy', '09917471283', '', 'assigned', '2026-03-23 18:07:14', NULL, NULL, NULL, NULL, NULL, '2026-03-23 18:07:14', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, 0, NULL, '2026-03-23 18:07:14', '2026-03-23 18:07:14'),
(14, 111, NULL, 1, 1, NULL, NULL, NULL, NULL, 'pending', '2026-03-25 17:36:39', NULL, NULL, NULL, NULL, NULL, NULL, 'asd\nDelivery Distance: 12.89 km', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, 0, NULL, '2026-03-25 17:36:39', '2026-03-25 17:36:39');

-- --------------------------------------------------------

--
-- Table structure for table `logistics_tracking_history`
--

CREATE TABLE `logistics_tracking_history` (
  `id` int(11) NOT NULL,
  `tracking_id` int(11) NOT NULL,
  `status` enum('pending','assigned','picked_up','on_the_way','arriving','delivered','failed','cancelled') NOT NULL,
  `status_description` text DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `proof_path` varchar(255) DEFAULT NULL COMMENT 'File path for proof associated with this history entry',
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp(),
  `external_event_id` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `logistics_tracking_history`
--

INSERT INTO `logistics_tracking_history` (`id`, `tracking_id`, `status`, `status_description`, `latitude`, `longitude`, `proof_path`, `timestamp`, `external_event_id`, `created_at`) VALUES
(1, 1, 'assigned', 'Driver asd asd assigned', NULL, NULL, NULL, '2026-03-16 07:13:56', NULL, '2026-03-16 07:13:56'),
(2, 2, 'assigned', 'Driver justine santos assigned', NULL, NULL, NULL, '2026-03-16 07:33:10', NULL, '2026-03-16 07:33:10'),
(3, 4, 'assigned', 'Driver justine budoy assigned', NULL, NULL, NULL, '2026-03-17 05:45:43', NULL, '2026-03-17 05:45:43'),
(4, 4, 'on_the_way', '', NULL, NULL, NULL, '2026-03-17 05:45:54', NULL, '2026-03-17 05:45:54'),
(5, 4, 'arriving', '', NULL, NULL, NULL, '2026-03-17 05:45:56', NULL, '2026-03-17 05:45:56'),
(6, 4, 'delivered', '', NULL, NULL, NULL, '2026-03-17 07:30:03', NULL, '2026-03-17 07:30:03'),
(7, 3, 'cancelled', 'Cancellation Reason: Admin cancelled', NULL, NULL, NULL, '2026-03-17 07:35:34', NULL, '2026-03-17 07:35:34'),
(8, 5, 'assigned', 'Driver justine budoy assigned', NULL, NULL, NULL, '2026-03-17 07:37:05', NULL, '2026-03-17 07:37:05'),
(9, 5, 'on_the_way', '', NULL, NULL, NULL, '2026-03-17 07:37:38', NULL, '2026-03-17 07:37:38'),
(10, 5, 'arriving', '', NULL, NULL, NULL, '2026-03-17 07:37:40', NULL, '2026-03-17 07:37:40'),
(11, 2, 'cancelled', 'Cancellation Reason: Admin cancelled', NULL, NULL, NULL, '2026-03-17 07:41:19', NULL, '2026-03-17 07:41:19'),
(12, 5, 'delivered', '', NULL, NULL, NULL, '2026-03-17 13:23:10', NULL, '2026-03-17 13:23:10'),
(13, 6, 'assigned', 'Driver justine budoy assigned', NULL, NULL, NULL, '2026-03-17 13:37:24', NULL, '2026-03-17 13:37:24'),
(14, 6, 'on_the_way', '', NULL, NULL, NULL, '2026-03-17 13:38:05', NULL, '2026-03-17 13:38:05'),
(15, 6, 'arriving', '', NULL, NULL, NULL, '2026-03-17 13:38:07', NULL, '2026-03-17 13:38:07'),
(16, 6, 'delivered', '', NULL, NULL, NULL, '2026-03-17 13:38:24', NULL, '2026-03-17 13:38:24'),
(17, 7, 'assigned', 'Driver justine asdasd assigned', NULL, NULL, NULL, '2026-03-17 13:57:24', NULL, '2026-03-17 13:57:24'),
(18, 7, 'on_the_way', '', NULL, NULL, NULL, '2026-03-17 13:58:15', NULL, '2026-03-17 13:58:15'),
(19, 7, 'arriving', '', NULL, NULL, NULL, '2026-03-17 13:58:18', NULL, '2026-03-17 13:58:18'),
(20, 7, 'delivered', '', NULL, NULL, NULL, '2026-03-17 13:58:33', NULL, '2026-03-17 13:58:33'),
(21, 1, 'assigned', 'Driver justine budoy assigned', NULL, NULL, NULL, '2026-03-18 14:49:42', NULL, '2026-03-18 14:49:42'),
(22, 1, 'assigned', 'Driver justine budoy assigned', NULL, NULL, NULL, '2026-03-18 14:51:22', NULL, '2026-03-18 14:51:22'),
(23, 1, 'assigned', 'Driver justine asdasd assigned', NULL, NULL, NULL, '2026-03-18 14:51:39', NULL, '2026-03-18 14:51:39'),
(24, 1, 'assigned', 'Driver justine budoy assigned', NULL, NULL, NULL, '2026-03-18 14:59:50', NULL, '2026-03-18 14:59:50'),
(25, 1, 'assigned', 'Driver justine asdasd assigned', NULL, NULL, NULL, '2026-03-18 15:00:01', NULL, '2026-03-18 15:00:01'),
(26, 1, 'assigned', 'Driver justine asdasd assigned', NULL, NULL, NULL, '2026-03-18 15:02:05', NULL, '2026-03-18 15:02:05'),
(27, 1, 'assigned', 'Driver asd asd assigned', NULL, NULL, NULL, '2026-03-18 15:02:11', NULL, '2026-03-18 15:02:11'),
(28, 8, 'assigned', 'Driver justine asdasd assigned', NULL, NULL, NULL, '2026-03-23 17:04:16', NULL, '2026-03-23 17:04:16'),
(29, 8, 'on_the_way', '', NULL, NULL, NULL, '2026-03-23 17:05:12', NULL, '2026-03-23 17:05:12'),
(30, 8, 'arriving', '', NULL, NULL, NULL, '2026-03-23 17:05:23', NULL, '2026-03-23 17:05:23'),
(31, 8, 'delivered', '', NULL, NULL, NULL, '2026-03-23 17:05:37', NULL, '2026-03-23 17:05:37'),
(32, 9, 'assigned', 'Driver justine santos assigned', NULL, NULL, NULL, '2026-03-23 17:43:35', NULL, '2026-03-23 17:43:35'),
(33, 10, 'assigned', 'Driver justine asdasd assigned', NULL, NULL, NULL, '2026-03-23 17:45:13', NULL, '2026-03-23 17:45:13'),
(34, 10, 'on_the_way', '', NULL, NULL, NULL, '2026-03-23 17:46:11', NULL, '2026-03-23 17:46:11'),
(35, 10, 'arriving', '', 14.32473751, 120.98059722, NULL, '2026-03-23 17:46:16', NULL, '2026-03-23 17:46:16'),
(36, 10, 'delivered', '', NULL, NULL, NULL, '2026-03-23 17:46:54', NULL, '2026-03-23 17:46:54'),
(37, 11, 'assigned', 'Driver justine asdasd assigned', NULL, NULL, NULL, '2026-03-23 17:53:03', NULL, '2026-03-23 17:53:03'),
(38, 11, 'on_the_way', '', 14.32473751, 120.98059722, NULL, '2026-03-23 17:53:42', NULL, '2026-03-23 17:53:42'),
(39, 11, 'arriving', '', NULL, NULL, NULL, '2026-03-23 17:54:30', NULL, '2026-03-23 17:54:30'),
(40, 11, 'delivered', '', NULL, NULL, NULL, '2026-03-23 17:54:35', NULL, '2026-03-23 17:54:35'),
(41, 12, 'assigned', 'Driver justine asdasd assigned', NULL, NULL, NULL, '2026-03-23 18:02:14', NULL, '2026-03-23 18:02:14'),
(42, 13, 'assigned', 'Driver justine budoy assigned', NULL, NULL, NULL, '2026-03-23 18:07:14', NULL, '2026-03-23 18:07:14'),
(43, 12, 'on_the_way', '', 14.32473117, 120.98059333, NULL, '2026-03-23 18:17:19', NULL, '2026-03-23 18:17:19'),
(44, 12, 'on_the_way', '', 14.32473117, 120.98059333, NULL, '2026-03-23 18:17:19', NULL, '2026-03-23 18:17:19');

-- --------------------------------------------------------

--
-- Table structure for table `materials`
--

CREATE TABLE `materials` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `unit` varchar(20) NOT NULL,
  `current_stock` decimal(10,2) NOT NULL DEFAULT 0.00,
  `min_level` decimal(10,2) NOT NULL DEFAULT 10.00,
  `cost_per_unit` decimal(10,2) NOT NULL DEFAULT 0.00,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `materials`
--

INSERT INTO `materials` (`id`, `name`, `unit`, `current_stock`, `min_level`, `cost_per_unit`, `last_updated`) VALUES
(3, 'asd', '100', 9.00, 10.00, 10.00, '2026-02-26 14:42:16');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` varchar(50) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `related_id` int(11) DEFAULT NULL,
  `related_type` varchar(50) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `type`, `title`, `message`, `related_id`, `related_type`, `is_read`, `created_at`, `updated_at`) VALUES
(5, 8, 'franchise_rejected', 'Franchise Application Update', 'Your franchise application has been reviewed. Feedback: bad...', 5, 'franchise_application', 1, '2026-01-20 14:00:24', '2026-01-20 14:03:38'),
(6, 8, 'franchise_rejected', 'Franchise Application Update', 'Your franchise application has been reviewed. Feedback: bad...', 5, 'franchise_application', 1, '2026-01-20 14:00:26', '2026-01-20 14:00:52'),
(7, 8, 'franchise_approved', 'Franchise Application Approved!', 'Congratulations! Your franchise application for Linda2 has been approved. Our team will contact you shortly.', 6, 'franchise_application', 1, '2026-01-20 14:03:11', '2026-01-20 14:03:38'),
(8, 8, 'franchise_approved', 'Franchise Application Approved!', 'Congratulations! Your franchise application for Linda2 has been approved. Our team will contact you shortly.', 6, 'franchise_application', 1, '2026-01-20 14:03:13', '2026-01-20 14:03:38'),
(13, 1, 'order', 'Order Status Update', 'Your order #001 has been confirmed and is being prepared!', NULL, 'order', 0, '2026-01-22 17:12:34', '2026-01-22 17:12:34'),
(14, 9, 'order_preparing', 'Order Being Prepared', 'Your order #ORD-20260122-6971CE3 is now being prepared.', 26, 'order', 1, '2026-01-22 17:19:42', '2026-01-22 17:21:57'),
(15, 9, 'preorder_confirmed', 'Pre-Order Confirmed', 'Your pre-order for Dinuguan (1 kg) has been confirmed!', 6, 'pre_order', 1, '2026-01-22 17:20:45', '2026-01-22 17:21:57'),
(16, 9, 'preorder_confirmed', 'Pre-Order Confirmed', 'Your pre-order for Dinuguan (1 kg) has been confirmed!', 6, 'pre_order', 1, '2026-01-22 17:20:49', '2026-01-22 17:21:57'),
(17, 9, 'preorder_confirmed', 'Pre-Order Confirmed', 'Your pre-order for Whole Lechon (10-12 kg) has been confirmed!', 3, 'pre_order', 1, '2026-01-22 17:20:53', '2026-01-22 17:21:57'),
(18, 9, 'preorder_confirmed', 'Pre-Order Confirmed', 'Your pre-order for Whole Lechon (10-12 kg) has been confirmed!', 3, 'pre_order', 1, '2026-01-22 17:20:54', '2026-01-22 17:21:57'),
(19, 9, 'preorder_in_preparation', 'Pre-Order Being Prepared', 'Your pre-order for Whole Lechon (10-12 kg) is now being prepared.', 2, 'pre_order', 1, '2026-01-22 19:08:36', '2026-01-27 16:23:14'),
(20, 6, 'franchise_rejected', 'Franchise Application Update', 'Your franchise application has been reviewed. Feedback: bad...', 12, 'franchise_application', 1, '2026-01-23 06:58:25', '2026-01-23 06:58:54'),
(24, 10, 'franchise_approved', 'Franchise Application Approved!', 'Congratulations! Your franchise application for Lydias has been approved. Our team will contact you shortly.', 16, 'franchise_application', 1, '2026-01-26 07:04:47', '2026-01-26 07:55:15'),
(25, 11, 'franchise_rejected', 'Franchise Application Update', 'Your franchise application has been reviewed. Feedback: bad...', 17, 'franchise_application', 1, '2026-01-27 11:59:37', '2026-01-27 12:00:04'),
(26, 11, 'franchise_approved', 'Franchise Application Approved!', 'Congratulations! Your franchise application for Linda has been approved. Our team will contact you shortly.', 18, 'franchise_application', 1, '2026-01-27 12:00:52', '2026-01-27 12:01:27'),
(27, 9, 'preorder_in_preparation', 'Pre-Order Being Prepared', 'Your pre-order for Whole Lechon (10-12 kg) is now being prepared.', 1, 'pre_order', 1, '2026-01-27 13:11:42', '2026-01-27 16:23:14'),
(28, 9, 'preorder_confirmed', 'Pre-Order Confirmed', 'Your pre-order for Linda Lechon tie has been confirmed!', 16, 'pre_order', 1, '2026-01-27 14:57:52', '2026-01-27 16:23:14'),
(29, 9, 'preorder_completed', 'Pre-Order Completed', 'Your pre-order for Dinuguan (1 kg) has been completed. Thank you!', 25, 'pre_order', 1, '2026-01-28 07:07:19', '2026-02-16 18:11:36'),
(30, 9, 'preorder_completed', 'Pre-Order Completed', 'Your pre-order for Dinuguan (1 kg) has been completed. Thank you!', 25, 'pre_order', 1, '2026-01-28 07:07:25', '2026-02-16 18:11:36'),
(31, 9, 'preorder_completed', 'Pre-Order Completed', 'Your pre-order for Dinuguan (1 kg) has been completed. Thank you!', 25, 'pre_order', 1, '2026-01-28 07:07:27', '2026-02-16 18:11:36'),
(32, 9, 'preorder_completed', 'Pre-Order Completed', 'Your pre-order for Dinuguan (1 kg) has been completed. Thank you!', 24, 'pre_order', 1, '2026-01-28 07:07:30', '2026-02-16 18:11:36'),
(33, 9, 'order_preparing', 'Order Being Prepared', 'Your order #ORD-20260129-697B17D is now being prepared.', 33, 'order', 1, '2026-01-30 07:18:46', '2026-02-16 18:11:36'),
(34, 9, 'order_preparing', 'Order Being Prepared', 'Your order #ORD-20260128-6979B65 is now being prepared.', 32, 'order', 1, '2026-01-30 07:18:49', '2026-02-16 18:11:36'),
(35, 9, 'order_confirmed', 'Order Confirmed', 'Your order #ORD-20260128-6978E69 has been confirmed and will be prepared soon!', 31, 'order', 1, '2026-01-30 07:18:50', '2026-02-16 18:11:36'),
(36, 9, 'order_cancelled', 'Order Cancelled', 'Your order #ORD-20260122-6972493 has been cancelled.', 28, 'order', 1, '2026-01-30 07:18:55', '2026-02-16 18:11:36'),
(37, 9, 'order_confirmed', 'Order Confirmed', 'Your order #ORD-20260129-697B17D has been confirmed and will be prepared soon!', 33, 'order', 1, '2026-01-30 07:54:22', '2026-02-16 18:11:36'),
(38, 9, 'order_cancelled', 'Order Cancelled', 'Your order #ORD-20260129-697B17D has been cancelled.', 33, 'order', 1, '2026-01-30 07:54:29', '2026-02-16 18:11:36'),
(39, 9, 'order_confirmed', 'Order Confirmed', 'Your order #ORD-20260129-697B17D has been confirmed and will be prepared soon!', 33, 'order', 1, '2026-01-30 07:54:34', '2026-02-16 18:11:36'),
(40, 9, 'preorder_confirmed', 'Pre-Order Confirmed', 'Your pre-order for Dinuguan (1 kg) has been confirmed!', 23, 'pre_order', 1, '2026-01-30 08:56:20', '2026-02-16 18:11:36'),
(41, 9, 'preorder_ready_for_pickup', 'Pre-Order Ready for Pickup', 'Your pre-order for Dinuguan (1 kg) is ready for pickup!', 22, 'pre_order', 1, '2026-02-01 11:11:22', '2026-02-16 18:11:36'),
(42, 9, 'preorder_in_preparation', 'Pre-Order Being Prepared', 'Your pre-order for Whole Lechon (10-12 kg) is now being prepared.', 28, 'pre_order', 1, '2026-02-01 11:12:09', '2026-02-16 18:11:36'),
(43, 9, 'preorder_ready_for_pickup', 'Pre-Order Ready for Pickup', 'Your pre-order for Whole Lechon (10-12 kg) is ready for pickup!', 28, 'pre_order', 1, '2026-02-01 11:28:57', '2026-02-16 18:11:36'),
(44, 9, 'preorder_completed', 'Pre-Order Completed', 'Your pre-order for Whole Lechon (10-12 kg) has been completed. Thank you!', 28, 'pre_order', 1, '2026-02-01 11:29:15', '2026-02-16 18:11:36'),
(45, 9, 'preorder_completed', 'Pre-Order Completed', 'Your pre-order for Whole Lechon (10-12 kg) has been completed. Thank you!', 28, 'pre_order', 1, '2026-02-01 11:29:19', '2026-02-16 18:11:36'),
(46, 9, 'preorder_in_preparation', 'Pre-Order Being Prepared', 'Your pre-order for Whole Lechon (10-12 kg) is now being prepared.', 28, 'pre_order', 1, '2026-02-01 11:30:34', '2026-02-16 18:11:36'),
(47, 9, 'preorder_cancelled', 'Pre-Order Cancelled', 'Your pre-order for Whole Lechon (10-12 kg) has been cancelled.', 28, 'pre_order', 1, '2026-02-01 11:32:14', '2026-02-16 18:11:36'),
(48, 9, 'preorder_cancelled', 'Pre-Order Cancelled', 'Your pre-order for Whole Lechon (10-12 kg) has been cancelled.', 28, 'pre_order', 1, '2026-02-01 11:32:18', '2026-02-16 18:11:36'),
(49, 9, 'order_preparing', 'Order Being Prepared', 'Your order #ORD-20260129-697B17D is now being prepared.', 33, 'order', 1, '2026-02-01 13:38:10', '2026-02-16 18:11:36'),
(50, 9, 'order_delivered', 'Order Delivered', 'Your order #ORD-20260129-697B17D has been delivered. Thank you for your purchase!', 33, 'order', 1, '2026-02-01 13:38:20', '2026-02-16 18:11:36'),
(51, 9, 'order_confirmed', 'Order Confirmed', 'Your order #ORD-20260128-6979B65 has been confirmed and will be prepared soon!', 32, 'order', 1, '2026-02-16 15:07:12', '2026-02-16 18:11:36'),
(52, 9, 'order_preparing', 'Order Being Prepared', 'Your order #ORD-20260217-6994466 is now being prepared.', 46, 'order', 1, '2026-02-17 10:47:31', '2026-02-17 12:24:07'),
(53, 9, 'order_confirmed', 'Order Confirmed', 'Your order #ORD-20260217-6994466 has been confirmed and will be prepared soon!', 46, 'order', 1, '2026-02-17 10:47:43', '2026-02-17 12:24:07'),
(54, 9, 'order_confirmed', 'Order Confirmed', 'Your order #ORD-20260217-6994466 has been confirmed and will be prepared soon!', 46, 'order', 1, '2026-02-17 10:48:49', '2026-02-17 12:24:07'),
(55, 9, 'preorder_confirmed', 'Pre-Order Confirmed', 'Your pre-order for Whole Lechon (10-12 kg) has been confirmed!', 33, 'pre_order', 1, '2026-02-17 11:29:20', '2026-02-17 12:24:07'),
(56, 15, 'attendance_approved', 'Attendance Request Update', 'Your manual attendance request for Feb 17, 2026 has been Approved.', 23, 'attendance', 0, '2026-02-17 11:52:21', '2026-02-17 11:52:21'),
(57, 15, 'leave_rejected', 'Leave Request Rejected', 'Your leave request starting Feb 17, 2026 has been rejected. Reason: ', 3, 'leave', 1, '2026-02-17 12:13:07', '2026-02-17 12:14:13'),
(58, 15, 'payslip_generated', 'Payslip Available', 'Your payslip for the period Feb 17 - Feb 17, 2026 has been generated.', 7, 'payslip', 0, '2026-02-17 12:13:14', '2026-02-17 12:13:14'),
(59, 15, 'payslip_generated', 'Payslip Available', 'Your payslip for the period Feb 01 - Feb 28, 2026 has been generated.', 8, 'payslip', 1, '2026-02-17 12:13:55', '2026-02-17 12:14:10'),
(60, 9, 'preorder_completed', 'Pre-Order Completed', 'Your pre-order for Dinuguan (1 kg) has been completed. Thank you!', 40, 'pre_order', 1, '2026-02-17 15:01:52', '2026-02-24 13:56:07'),
(61, 9, 'order_delivered', 'Order Delivered', 'Your order #ORD-20260224-699D971 has been delivered. Thank you for your purchase!', 79, 'order', 1, '2026-02-24 12:19:36', '2026-02-24 13:56:07'),
(62, 9, 'order_delivered', 'Order Delivered', 'Your order #ORD-20260224-699D971 has been delivered. Thank you for your purchase!', 79, 'order', 1, '2026-02-24 12:26:29', '2026-02-24 13:56:07'),
(63, 9, 'order_confirmed', 'Order Confirmed', 'Your order #ORD-20260224-699D9A0 has been confirmed and will be prepared soon!', 81, 'order', 1, '2026-02-24 12:34:18', '2026-02-24 13:56:07'),
(64, 9, 'order_confirmed', 'Order Confirmed', 'Your order #ORD-20260224-699D9A0 has been confirmed and will be prepared soon!', 81, 'order', 1, '2026-02-24 12:36:08', '2026-02-24 13:56:07'),
(65, 9, 'order_delivered', 'Order Delivered', 'Your order #ORD-20260224-699D9A0 has been delivered. Thank you for your purchase!', 81, 'order', 1, '2026-02-24 12:36:12', '2026-02-24 13:55:58'),
(66, 1, 'order_cancelled', 'Order Cancelled by User', 'User #9 cancelled Order #76. A refund may be required.', 76, 'order', 0, '2026-02-24 13:45:44', '2026-02-24 13:45:44'),
(67, 6, 'order_cancelled', 'Order Cancelled by User', 'User #9 cancelled Order #76. A refund may be required.', 76, 'order', 0, '2026-02-24 13:45:44', '2026-02-24 13:45:44'),
(68, 9, 'order_cancelled', 'Order Cancelled by User', 'User #9 cancelled Order #76. A refund may be required.', 76, 'order', 1, '2026-02-24 13:45:44', '2026-02-24 13:56:03'),
(69, 1, 'order_cancelled', 'Order Cancelled by User', 'User #9 cancelled Order #83. A refund may be required.', 83, 'order', 0, '2026-02-24 13:48:25', '2026-02-24 13:48:25'),
(70, 6, 'order_cancelled', 'Order Cancelled by User', 'User #9 cancelled Order #83. A refund may be required.', 83, 'order', 0, '2026-02-24 13:48:25', '2026-02-24 13:48:25'),
(71, 9, 'order_cancelled', 'Order Cancelled by User', 'User #9 cancelled Order #83. A refund may be required.', 83, 'order', 1, '2026-02-24 13:48:25', '2026-02-24 13:55:50'),
(72, 1, 'order_cancelled', 'Order Cancelled by User', 'User #9 cancelled Order #84. A refund may be required.', 84, 'order', 0, '2026-02-24 14:08:27', '2026-02-24 14:08:27'),
(73, 6, 'order_cancelled', 'Order Cancelled by User', 'User #9 cancelled Order #84. A refund may be required.', 84, 'order', 0, '2026-02-24 14:08:27', '2026-02-24 14:08:27'),
(74, 9, 'order_cancelled', 'Order Cancelled by User', 'User #9 cancelled Order #84. A refund may be required.', 84, 'order', 1, '2026-02-24 14:08:27', '2026-02-24 14:08:42'),
(75, 9, 'order_cancelled', 'Order Cancelled', 'Your order #ORD-20260217-6994484 has been cancelled.', 47, 'order', 1, '2026-02-24 14:08:50', '2026-02-24 14:08:56'),
(76, 9, 'order_confirmed', 'Order Confirmed', 'Your order #ORD-20260224-699DB0B has been confirmed and will be prepared soon!', 84, 'order', 1, '2026-02-24 14:21:39', '2026-02-24 14:38:55'),
(77, 9, 'order_cancelled', 'Order Cancelled', 'Your order #ORD-20260224-699DB0B has been cancelled.', 84, 'order', 1, '2026-02-24 14:21:58', '2026-02-24 14:38:55'),
(78, 9, 'order_cancelled', 'Order Cancelled', 'Your order #ORD-20260224-699DB0B has been cancelled.', 84, 'order', 1, '2026-02-24 14:22:01', '2026-02-24 14:38:15'),
(79, 1, 'refund_request', 'Refund Request', 'User #9 requested a refund for Order #81. Reason: asd', 81, 'order', 0, '2026-02-24 14:36:40', '2026-02-24 14:36:40'),
(80, 6, 'refund_request', 'Refund Request', 'User #9 requested a refund for Order #81. Reason: asd', 81, 'order', 0, '2026-02-24 14:36:40', '2026-02-24 14:36:40'),
(81, 9, 'refund_request', 'Refund Request', 'User #9 requested a refund for Order #81. Reason: asd', 81, 'order', 1, '2026-02-24 14:36:40', '2026-02-24 14:38:13'),
(82, 1, 'refund_request', 'Refund Request', 'User #9 requested a refund for Order #81. Reason: asd', 81, 'order', 0, '2026-02-24 14:36:44', '2026-02-24 14:36:44'),
(83, 6, 'refund_request', 'Refund Request', 'User #9 requested a refund for Order #81. Reason: asd', 81, 'order', 0, '2026-02-24 14:36:44', '2026-02-24 14:36:44'),
(84, 9, 'refund_request', 'Refund Request', 'User #9 requested a refund for Order #81. Reason: asd', 81, 'order', 1, '2026-02-24 14:36:44', '2026-02-24 14:38:11'),
(85, 1, 'refund_request', 'Refund Request', 'User #9 requested a refund for Order #81. Reason: asdasd', 81, 'order', 0, '2026-02-24 14:37:12', '2026-02-24 14:37:12'),
(86, 6, 'refund_request', 'Refund Request', 'User #9 requested a refund for Order #81. Reason: asdasd', 81, 'order', 0, '2026-02-24 14:37:12', '2026-02-24 14:37:12'),
(87, 9, 'refund_request', 'Refund Request', 'User #9 requested a refund for Order #81. Reason: asdasd', 81, 'order', 1, '2026-02-24 14:37:12', '2026-02-24 14:37:28'),
(88, 1, 'refund_request', 'Refund Request', 'User #9 requested a refund for Order #81. Reason: asdasd', 81, 'order', 0, '2026-02-24 14:37:54', '2026-02-24 14:37:54'),
(89, 6, 'refund_request', 'Refund Request', 'User #9 requested a refund for Order #81. Reason: asdasd', 81, 'order', 0, '2026-02-24 14:37:54', '2026-02-24 14:37:54'),
(90, 9, 'refund_request', 'Refund Request', 'User #9 requested a refund for Order #81. Reason: asdasd', 81, 'order', 1, '2026-02-24 14:37:54', '2026-02-24 14:37:58'),
(91, 9, 'order_delivered', 'Order Delivered', 'Your order #ORD-20260217-699481C has been delivered. Thank you for your purchase!', 77, 'order', 1, '2026-02-24 14:39:05', '2026-02-24 14:39:46'),
(92, 1, 'refund_request', 'Refund Request', 'User #9 requested a refund for Order #77. Reason: asdasd', 77, 'order', 0, '2026-02-24 14:39:32', '2026-02-24 14:39:32'),
(93, 6, 'refund_request', 'Refund Request', 'User #9 requested a refund for Order #77. Reason: asdasd', 77, 'order', 0, '2026-02-24 14:39:32', '2026-02-24 14:39:32'),
(94, 9, 'refund_request', 'Refund Request', 'User #9 requested a refund for Order #77. Reason: asdasd', 77, 'order', 1, '2026-02-24 14:39:32', '2026-02-24 14:39:41'),
(95, 9, 'order_delivered', 'Order Delivered', 'Your order #ORD-20260217-699481C has been delivered. Thank you for your purchase!', 77, 'order', 1, '2026-02-24 14:39:36', '2026-02-24 14:39:43'),
(96, 9, 'preorder_ready_for_pickup', 'Pre-Order Ready for Pickup', 'Your pre-order for Lechon Sisig (1 kg) is ready for pickup!', 15, 'pre_order', 1, '2026-02-24 14:59:29', '2026-02-24 15:14:33'),
(97, 9, 'preorder_ready_for_pickup', 'Pre-Order Ready for Pickup', 'Your pre-order for Dinuguan (1 kg) is ready for pickup!', 17, 'pre_order', 1, '2026-02-24 14:59:46', '2026-02-24 15:14:30'),
(98, 9, 'refund_update', 'Refund Update', 'Your refund request for Order #77 has been APPROVED.', 77, 'order', 1, '2026-02-24 15:01:43', '2026-02-24 15:14:27'),
(99, 9, 'refund_update', 'Refund Update', 'Your refund request for Order #81 has been REJECTED.', 81, 'order', 1, '2026-02-24 15:02:00', '2026-02-24 15:14:25'),
(100, 9, 'refund_update', 'Refund Update', 'Your refund request for Order #84 has been APPROVED.', 84, 'order', 1, '2026-02-24 15:12:41', '2026-02-24 15:14:18'),
(101, 1, 'preorder_cancelled', 'Pre-Order Cancelled by User', 'User #9 cancelled Pre-Order #34. A refund of ₱990.00 is pending.', 34, 'pre_order', 0, '2026-02-24 15:59:21', '2026-02-24 15:59:21'),
(102, 6, 'preorder_cancelled', 'Pre-Order Cancelled by User', 'User #9 cancelled Pre-Order #34. A refund of ₱990.00 is pending.', 34, 'pre_order', 0, '2026-02-24 15:59:21', '2026-02-24 15:59:21'),
(103, 9, 'preorder_cancelled', 'Pre-Order Cancelled by User', 'User #9 cancelled Pre-Order #34. A refund of ₱990.00 is pending.', 34, 'pre_order', 1, '2026-02-24 15:59:21', '2026-02-24 16:53:10'),
(104, 9, 'order_delivered', 'Order Delivered', 'Your order #WALK-20260225-21F93E has been delivered. Thank you for your purchase!', 85, 'order', 1, '2026-02-24 17:12:24', '2026-02-24 17:13:33'),
(105, 9, 'refund_update', 'Refund Update', 'Your refund request for Pre-Order #34 has been REJECTED.', 34, 'pre_order', 1, '2026-02-24 17:13:22', '2026-02-24 17:13:29'),
(106, 15, 'attendance_approved', 'Attendance Request Update', 'Your manual attendance request for Feb 17, 2026 has been Approved.', 23, 'attendance', 0, '2026-02-26 15:13:42', '2026-02-26 15:13:42'),
(107, 1, 'order_cancelled', 'Order Cancelled by User', 'User #9 cancelled Order #89. A refund may be required.', 89, 'order', 0, '2026-03-13 03:32:22', '2026-03-13 03:32:22'),
(108, 6, 'order_cancelled', 'Order Cancelled by User', 'User #9 cancelled Order #89. A refund may be required.', 89, 'order', 0, '2026-03-13 03:32:22', '2026-03-13 03:32:22'),
(109, 9, 'order_cancelled', 'Order Cancelled by User', 'User #9 cancelled Order #89. A refund may be required.', 89, 'order', 1, '2026-03-13 03:32:22', '2026-03-13 03:34:04'),
(110, 9, 'order_cancelled', 'Order Cancelled', 'Your order #ORD-20260217-6994890 has been cancelled.', 78, 'order', 1, '2026-03-13 03:34:16', '2026-03-13 03:34:30'),
(111, 9, 'refund_update', 'Refund Update', 'Your refund request for Order #89 has been APPROVED.', 89, 'order', 1, '2026-03-13 03:40:10', '2026-03-16 06:46:05'),
(112, 9, 'order_assigned', 'Driver Assigned', 'A driver has been assigned to your order.', 96, 'order', 1, '2026-03-16 07:13:56', '2026-03-19 05:36:16'),
(113, 9, 'order_assigned', 'Driver Assigned', 'A driver has been assigned to your order.', 97, 'order', 1, '2026-03-16 07:33:10', '2026-03-19 05:36:16'),
(114, 1, 'driver_assignment_needed', 'Driver Assignment Needed', 'Order #ORD-20260316-69B7C88 requires manual driver assignment. No drivers were available.', 98, 'order', 0, '2026-03-16 09:08:45', '2026-03-16 09:08:45'),
(115, 6, 'driver_assignment_needed', 'Driver Assignment Needed', 'Order #ORD-20260316-69B7C88 requires manual driver assignment. No drivers were available.', 98, 'order', 0, '2026-03-16 09:08:45', '2026-03-16 09:08:45'),
(116, 9, 'driver_assignment_needed', 'Driver Assignment Needed', 'Order #ORD-20260316-69B7C88 requires manual driver assignment. No drivers were available.', 98, 'order', 1, '2026-03-16 09:08:45', '2026-03-19 05:36:16'),
(117, 1, 'order_assigned', 'Driver Assigned', 'A driver has been assigned to your order.', 99, 'order', 0, '2026-03-17 05:45:43', '2026-03-17 05:45:43'),
(118, 1, 'order_on_the_way', 'Driver on the Way', 'Your driver is on the way to your location.', 99, 'order', 0, '2026-03-17 05:45:54', '2026-03-17 05:45:54'),
(119, 1, 'order_arriving', 'Driver Arriving Soon', 'Your driver is arriving soon. Please be ready.', 99, 'order', 0, '2026-03-17 05:45:56', '2026-03-17 05:45:56'),
(120, 9, 'order_cancelled', 'Order Cancelled', 'Your order delivery has been cancelled.', 98, 'order', 1, '2026-03-17 07:35:34', '2026-03-19 05:36:16'),
(121, 1, 'order_assigned', 'Driver Assigned', 'A driver has been assigned to your order.', 100, 'order', 0, '2026-03-17 07:37:05', '2026-03-17 07:37:05'),
(122, 1, 'order_on_the_way', 'Driver on the Way', 'Your driver is on the way to your location.', 100, 'order', 0, '2026-03-17 07:37:38', '2026-03-17 07:37:38'),
(123, 1, 'order_arriving', 'Driver Arriving Soon', 'Your driver is arriving soon. Please be ready.', 100, 'order', 0, '2026-03-17 07:37:40', '2026-03-17 07:37:40'),
(124, 9, 'order_cancelled', 'Order Cancelled', 'Your order delivery has been cancelled.', 97, 'order', 1, '2026-03-17 07:41:19', '2026-03-19 05:36:16'),
(125, 29, 'attendance_approved', 'Attendance Request Update', 'Your manual attendance request for Mar 17, 2026 has been Approved.', 24, 'attendance', 1, '2026-03-17 13:29:47', '2026-03-17 13:32:10'),
(126, 9, 'order_assigned', 'Driver Assigned', 'A driver has been assigned to your order.', 101, 'order', 1, '2026-03-17 13:37:24', '2026-03-19 05:36:16'),
(127, 9, 'order_on_the_way', 'Driver on the Way', 'Your driver is on the way to your location.', 101, 'order', 1, '2026-03-17 13:38:05', '2026-03-19 05:36:16'),
(128, 9, 'order_arriving', 'Driver Arriving Soon', 'Your driver is arriving soon. Please be ready.', 101, 'order', 1, '2026-03-17 13:38:07', '2026-03-19 05:36:16'),
(129, 30, 'attendance_approved', 'Attendance Request Update', 'Your manual attendance request for Mar 17, 2026 has been Approved.', 25, 'attendance', 1, '2026-03-17 13:50:42', '2026-03-17 13:53:14'),
(130, 30, 'payslip_generated', 'Payslip Available', 'Your payslip for the period Mar 01 - Mar 31, 2026 has been generated.', 13, 'payslip', 1, '2026-03-17 13:53:30', '2026-03-18 14:04:01'),
(131, 29, 'payslip_generated', 'Payslip Available', 'Your payslip for the period Mar 01 - Mar 31, 2026 has been generated.', 14, 'payslip', 0, '2026-03-17 13:53:34', '2026-03-17 13:53:34'),
(132, 9, 'order_assigned', 'Driver Assigned', 'A driver has been assigned to your order.', 102, 'order', 1, '2026-03-17 13:57:24', '2026-03-19 05:36:16'),
(133, 9, 'order_on_the_way', 'Driver on the Way', 'Your driver is on the way to your location.', 102, 'order', 1, '2026-03-17 13:58:15', '2026-03-19 05:36:16'),
(134, 9, 'order_arriving', 'Driver Arriving Soon', 'Your driver is arriving soon. Please be ready.', 102, 'order', 1, '2026-03-17 13:58:18', '2026-03-19 05:36:16'),
(135, 9, 'order_assigned', 'Driver Assigned', 'A driver has been assigned to your order.', 96, 'order', 1, '2026-03-18 14:49:42', '2026-03-19 05:36:16'),
(136, 9, 'order_assigned', 'Driver Assigned', 'A driver has been assigned to your order.', 96, 'order', 1, '2026-03-18 14:51:22', '2026-03-19 05:36:16'),
(137, 9, 'order_assigned', 'Driver Assigned', 'A driver has been assigned to your order.', 96, 'order', 1, '2026-03-18 14:51:39', '2026-03-19 05:36:16'),
(138, 9, 'order_assigned', 'Driver Assigned', 'A driver has been assigned to your order.', 96, 'order', 1, '2026-03-18 14:59:50', '2026-03-19 05:36:16'),
(139, 9, 'order_assigned', 'Driver Assigned', 'A driver has been assigned to your order.', 96, 'order', 1, '2026-03-18 15:00:01', '2026-03-19 05:36:16'),
(140, 9, 'order_assigned', 'Driver Assigned', 'A driver has been assigned to your order.', 96, 'order', 1, '2026-03-18 15:02:05', '2026-03-19 05:36:16'),
(141, 9, 'order_assigned', 'Driver Assigned', 'A driver has been assigned to your order.', 96, 'order', 1, '2026-03-18 15:02:11', '2026-03-19 05:36:16'),
(142, 9, 'order_assigned', 'Driver Assigned', 'A driver has been assigned to your order.', 104, 'order', 1, '2026-03-23 17:04:16', '2026-03-23 17:52:35'),
(143, 9, 'order_on_the_way', 'Driver on the Way', 'Your driver is on the way to your location.', 104, 'order', 1, '2026-03-23 17:05:12', '2026-03-23 17:52:35'),
(144, 9, 'order_arriving', 'Driver Arriving Soon', 'Your driver is arriving soon. Please be ready.', 104, 'order', 1, '2026-03-23 17:05:23', '2026-03-23 17:52:35'),
(145, 9, 'order_assigned', 'Driver Assigned', 'A driver has been assigned to your order.', 105, 'order', 1, '2026-03-23 17:43:35', '2026-03-23 17:44:09'),
(146, 9, 'order_assigned', 'Driver Assigned', 'A driver has been assigned to your order.', 106, 'order', 1, '2026-03-23 17:45:13', '2026-03-23 17:52:35'),
(147, 9, 'order_on_the_way', 'Driver on the Way', 'Your driver is on the way to your location.', 106, 'order', 1, '2026-03-23 17:46:11', '2026-03-23 17:52:35'),
(148, 9, 'order_arriving', 'Driver Arriving Soon', 'Your driver is arriving soon. Please be ready.', 106, 'order', 1, '2026-03-23 17:46:16', '2026-03-23 17:52:35'),
(149, 9, 'order_assigned', 'Driver Assigned', 'A driver has been assigned to your order.', 107, 'order', 1, '2026-03-23 17:53:03', '2026-03-23 17:55:25'),
(150, 9, 'order_on_the_way', 'Driver on the Way', 'Your driver is on the way to your location.', 107, 'order', 1, '2026-03-23 17:53:42', '2026-03-23 17:55:25'),
(151, 9, 'order_arriving', 'Driver Arriving Soon', 'Your driver is arriving soon. Please be ready.', 107, 'order', 1, '2026-03-23 17:54:30', '2026-03-23 17:55:25'),
(152, 9, 'order_assigned', 'Driver Assigned', 'A driver has been assigned to your order.', 108, 'order', 1, '2026-03-23 18:02:14', '2026-03-23 18:05:14'),
(153, 31, 'order_assigned', 'Driver Assigned', 'A driver has been assigned to your order.', 109, 'order', 0, '2026-03-23 18:07:14', '2026-03-23 18:07:14'),
(154, 9, 'order_on_the_way', 'Driver on the Way', 'Your driver is on the way to your location.', 108, 'order', 0, '2026-03-23 18:17:19', '2026-03-23 18:17:19'),
(155, 9, 'order_on_the_way', 'Driver on the Way', 'Your driver is on the way to your location.', 108, 'order', 0, '2026-03-23 18:17:19', '2026-03-23 18:17:19'),
(156, 1, 'franchise_submitted', 'New Franchise Application', 'justine business submitted application FR-20260325-000031-E7D2 (justine santos).', 21, 'franchise_application', 0, '2026-03-25 06:02:09', '2026-03-25 06:02:09'),
(157, 6, 'franchise_submitted', 'New Franchise Application', 'justine business submitted application FR-20260325-000031-E7D2 (justine santos).', 21, 'franchise_application', 0, '2026-03-25 06:02:09', '2026-03-25 06:02:09'),
(158, 9, 'franchise_submitted', 'New Franchise Application', 'justine business submitted application FR-20260325-000031-E7D2 (justine santos).', 21, 'franchise_application', 0, '2026-03-25 06:02:09', '2026-03-25 06:02:09'),
(159, 15, 'franchise_submitted', 'New Franchise Application', 'justine business submitted application FR-20260325-000031-E7D2 (justine santos).', 21, 'franchise_application', 0, '2026-03-25 06:02:09', '2026-03-25 06:02:09'),
(160, 19, 'franchise_submitted', 'New Franchise Application', 'justine business submitted application FR-20260325-000031-E7D2 (justine santos).', 21, 'franchise_application', 0, '2026-03-25 06:02:09', '2026-03-25 06:02:09'),
(161, 31, 'franchise_approved', 'Franchise Application Approved!', 'Congratulations! Your franchise application for justine business has been approved. Our team will contact you shortly.', 21, 'franchise_application', 0, '2026-03-25 06:02:44', '2026-03-25 06:02:44'),
(162, 31, 'franchise_approved', 'Franchise Application Approved!', 'Congratulations! Your franchise application for justine business has been approved. Our team will contact you shortly.', 21, 'franchise_application', 0, '2026-03-25 06:02:46', '2026-03-25 06:02:46'),
(163, 31, 'franchise_approved', 'Franchise Application Approved!', 'Congratulations! Your franchise application for justine business has been approved. Our team will contact you shortly.', 21, 'franchise_application', 0, '2026-03-25 06:02:48', '2026-03-25 06:02:48'),
(164, 31, 'franchise_approved', 'Franchise Application Approved!', 'Congratulations! Your franchise application for justine business has been approved. Our team will contact you shortly.', 21, 'franchise_application', 0, '2026-03-25 06:02:51', '2026-03-25 06:02:51'),
(165, 31, 'franchise_approved', 'Franchise Application Approved!', 'Congratulations! Your franchise application for justine business has been approved. Our team will contact you shortly.', 21, 'franchise_application', 0, '2026-03-25 06:02:53', '2026-03-25 06:02:53'),
(166, 31, 'franchise_approved', 'Franchise Application Approved!', 'Congratulations! Your franchise application for justine business has been approved. Our team will contact you shortly.', 21, 'franchise_application', 0, '2026-03-25 06:03:06', '2026-03-25 06:03:06'),
(167, 31, 'franchise_approved', 'Franchise Application Approved!', 'Congratulations! Your franchise application for justine business has been approved. Our team will contact you shortly.', 21, 'franchise_application', 0, '2026-03-25 06:03:08', '2026-03-25 06:03:08'),
(168, 31, 'franchise_approved', 'Franchise Application Approved!', 'Congratulations! Your franchise application for justine business has been approved. Our team will contact you shortly.', 21, 'franchise_application', 0, '2026-03-25 06:03:10', '2026-03-25 06:03:10'),
(169, 1, 'driver_assignment_needed', 'Driver Assignment Needed', 'Order #ORD-20260326-69C41C0 requires manual driver assignment. No drivers were available.', 111, 'order', 0, '2026-03-25 17:36:39', '2026-03-25 17:36:39'),
(170, 6, 'driver_assignment_needed', 'Driver Assignment Needed', 'Order #ORD-20260326-69C41C0 requires manual driver assignment. No drivers were available.', 111, 'order', 0, '2026-03-25 17:36:39', '2026-03-25 17:36:39'),
(171, 9, 'driver_assignment_needed', 'Driver Assignment Needed', 'Order #ORD-20260326-69C41C0 requires manual driver assignment. No drivers were available.', 111, 'order', 0, '2026-03-25 17:36:39', '2026-03-25 17:36:39');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `order_number` varchar(20) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `customer_name` varchar(100) NOT NULL,
  `customer_email` varchar(100) NOT NULL,
  `customer_phone` varchar(20) NOT NULL,
  `delivery_address` text NOT NULL,
  `delivery_date` date NOT NULL,
  `delivery_time` varchar(20) DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `delivery_fee` decimal(10,2) DEFAULT 0.00,
  `total_amount` decimal(10,2) NOT NULL,
  `status` enum('pending','confirmed','preparing','delivered','cancelled') DEFAULT 'pending',
  `special_instructions` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_archived` tinyint(1) DEFAULT 0,
  `delivery_option` enum('pickup','delivery') DEFAULT 'pickup',
  `pickup_location` int(11) DEFAULT NULL,
  `delivery_location` varchar(50) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `delivery_instructions` text DEFAULT NULL,
  `payment_status` enum('pending','partial','paid','failed','cancelled') DEFAULT 'pending',
  `downpayment_amount` decimal(10,2) DEFAULT 0.00,
  `remaining_balance` decimal(10,2) DEFAULT 0.00,
  `payment_method_detail` varchar(100) DEFAULT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `receipt_sent` tinyint(1) DEFAULT 0,
  `cancellation_reason` text DEFAULT NULL,
  `has_proof_of_delivery` tinyint(1) DEFAULT 0,
  `actual_delivery_time` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `order_number`, `user_id`, `customer_name`, `customer_email`, `customer_phone`, `delivery_address`, `delivery_date`, `delivery_time`, `payment_method`, `subtotal`, `delivery_fee`, `total_amount`, `status`, `special_instructions`, `created_at`, `updated_at`, `is_archived`, `delivery_option`, `pickup_location`, `delivery_location`, `latitude`, `longitude`, `delivery_instructions`, `payment_status`, `downpayment_amount`, `remaining_balance`, `payment_method_detail`, `transaction_id`, `receipt_sent`, `cancellation_reason`, `has_proof_of_delivery`, `actual_delivery_time`) VALUES
(2, 'ORD-20260116-6969E86', 9, 'asd asd', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue, Makati City', '0000-00-00', NULL, '0', 400.00, 0.00, 400.00, 'cancelled', NULL, '2026-01-16 07:27:39', '2026-03-23 18:16:35', 1, 'pickup', NULL, NULL, NULL, NULL, NULL, 'pending', 0.00, 0.00, NULL, NULL, 0, NULL, 0, NULL),
(3, 'ORD-20260116-6969E8A', 9, 'asd asd', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue, Makati City', '0000-00-00', NULL, '0', 350.00, 0.00, 350.00, 'cancelled', NULL, '2026-01-16 07:28:42', '2026-03-23 18:16:35', 1, 'pickup', NULL, NULL, NULL, NULL, NULL, 'pending', 0.00, 0.00, NULL, NULL, 0, NULL, 0, NULL),
(4, 'ORD-20260116-6969E8C', 9, 'asd asd', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue, Makati City', '0000-00-00', NULL, '0', 400.00, 0.00, 400.00, 'cancelled', NULL, '2026-01-16 07:29:12', '2026-03-23 18:16:35', 1, 'pickup', NULL, NULL, NULL, NULL, NULL, 'pending', 0.00, 0.00, NULL, NULL, 0, NULL, 0, NULL),
(5, 'ORD-20260116-6969E90', 9, 'asd asd', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue, Makati City', '0000-00-00', NULL, '0', 400.00, 0.00, 400.00, 'cancelled', NULL, '2026-01-16 07:30:09', '2026-03-23 18:16:35', 1, 'pickup', NULL, NULL, NULL, NULL, NULL, 'pending', 0.00, 0.00, NULL, NULL, 0, NULL, 0, NULL),
(6, 'ORD-20260116-6969F07', 9, 'asd asd', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue, Makati City', '0000-00-00', NULL, '0', 400.00, 0.00, 400.00, 'pending', NULL, '2026-01-16 08:02:05', '2026-03-23 18:16:35', 0, 'pickup', NULL, NULL, NULL, NULL, NULL, 'pending', 0.00, 0.00, NULL, NULL, 0, NULL, 0, NULL),
(7, 'ORD-20260116-6969F11', 9, 'asd asd', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue, Makati City', '0000-00-00', NULL, '0', 400.00, 0.00, 400.00, 'cancelled', NULL, '2026-01-16 08:04:46', '2026-03-23 18:16:35', 0, 'pickup', NULL, NULL, NULL, NULL, NULL, 'pending', 0.00, 0.00, NULL, NULL, 0, NULL, 0, NULL),
(8, 'ORD-20260116-6969FA3', 9, 'asd asd', 'asd@gmail.com', '09917471283', 'asdads', '2026-01-18', '12:00-15:00', 'cod', 350.00, 500.00, 850.00, 'cancelled', 'asd', '2026-01-16 08:43:42', '2026-03-23 18:16:35', 1, 'delivery', NULL, '0', 0.00000000, 0.00000000, '0', 'pending', 0.00, 0.00, NULL, NULL, 0, NULL, 0, NULL),
(9, 'ORD-20260116-696A098', 9, 'asd asd', 'asd@gmail.com', '09917471283', 'asd', '2026-01-18', '15:00-18:00', 'gcash', 3520.00, 150.00, 3670.00, 'pending', 'asd', '2026-01-16 09:48:48', '2026-03-23 18:16:35', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'partial', 1101.00, 2569.00, NULL, NULL, 0, NULL, 0, NULL),
(10, 'ORD-20260116-696A099', 9, 'asd asd', 'asd@gmail.com', '09917471283', 'asd', '2026-01-18', '15:00-18:00', 'gcash', 3520.00, 150.00, 3670.00, 'pending', 'asd', '2026-01-16 09:49:11', '2026-03-23 18:16:35', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'partial', 1101.00, 2569.00, NULL, NULL, 0, NULL, 0, NULL),
(11, 'ORD-20260116-696A0AD', 9, 'asd asd', 'asd@gmail.com', '09917471283', 'asd', '2026-01-18', '15:00-18:00', 'gcash', 3520.00, 150.00, 3670.00, 'pending', 'asd', '2026-01-16 09:54:36', '2026-03-23 18:16:35', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'partial', 1101.00, 2569.00, NULL, NULL, 0, NULL, 0, NULL),
(13, 'ORD-20260116-696A0AE', 9, 'asd asd', 'asd@gmail.com', '09917471283', 'asd', '2026-01-18', '15:00-18:00', 'gcash', 3520.00, 150.00, 3670.00, 'pending', 'asd', '2026-01-16 09:54:44', '2026-03-23 18:16:35', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'partial', 1101.00, 2569.00, NULL, NULL, 0, NULL, 0, NULL),
(14, 'ORD-20260116-696A0B3', 9, 'asd asd', 'asd@gmail.com', '09917471283', 'asd', '2026-01-18', '15:00-18:00', 'gcash', 3520.00, 150.00, 3670.00, 'pending', 'asd', '2026-01-16 09:56:07', '2026-03-23 18:16:35', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'partial', 1101.00, 2569.00, NULL, NULL, 0, NULL, 0, NULL),
(15, 'ORD-20260116-696A0B7', 9, 'asd asd', 'asd@gmail.com', '09917471283', 'asd', '2026-01-18', '15:00-18:00', 'gcash', 3520.00, 150.00, 3670.00, 'pending', 'asd', '2026-01-16 09:57:16', '2026-03-23 18:16:35', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'partial', 1101.00, 2569.00, NULL, NULL, 0, NULL, 0, NULL),
(16, 'ORD-20260116-696A0B8', 9, 'asd asd', 'asd@gmail.com', '09917471283', 'asd', '2026-01-18', '15:00-18:00', 'gcash', 3520.00, 150.00, 3670.00, 'pending', 'asd', '2026-01-16 09:57:23', '2026-03-23 18:16:35', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'partial', 1101.00, 2569.00, NULL, NULL, 0, NULL, 0, NULL),
(17, 'ORD-20260116-696A0BD', 9, 'asd asd', 'asd@gmail.com', '09917471283', 'asd', '2026-01-18', '15:00-18:00', 'gcash', 3520.00, 150.00, 3670.00, 'pending', 'asd', '2026-01-16 09:58:51', '2026-03-23 18:16:35', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'partial', 1101.00, 2569.00, NULL, NULL, 0, NULL, 0, NULL),
(18, 'ORD-20260116-696A0E7', 9, 'asd asd', 'asd@gmail.com', '09917471283', 'asdasd', '2026-01-18', '15:00-18:00', 'gcash', 3520.00, 150.00, 3670.00, 'pending', 'asdsad', '2026-01-16 10:10:02', '2026-03-23 18:16:35', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'partial', 1101.00, 2569.00, NULL, NULL, 0, NULL, 0, NULL),
(19, 'ORD-20260116-696A0F1', 9, 'asd asd', 'asd@gmail.com', '09917471283', 'asdasd', '2026-01-18', '15:00-18:00', 'gcash', 3520.00, 150.00, 3670.00, 'pending', 'asdsad', '2026-01-16 10:12:36', '2026-03-23 18:16:35', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'partial', 1101.00, 2569.00, NULL, NULL, 1, NULL, 0, NULL),
(21, 'ORD-20260116-696A0F2', 9, 'asd asd', 'asd@gmail.com', '09917471283', 'asd', '2026-01-18', '15:00-18:00', 'gcash', 3520.00, 150.00, 3670.00, 'pending', 'asd', '2026-01-16 10:13:00', '2026-03-23 18:16:35', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'partial', 1101.00, 2569.00, NULL, NULL, 1, NULL, 0, NULL),
(22, 'ORD-20260116-696A0F4', 9, 'asd asd', 'asd@gmail.com', '09917471283', 'asd', '2026-01-18', '15:00-18:00', 'gcash', 3520.00, 150.00, 3670.00, 'pending', 'asd', '2026-01-16 10:13:34', '2026-03-23 18:16:35', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'partial', 1101.00, 2569.00, NULL, NULL, 1, NULL, 0, NULL),
(23, 'ORD-20260116-696A0F7', 9, 'asd asd', 'asd@gmail.com', '09917471283', 'asd', '2026-01-18', '15:00-18:00', 'gcash', 3520.00, 150.00, 3670.00, 'pending', 'asd', '2026-01-16 10:14:19', '2026-03-23 18:16:35', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'partial', 1101.00, 2569.00, NULL, NULL, 1, NULL, 0, NULL),
(24, 'ORD-20260116-696A0FA', 9, 'asd asd', 'asd@gmail.com', '09917471283', 'asd', '2026-01-18', '15:00-18:00', 'gcash', 3520.00, 150.00, 3670.00, 'pending', 'asd', '2026-01-16 10:15:08', '2026-03-23 18:16:35', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'partial', 1101.00, 2569.00, NULL, NULL, 1, NULL, 0, NULL),
(25, 'ORD-20260116-696A114', 9, 'asd asd', 'asd@gmail.com', '09917471283', 'asd', '2026-01-18', '15:00-18:00', 'gcash', 3520.00, 150.00, 3670.00, 'delivered', 'asd', '2026-01-16 10:21:55', '2026-03-23 18:16:35', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'partial', 1101.00, 2569.00, NULL, NULL, 1, NULL, 0, NULL),
(26, 'ORD-20260122-6971CE3', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'taga dito lang sa tabi tabi boss.', '2026-01-24', '15:00-18:00', 'paymongo', 400.00, 150.00, 550.00, 'confirmed', '123132', '2026-01-22 07:14:06', '2026-01-22 07:14:26', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(27, 'ORD-20260122-697243B', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'taga dito lang sa tabi tabi boss.', '2026-01-24', '15:00-18:00', 'paymongo', 1500.00, 150.00, 1650.00, 'confirmed', '', '2026-01-22 15:35:26', '2026-01-22 15:35:47', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(28, 'ORD-20260122-6972493', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-01-24', '15:00-18:00', 'paymongo', 400.00, 0.00, 400.00, 'cancelled', '', '2026-01-22 15:58:43', '2026-01-30 07:18:55', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'cancelled', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(29, 'ORD-20260123-6972630', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-01-25', '15:00-18:00', 'paymongo', 1.00, 0.00, 1.00, 'confirmed', '', '2026-01-22 17:49:00', '2026-01-22 17:49:17', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(30, 'ORD-20260123-69731D5', 10, 'Local Account', 'useraccount@gmail.com', '09123456789', 'Main Branch - Makati, 123 Ayala Avenue', '2026-01-25', '15:00-18:00', 'paymongo', 650.00, 0.00, 650.00, 'delivered', '', '2026-01-23 07:03:47', '2026-03-23 18:16:35', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(31, 'ORD-20260128-6978E69', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'taga dito lang sa tabi tabi boss.', '2026-01-29', '15:00-18:00', 'paymongo', 400.00, 150.00, 550.00, 'confirmed', '', '2026-01-27 16:23:46', '2026-01-30 07:18:50', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(32, 'ORD-20260128-6979B65', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'taga dito lang sa tabi tabi boss.', '2026-01-30', '15:00-18:00', 'paymongo', 4200.00, 150.00, 4350.00, 'confirmed', 'asd', '2026-01-28 07:10:17', '2026-02-16 15:07:12', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(33, 'ORD-20260129-697B17D', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-01-31', '15:00-18:00', 'paymongo', 350.00, 0.00, 350.00, 'delivered', '', '2026-01-29 08:18:29', '2026-02-01 13:38:20', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(34, 'ORD-20260210-698A1A3', 17, 'asdsad asdasd', 'asdasdasd@gmail.com', '09926421200', 'Main Branch - Makati, 123 Ayala Avenue', '2026-02-12', '15:00-18:00', 'paymongo', 200.00, 0.00, 200.00, 'pending', 'asd', '2026-02-09 17:32:39', '2026-02-09 17:32:43', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'pending', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(35, 'ORD-20260210-698A1A5', 17, 'asdsad asdasd', 'asdasdasd@gmail.com', '09926421200', 'blk 14 lot 3 brunei st.', '2026-02-11', '15:00-18:00', 'paymongo', 200.00, 150.00, 350.00, 'pending', 'asd', '2026-02-09 17:33:18', '2026-02-09 17:33:22', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'pending', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(36, 'ORD-20260210-698A1A9', 17, 'asdsad asdasd', 'asdasdasd@gmail.com', '09926421200', 'blk 14 lot 3 brunei st.', '2026-02-11', '15:00-18:00', 'paymongo', 300.00, 150.00, 450.00, 'pending', '', '2026-02-09 17:34:14', '2026-02-09 17:34:18', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'pending', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(37, 'ORD-20260210-698A1FF', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'taga dito lang sa tabi tabi boss.', '2026-02-11', '15:00-18:00', 'paymongo', 1.00, 150.00, 151.00, 'pending', 'asd', '2026-02-09 17:57:15', '2026-02-09 17:57:20', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'pending', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(38, 'ORD-20260216-69933C9', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'taga dito lang sa tabi tabi boss.', '2026-02-18', '15:00-18:00', 'paymongo', 3800.00, 150.00, 3950.00, 'pending', '', '2026-02-16 15:49:38', '2026-02-16 15:49:42', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'pending', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(39, 'ORD-20260216-69933CE', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'taga dito lang sa tabi tabi boss.', '2026-02-18', '15:00-18:00', 'paymongo', 3800.00, 150.00, 3950.00, 'confirmed', '', '2026-02-16 15:51:02', '2026-02-16 15:52:19', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(40, 'ORD-20260217-6994423', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'taga dito lang sa tabi tabi boss.', '2026-02-19', '15:00-18:00', 'paymongo', 3500.00, 150.00, 3650.00, 'confirmed', '', '2026-02-17 10:26:03', '2026-02-17 10:26:20', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(41, 'ORD-20260217-699443A', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Alabang Branch, 789 Commerce Avenue', '2026-02-19', '15:00-18:00', 'paymongo', 3500.00, 0.00, 3500.00, 'pending', '', '2026-02-17 10:32:04', '2026-02-17 10:32:08', 0, 'pickup', 3, NULL, NULL, NULL, NULL, 'pending', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(44, 'ORD-20260217-699443B', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'taga dito lang sa tabi tabi boss.', '2026-02-19', '15:00-18:00', 'paymongo', 3500.00, 150.00, 3650.00, 'confirmed', '', '2026-02-17 10:32:23', '2026-02-17 10:32:36', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(45, 'ORD-20260217-6994441', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-02-19', '15:00-18:00', 'paymongo', 300.00, 0.00, 300.00, 'confirmed', '', '2026-02-17 10:33:52', '2026-02-17 10:34:05', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(46, 'ORD-20260217-6994466', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'taga dito lang sa tabi tabi boss.', '2026-02-19', '15:00-18:00', 'paymongo', 600.00, 150.00, 750.00, 'confirmed', '', '2026-02-17 10:43:45', '2026-02-17 10:48:49', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'partial', 225.00, 525.00, NULL, NULL, 1, NULL, 0, NULL),
(47, 'ORD-20260217-6994484', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-02-19', '15:00-18:00', 'paymongo', 300.00, 0.00, 300.00, 'cancelled', '', '2026-02-17 10:51:54', '2026-02-24 14:08:50', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(48, 'ORD-20260217-69944AC', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-02-19', '15:00-18:00', 'paymongo', 900.00, 0.00, 900.00, 'confirmed', '', '2026-02-17 11:02:36', '2026-02-17 11:02:54', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(49, 'ORD-20260217-69944BD', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-02-19', '15:00-18:00', 'paymongo', 900.00, 0.00, 900.00, 'confirmed', '', '2026-02-17 11:06:59', '2026-02-17 11:07:18', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(50, 'ORD-20260217-69944F1', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-02-19', '15:00-18:00', 'paymongo', 3500.00, 0.00, 3500.00, 'confirmed', '', '2026-02-17 11:20:54', '2026-02-17 11:21:08', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(51, 'ORD-20260217-699450B', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-02-19', '15:00-18:00', 'paymongo', 3500.00, 0.00, 3500.00, 'confirmed', '', '2026-02-17 11:27:46', '2026-02-17 11:28:06', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(52, 'ORD-20260217-6994607', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'taga dito lang sa tabi tabi boss.', '2026-02-19', '15:00-18:00', 'paymongo', 900.00, 150.00, 1050.00, 'confirmed', '', '2026-02-17 12:35:10', '2026-02-17 12:35:31', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(53, 'ORD-20260217-699461E', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-02-19', '15:00-18:00', 'paymongo', 900.00, 0.00, 900.00, 'confirmed', '', '2026-02-17 12:41:17', '2026-02-17 12:41:30', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(54, 'ORD-20260217-6994631', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-02-19', '15:00-18:00', 'paymongo', 300.00, 0.00, 300.00, 'pending', '', '2026-02-17 12:46:21', '2026-02-17 12:46:25', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'pending', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(55, 'ORD-20260217-6994632', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-02-19', '15:00-18:00', 'paymongo', 300.00, 0.00, 300.00, 'pending', '', '2026-02-17 12:46:25', '2026-02-17 12:46:29', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'pending', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(58, 'ORD-20260217-6994633', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-02-19', '15:00-18:00', 'paymongo', 300.00, 0.00, 300.00, 'pending', '', '2026-02-17 12:46:41', '2026-02-17 12:46:45', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'pending', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(60, 'ORD-20260217-6994636', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'taga dito lang sa tabi tabi boss.', '2026-02-19', '15:00-18:00', 'paymongo', 300.00, 150.00, 450.00, 'confirmed', '', '2026-02-17 12:47:35', '2026-02-17 12:47:51', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(61, 'ORD-20260217-6994661', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-02-19', '15:00-18:00', 'paymongo', 900.00, 0.00, 900.00, 'confirmed', '', '2026-02-17 12:58:57', '2026-02-17 12:59:11', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(62, 'ORD-20260217-6994669', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-02-18', '15:00-18:00', 'paymongo', 300.00, 0.00, 300.00, 'confirmed', '', '2026-02-17 13:01:15', '2026-02-17 13:01:30', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(63, 'ORD-20260217-699466D', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-02-18', '15:00-18:00', 'paymongo', 1800.00, 0.00, 1800.00, 'confirmed', '', '2026-02-17 13:02:09', '2026-02-17 13:02:23', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(64, 'ORD-20260217-6994673', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'taga dito lang sa tabi tabi boss.', '2026-02-18', '15:00-18:00', 'paymongo', 300.00, 150.00, 450.00, 'confirmed', '', '2026-02-17 13:03:49', '2026-02-17 13:04:15', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(65, 'ORD-20260217-699469A', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-02-19', '15:00-18:00', 'paymongo', 600.00, 0.00, 600.00, 'confirmed', '', '2026-02-17 13:14:08', '2026-02-17 13:14:26', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(66, 'ORD-20260217-69946D8', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'taga dito lang sa tabi tabi boss.', '2026-02-17', 'ASAP', 'paymongo', 300.00, 150.00, 450.00, 'confirmed', 'asd', '2026-02-17 13:30:44', '2026-02-17 13:30:59', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(67, 'ORD-20260217-69946E3', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-02-17', 'ASAP', 'paymongo', 600.00, 0.00, 600.00, 'confirmed', '', '2026-02-17 13:33:42', '2026-02-17 13:33:57', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(68, 'ORD-20260217-69946E7', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-02-17', 'ASAP', 'paymongo', 1200.00, 0.00, 1200.00, 'pending', '', '2026-02-17 13:34:43', '2026-02-17 13:34:46', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'pending', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(69, 'ORD-20260217-69946E9', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-02-17', 'ASAP', 'paymongo', 1200.00, 0.00, 1200.00, 'confirmed', '', '2026-02-17 13:35:25', '2026-02-17 13:35:54', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(70, 'ORD-20260217-69946F9', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-02-17', 'ASAP', 'paymongo', 120.00, 0.00, 120.00, 'confirmed', '', '2026-02-17 13:39:41', '2026-02-17 13:39:56', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(71, 'ORD-20260217-699472F', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-02-17', 'ASAP', 'paymongo', 300.00, 0.00, 300.00, 'confirmed', '', '2026-02-17 13:54:02', '2026-02-17 13:54:22', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(72, 'ORD-20260217-6994740', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-02-17', 'ASAP', 'paymongo', 1800.00, 0.00, 1800.00, 'confirmed', '', '2026-02-17 13:58:24', '2026-02-17 13:58:38', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(73, 'ORD-20260217-6994743', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-02-17', 'ASAP', 'paymongo', 11400.00, 0.00, 11400.00, 'confirmed', '', '2026-02-17 13:59:19', '2026-02-17 13:59:37', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(74, 'ORD-20260217-6994747', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-02-17', 'ASAP', 'paymongo', 2280.00, 0.00, 2280.00, 'confirmed', '', '2026-02-17 14:00:20', '2026-02-17 14:00:35', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(75, 'ORD-20260217-69947E0', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-02-17', 'ASAP', 'paymongo', 350.00, 0.00, 350.00, 'confirmed', '', '2026-02-17 14:41:07', '2026-02-17 14:42:10', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(76, 'ORD-20260217-69947E6', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-02-17', 'ASAP', 'paymongo', 1050.00, 0.00, 1050.00, 'cancelled', '', '2026-02-17 14:42:45', '2026-02-24 13:45:44', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, 'asd', 0, NULL),
(77, 'ORD-20260217-699481C', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-02-17', 'ASAP', 'paymongo', 14000.00, 0.00, 14000.00, 'delivered', '', '2026-02-17 14:57:15', '2026-02-24 14:39:36', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, 'asd', 0, NULL),
(78, 'ORD-20260217-6994890', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-02-17', 'ASAP', 'paymongo', 300.00, 0.00, 300.00, 'cancelled', '', '2026-02-17 15:28:15', '2026-03-13 03:34:16', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, 'asd', 0, NULL),
(79, 'ORD-20260224-699D971', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-02-24', 'ASAP', 'paymongo', 480.00, 0.00, 480.00, 'delivered', '', '2026-02-24 12:18:38', '2026-02-24 12:26:29', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(80, 'ORD-20260224-699D99C', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'taga dito lang sa tabi tabi boss.', '2026-02-24', 'ASAP', 'paymongo', 240.00, 150.00, 390.00, 'cancelled', 'asd', '2026-02-24 12:30:01', '2026-02-24 12:52:17', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(81, 'ORD-20260224-699D9A0', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-02-24', 'ASAP', 'paymongo', 120.00, 0.00, 120.00, 'delivered', '', '2026-02-24 12:31:05', '2026-02-24 12:36:12', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(82, 'ORD-20260224-699DA79', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-02-24', 'ASAP', 'paymongo', 3920.00, 0.00, 3920.00, 'cancelled', '', '2026-02-24 13:29:01', '2026-02-24 13:29:35', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, 'asdasd', 0, NULL),
(83, 'ORD-20260224-699DAC0', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-02-24', 'ASAP', 'paymongo', 3920.00, 0.00, 3920.00, 'cancelled', '', '2026-02-24 13:47:56', '2026-02-24 13:48:25', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, 'asd', 0, NULL),
(84, 'ORD-20260224-699DB0B', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-02-24', 'ASAP', 'paymongo', 3920.00, 0.00, 3920.00, 'cancelled', '', '2026-02-24 14:07:49', '2026-02-24 14:22:01', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, '', 0, NULL),
(85, 'WALK-20260225-21F93E', 9, 'Walk-in Customer', '', '', 'In-store Pickup', '2026-02-25', '01:08:21', 'Cash', 600.00, 0.00, 600.00, 'delivered', 'Walk-in order (kiosk)', '2026-02-24 17:08:21', '2026-02-24 17:12:24', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 0, NULL, 0, NULL),
(86, 'WALK-20260311-14D15A', 9, 'Walk-in Customer', '', '', 'In-store Pickup', '2026-03-11', '10:17:29', 'Cash', 369369.00, 0.00, 369369.00, 'confirmed', 'Walk-in order (kiosk)', '2026-03-11 02:17:29', '2026-03-11 02:17:29', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 0, NULL, 0, NULL),
(87, 'WALK-20260311-8309CE', 9, 'Walk-in Customer', '', '', 'In-store Pickup', '2026-03-11', '10:17:49', 'Cash', 123123.00, 0.00, 123123.00, 'confirmed', 'Walk-in order (kiosk)', '2026-03-11 02:17:49', '2026-03-11 02:17:49', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 0, NULL, 0, NULL),
(88, 'ORD-20260313-69B37B9', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-03-13', 'ASAP', 'paymongo', 123123.00, 0.00, 123123.00, 'confirmed', '', '2026-03-13 02:51:06', '2026-03-13 02:51:35', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(89, 'ORD-20260313-69B3851', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Antipolo Branch, 101 Sumulong Highway', '2026-03-13', 'ASAP', 'paymongo', 123123.00, 0.00, 123123.00, 'cancelled', '', '2026-03-13 03:31:43', '2026-03-13 03:32:22', 0, 'pickup', 4, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, 'asd', 0, NULL),
(90, 'ORD-20260316-69B7993', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-03-16', 'ASAP', 'paymongo', 3800.00, 0.00, 3800.00, 'confirmed', '', '2026-03-16 05:46:29', '2026-03-16 05:46:47', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(91, 'ORD-20260316-69B79F3', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Quezon City Branch, 456 Tomas Morato Avenue', '2026-03-16', 'ASAP', 'paymongo', 11400.00, 0.00, 11400.00, 'pending', '', '2026-03-16 06:12:01', '2026-03-16 06:12:05', 0, 'pickup', 2, NULL, NULL, NULL, NULL, 'pending', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(92, 'ORD-20260316-69B79F4', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Quezon City Branch, 456 Tomas Morato Avenue', '2026-03-16', 'ASAP', 'paymongo', 3800.00, 0.00, 3800.00, 'confirmed', '', '2026-03-16 06:12:25', '2026-03-16 06:12:42', 0, 'pickup', 2, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(93, 'ORD-20260316-69B7A2C', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-03-16', 'ASAP', 'paymongo', 3800.00, 0.00, 3800.00, 'confirmed', '', '2026-03-16 06:27:25', '2026-03-16 06:33:25', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(94, 'ORD-20260316-69B7A8C', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-03-16', 'ASAP', 'paymongo', 1900.00, 0.00, 1900.00, 'confirmed', '', '2026-03-16 06:52:53', '2026-03-16 06:53:08', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(95, 'ORD-20260316-69B7AA8', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'Main Branch - Makati, 123 Ayala Avenue', '2026-03-16', 'ASAP', 'paymongo', 3800.00, 0.00, 3800.00, 'confirmed', '', '2026-03-16 07:00:23', '2026-03-16 07:00:38', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(96, 'ORD-20260316-69B7ADA', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'taga dito lang sa tabi tabi boss.', '2026-03-16', 'ASAP', 'paymongo', 1900.00, 200.00, 2100.00, 'preparing', '', '2026-03-16 07:13:39', '2026-03-16 07:13:56', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(97, 'ORD-20260316-69B7B22', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'taga dito lang sa tabi tabi boss.', '2026-03-16', 'ASAP', 'paymongo', 1900.00, 200.00, 2100.00, 'cancelled', '', '2026-03-16 07:32:56', '2026-03-17 07:41:19', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'partial', 630.00, 1470.00, NULL, NULL, 1, NULL, 0, NULL),
(98, 'ORD-20260316-69B7C88', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'taga dito lang sa tabi tabi boss.', '2026-03-16', 'ASAP', 'paymongo', 5700.00, 200.00, 5900.00, 'cancelled', '', '2026-03-16 09:08:30', '2026-03-17 07:35:34', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'partial', 1770.00, 4130.00, NULL, NULL, 1, NULL, 0, NULL),
(99, 'ORD-20260317-69B8EA7', 1, 'Admin User', 'admin@lechondelights.com', '09171234567', 'asdd', '2026-03-17', 'ASAP', 'paymongo', 120.00, 0.00, 120.00, 'delivered', '', '2026-03-17 05:45:30', '2026-03-17 07:30:03', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'partial', 36.00, 84.00, NULL, NULL, 1, NULL, 1, '2026-03-17 15:30:03'),
(100, 'ORD-20260317-69B9049', 1, 'Admin User', 'admin@lechondelights.com', '09171234567', 'asdasd', '2026-03-17', 'ASAP', 'paymongo', 120.00, 0.00, 120.00, 'delivered', 'asd', '2026-03-17 07:36:51', '2026-03-17 13:23:10', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 1, '2026-03-17 21:23:10'),
(101, 'ORD-20260317-69B958F', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'taga dito lang sa tabi tabi boss.', '2026-03-17', 'ASAP', 'paymongo', 120.00, 0.00, 120.00, 'delivered', '', '2026-03-17 13:37:01', '2026-03-17 13:38:24', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 1, '2026-03-17 21:38:24'),
(102, 'ORD-20260317-69B95DB', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'taga dito lang sa tabi tabi boss.', '2026-03-17', 'ASAP', 'paymongo', 120.00, 0.00, 120.00, 'delivered', 'asd', '2026-03-17 13:57:11', '2026-03-17 13:58:33', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 1, '2026-03-17 21:58:33'),
(103, 'WALK-20260317-A2FF52', 9, 'Walk-in Customer', '', '', 'In-store Pickup', '2026-03-17', '22:48:00', 'Cash', 120.00, 0.00, 120.00, 'confirmed', 'Walk-in order (kiosk)', '2026-03-17 14:48:00', '2026-03-17 14:48:00', 0, 'pickup', 1, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 0, NULL, 0, NULL),
(104, 'ORD-20260324-69C1728', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'taga dito lang sa tabi tabi boss.', '2026-03-24', 'ASAP', 'paymongo', 10900.00, 200.00, 12408.00, 'delivered', '', '2026-03-23 17:04:00', '2026-03-23 17:05:37', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 1, '2026-03-24 01:05:37'),
(105, 'ORD-20260324-69C17BB', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'taga dito lang sa tabi tabi boss.', '2026-03-24', 'ASAP', 'paymongo', 10900.00, 0.00, 12208.00, 'preparing', '', '2026-03-23 17:43:22', '2026-03-23 17:43:35', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(106, 'ORD-20260324-69C17C1', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'taga dito lang sa tabi tabi boss.', '2026-03-24', 'ASAP', 'paymongo', 10900.00, 200.00, 12408.00, 'delivered', '', '2026-03-23 17:44:59', '2026-03-23 17:46:54', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 1, '2026-03-24 01:46:54'),
(107, 'ORD-20260324-69C17DF', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'taga dito lang sa tabi tabi boss.', '2026-03-24', 'ASAP', 'paymongo', 10900.00, 0.00, 12208.00, 'delivered', '', '2026-03-23 17:52:50', '2026-03-23 17:54:35', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 1, '2026-03-24 01:54:35'),
(108, 'ORD-20260324-69C17FE', 9, 'justine santos', 'asd@gmail.com', '09917471283', 'taga dito lang sa tabi tabi boss.', '2026-03-24', 'ASAP', 'paymongo', 10900.00, 0.00, 12208.00, 'delivered', '', '2026-03-23 18:01:19', '2026-03-23 18:17:19', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(109, 'ORD-20260324-69C1814', 31, 'justine santos', 'justinehero033@gmail.com', '09917471283', 'asdasd', '2026-03-24', 'ASAP', 'paymongo', 10900.00, 0.00, 12208.00, 'preparing', '', '2026-03-23 18:07:01', '2026-03-23 18:07:14', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(110, 'ORD-20260325-69C3F2C', 28, 'asd asd', 'asd123@gmail.com', '09917471283', 'Alabang Branch, 789 Commerce Avenue', '2026-03-25', 'ASAP', 'paymongo', 650.00, 0.00, 728.00, 'confirmed', '', '2026-03-25 14:35:58', '2026-03-25 14:36:12', 0, 'pickup', 3, NULL, NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL),
(111, 'ORD-20260326-69C41C0', 32, 'Justine asd asd', 'asdasd222@gmail.com', '09917471281', 'blk 14 lot 3 brunei st., Salawag, City of Dasmariñas, Cavite, CALABARZON, Salawag, City of Dasmariñas, Cavite, CALABARZON', '2026-03-26', 'ASAP', 'paymongo', 650.00, 244.00, 972.00, 'confirmed', 'asd\nDelivery Distance: 12.89 km', '2026-03-25 17:31:44', '2026-03-25 17:36:39', 0, 'delivery', NULL, '0', NULL, NULL, NULL, 'paid', 0.00, 0.00, NULL, NULL, 1, NULL, 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `product_id` varchar(20) DEFAULT NULL,
  `product_name` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `quantity` int(11) NOT NULL,
  `size` varchar(50) DEFAULT NULL,
  `addons` text DEFAULT NULL,
  `total` decimal(10,2) NOT NULL,
  `is_reviewed` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `product_name`, `price`, `quantity`, `size`, `addons`, `total`, `is_reviewed`) VALUES
(1, 2, 'od-003', 'Lechon Sisig (1 kg)', 400.00, 1, 'Regular', '[]', 400.00, 0),
(2, 3, 'od-001', 'Lechon Paksiw (1 kg)', 350.00, 1, 'Regular', '[]', 350.00, 0),
(3, 4, 'od-003', 'Lechon Sisig (1 kg)', 400.00, 1, 'Regular', '[]', 400.00, 0),
(4, 5, 'od-003', 'Lechon Sisig (1 kg)', 400.00, 1, 'Regular', '[]', 400.00, 0),
(5, 6, 'od-003', 'Lechon Sisig (1 kg)', 400.00, 1, 'Regular', '[]', 400.00, 0),
(6, 7, 'od-003', 'Lechon Sisig (1 kg)', 400.00, 1, 'Regular', '[]', 400.00, 0),
(7, 8, 'od-001', 'Lechon Paksiw (1 kg)', 350.00, 1, 'Regular', '[]', 350.00, 0),
(8, 9, 'unknown-696a098016cc', 'HOUSE BIBIMBAP', 600.00, 1, 'Regular', '[]', 600.00, 0),
(9, 9, 'od-003', 'Lechon Sisig (1 kg)', 400.00, 4, 'Regular', '[]', 1600.00, 0),
(10, 9, 'lp-002', 'Quarter Lechon (2-3 kg)', 1100.00, 1, 'Regular', '[]', 1100.00, 0),
(11, 9, 'sd-003', 'Atchara (500g)', 120.00, 1, 'Regular', '[]', 120.00, 0),
(12, 9, 'sd-002', 'Plain Rice (1 kg)', 100.00, 1, 'Regular', '[]', 100.00, 0),
(13, 10, 'unknown-696a09972d73', 'HOUSE BIBIMBAP', 600.00, 1, 'Regular', '[]', 600.00, 0),
(14, 10, 'od-003', 'Lechon Sisig (1 kg)', 400.00, 4, 'Regular', '[]', 1600.00, 0),
(15, 10, 'lp-002', 'Quarter Lechon (2-3 kg)', 1100.00, 1, 'Regular', '[]', 1100.00, 0),
(16, 10, 'sd-003', 'Atchara (500g)', 120.00, 1, 'Regular', '[]', 120.00, 0),
(17, 10, 'sd-002', 'Plain Rice (1 kg)', 100.00, 1, 'Regular', '[]', 100.00, 0),
(18, 11, 'unknown-696a0adc8d59', 'HOUSE BIBIMBAP', 600.00, 1, 'Regular', '[]', 600.00, 0),
(19, 11, 'od-003', 'Lechon Sisig (1 kg)', 400.00, 4, 'Regular', '[]', 1600.00, 0),
(20, 11, 'lp-002', 'Quarter Lechon (2-3 kg)', 1100.00, 1, 'Regular', '[]', 1100.00, 0),
(21, 11, 'sd-003', 'Atchara (500g)', 120.00, 1, 'Regular', '[]', 120.00, 0),
(22, 11, 'sd-002', 'Plain Rice (1 kg)', 100.00, 1, 'Regular', '[]', 100.00, 0),
(23, 13, 'unknown-696a0ae433ab', 'HOUSE BIBIMBAP', 600.00, 1, 'Regular', '[]', 600.00, 0),
(24, 13, 'od-003', 'Lechon Sisig (1 kg)', 400.00, 4, 'Regular', '[]', 1600.00, 0),
(25, 13, 'lp-002', 'Quarter Lechon (2-3 kg)', 1100.00, 1, 'Regular', '[]', 1100.00, 0),
(26, 13, 'sd-003', 'Atchara (500g)', 120.00, 1, 'Regular', '[]', 120.00, 0),
(27, 13, 'sd-002', 'Plain Rice (1 kg)', 100.00, 1, 'Regular', '[]', 100.00, 0),
(28, 14, 'unknown-696a0b374e1e', 'HOUSE BIBIMBAP', 600.00, 1, 'Regular', '[]', 600.00, 0),
(29, 14, 'od-003', 'Lechon Sisig (1 kg)', 400.00, 4, 'Regular', '[]', 1600.00, 0),
(30, 14, 'lp-002', 'Quarter Lechon (2-3 kg)', 1100.00, 1, 'Regular', '[]', 1100.00, 0),
(31, 14, 'sd-003', 'Atchara (500g)', 120.00, 1, 'Regular', '[]', 120.00, 0),
(32, 14, 'sd-002', 'Plain Rice (1 kg)', 100.00, 1, 'Regular', '[]', 100.00, 0),
(33, 15, 'unknown-696a0b7cb2b8', 'HOUSE BIBIMBAP', 600.00, 1, 'Regular', '[]', 600.00, 0),
(34, 15, 'od-003', 'Lechon Sisig (1 kg)', 400.00, 4, 'Regular', '[]', 1600.00, 0),
(35, 15, 'lp-002', 'Quarter Lechon (2-3 kg)', 1100.00, 1, 'Regular', '[]', 1100.00, 0),
(36, 15, 'sd-003', 'Atchara (500g)', 120.00, 1, 'Regular', '[]', 120.00, 0),
(37, 15, 'sd-002', 'Plain Rice (1 kg)', 100.00, 1, 'Regular', '[]', 100.00, 0),
(38, 16, 'unknown-696a0b83367e', 'HOUSE BIBIMBAP', 600.00, 1, 'Regular', '[]', 600.00, 0),
(39, 16, 'od-003', 'Lechon Sisig (1 kg)', 400.00, 4, 'Regular', '[]', 1600.00, 0),
(40, 16, 'lp-002', 'Quarter Lechon (2-3 kg)', 1100.00, 1, 'Regular', '[]', 1100.00, 0),
(41, 16, 'sd-003', 'Atchara (500g)', 120.00, 1, 'Regular', '[]', 120.00, 0),
(42, 16, 'sd-002', 'Plain Rice (1 kg)', 100.00, 1, 'Regular', '[]', 100.00, 0),
(43, 17, 'unknown-696a0bdba254', 'HOUSE BIBIMBAP', 600.00, 1, 'Regular', '[]', 600.00, 0),
(44, 17, 'od-003', 'Lechon Sisig (1 kg)', 400.00, 4, 'Regular', '[]', 1600.00, 0),
(45, 17, 'lp-002', 'Quarter Lechon (2-3 kg)', 1100.00, 1, 'Regular', '[]', 1100.00, 0),
(46, 17, 'sd-003', 'Atchara (500g)', 120.00, 1, 'Regular', '[]', 120.00, 0),
(47, 17, 'sd-002', 'Plain Rice (1 kg)', 100.00, 1, 'Regular', '[]', 100.00, 0),
(48, 18, 'unknown-696a0e7a12d4', 'HOUSE BIBIMBAP', 600.00, 1, 'Regular', '[]', 600.00, 0),
(49, 18, 'od-003', 'Lechon Sisig (1 kg)', 400.00, 4, 'Regular', '[]', 1600.00, 0),
(50, 18, 'lp-002', 'Quarter Lechon (2-3 kg)', 1100.00, 1, 'Regular', '[]', 1100.00, 0),
(51, 18, 'sd-003', 'Atchara (500g)', 120.00, 1, 'Regular', '[]', 120.00, 0),
(52, 18, 'sd-002', 'Plain Rice (1 kg)', 100.00, 1, 'Regular', '[]', 100.00, 0),
(53, 19, 'unknown-696a0f146f25', 'HOUSE BIBIMBAP', 600.00, 1, 'Regular', '[]', 600.00, 0),
(54, 19, 'od-003', 'Lechon Sisig (1 kg)', 400.00, 4, 'Regular', '[]', 1600.00, 0),
(55, 19, 'lp-002', 'Quarter Lechon (2-3 kg)', 1100.00, 1, 'Regular', '[]', 1100.00, 0),
(56, 19, 'sd-003', 'Atchara (500g)', 120.00, 1, 'Regular', '[]', 120.00, 0),
(57, 19, 'sd-002', 'Plain Rice (1 kg)', 100.00, 1, 'Regular', '[]', 100.00, 0),
(58, 21, 'unknown-696a0f2c9928', 'HOUSE BIBIMBAP', 600.00, 1, 'Regular', '[]', 600.00, 0),
(59, 21, 'od-003', 'Lechon Sisig (1 kg)', 400.00, 4, 'Regular', '[]', 1600.00, 0),
(60, 21, 'lp-002', 'Quarter Lechon (2-3 kg)', 1100.00, 1, 'Regular', '[]', 1100.00, 0),
(61, 21, 'sd-003', 'Atchara (500g)', 120.00, 1, 'Regular', '[]', 120.00, 0),
(62, 21, 'sd-002', 'Plain Rice (1 kg)', 100.00, 1, 'Regular', '[]', 100.00, 0),
(63, 22, 'unknown-696a0f4e35ac', 'HOUSE BIBIMBAP', 600.00, 1, 'Regular', '[]', 600.00, 0),
(64, 22, 'od-003', 'Lechon Sisig (1 kg)', 400.00, 4, 'Regular', '[]', 1600.00, 0),
(65, 22, 'lp-002', 'Quarter Lechon (2-3 kg)', 1100.00, 1, 'Regular', '[]', 1100.00, 0),
(66, 22, 'sd-003', 'Atchara (500g)', 120.00, 1, 'Regular', '[]', 120.00, 0),
(67, 22, 'sd-002', 'Plain Rice (1 kg)', 100.00, 1, 'Regular', '[]', 100.00, 0),
(68, 23, 'unknown-696a0f7b8ed8', 'HOUSE BIBIMBAP', 600.00, 1, 'Regular', '[]', 600.00, 0),
(69, 23, 'od-003', 'Lechon Sisig (1 kg)', 400.00, 4, 'Regular', '[]', 1600.00, 0),
(70, 23, 'lp-002', 'Quarter Lechon (2-3 kg)', 1100.00, 1, 'Regular', '[]', 1100.00, 0),
(71, 23, 'sd-003', 'Atchara (500g)', 120.00, 1, 'Regular', '[]', 120.00, 0),
(72, 23, 'sd-002', 'Plain Rice (1 kg)', 100.00, 1, 'Regular', '[]', 100.00, 0),
(73, 24, 'unknown-696a0fac3e4a', 'HOUSE BIBIMBAP', 600.00, 1, 'Regular', '[]', 600.00, 0),
(74, 24, 'od-003', 'Lechon Sisig (1 kg)', 400.00, 4, 'Regular', '[]', 1600.00, 0),
(75, 24, 'lp-002', 'Quarter Lechon (2-3 kg)', 1100.00, 1, 'Regular', '[]', 1100.00, 0),
(76, 24, 'sd-003', 'Atchara (500g)', 120.00, 1, 'Regular', '[]', 120.00, 0),
(77, 24, 'sd-002', 'Plain Rice (1 kg)', 100.00, 1, 'Regular', '[]', 100.00, 0),
(78, 25, 'unknown-696a11434cb0', 'HOUSE BIBIMBAP', 600.00, 1, 'Regular', '[]', 600.00, 0),
(79, 25, 'od-003', 'Lechon Sisig (1 kg)', 400.00, 4, 'Regular', '[]', 1600.00, 0),
(80, 25, 'lp-002', 'Quarter Lechon (2-3 kg)', 1100.00, 1, 'Regular', '[]', 1100.00, 0),
(81, 25, 'sd-003', 'Atchara (500g)', 120.00, 1, 'Regular', '[]', 120.00, 0),
(82, 25, 'sd-002', 'Plain Rice (1 kg)', 100.00, 1, 'Regular', '[]', 100.00, 0),
(83, 26, 'od-003', 'Lechon Sisig (1 kg)', 400.00, 1, 'Regular', '[]', 400.00, 0),
(84, 27, 'lp-002', 'Quarter Lechon (2-3 kg)', 1100.00, 1, 'Regular', '[]', 1100.00, 0),
(85, 27, 'od-003', 'Lechon Sisig (1 kg)', 400.00, 1, 'Regular', '[]', 400.00, 0),
(86, 28, 'od-003', 'Lechon Sisig (1 kg)', 400.00, 1, 'Regular', '[]', 400.00, 0),
(87, 29, 'unknown-6972630c5e4f', 'ely kain tae', 1.00, 1, 'Regular', '[]', 1.00, 0),
(88, 30, 'od-002', 'Dinuguan (1 kg)', 300.00, 1, 'Regular', '[]', 300.00, 0),
(89, 30, 'od-001', 'Lechon Paksiw (1 kg)', 350.00, 1, 'Regular', '[]', 350.00, 0),
(90, 31, 'od-003', 'Lechon Sisig (1 kg)', 400.00, 1, 'Regular', '[]', 400.00, 0),
(91, 32, 'od-001', 'Lechon Paksiw (1 kg)', 350.00, 12, 'Regular', '[]', 4200.00, 0),
(92, 33, 'od-001', 'Lechon Paksiw (1 kg)', 350.00, 1, 'Regular', '[]', 350.00, 0),
(93, 34, 'prod-7f209e', 'Lechong Kawali', 200.00, 1, 'Regular', '[]', 200.00, 0),
(94, 35, 'prod-7f209e', 'Lechong Kawali', 200.00, 1, 'Regular', '[]', 200.00, 0),
(95, 36, 'od-002', 'Dinuguan (1 kg)', 300.00, 1, 'Regular', '[]', 300.00, 0),
(96, 37, 'unknown-698a1ffbde11', 'ely kain tae', 1.00, 1, 'Regular', '[]', 1.00, 0),
(97, 38, 'wl-002', 'Boneless Whole Lechon', 3800.00, 1, 'Regular', '[]', 3800.00, 0),
(98, 39, 'wl-002', 'Boneless Whole Lechon', 3800.00, 1, 'Regular', '[]', 3800.00, 0),
(99, 40, 'wl-001', 'Whole Lechon (10-12 kg)', 3500.00, 1, 'Regular', '[]', 3500.00, 0),
(100, 41, 'wl-001', 'Whole Lechon (10-12 kg)', 3500.00, 1, 'Regular', '[]', 3500.00, 0),
(101, 44, 'wl-001', 'Whole Lechon (10-12 kg)', 3500.00, 1, 'Regular', '[]', 3500.00, 0),
(102, 45, 'od-002', 'Dinuguan (1 kg)', 300.00, 1, 'Regular', '[]', 300.00, 0),
(103, 46, 'od-002', 'Dinuguan (1 kg)', 300.00, 2, 'Regular', '[]', 600.00, 0),
(104, 47, 'od-002', 'Dinuguan (1 kg)', 300.00, 1, 'Regular', '[]', 300.00, 0),
(105, 48, 'od-002', 'Dinuguan (1 kg)', 300.00, 3, 'Regular', '[]', 900.00, 0),
(106, 49, 'od-002', 'Dinuguan (1 kg)', 300.00, 3, 'Regular', '[]', 900.00, 0),
(107, 50, 'wl-001', 'Whole Lechon (10-12 kg)', 3500.00, 1, 'Regular', '[]', 3500.00, 0),
(108, 51, 'wl-001', 'Whole Lechon (10-12 kg)', 3500.00, 1, 'Regular', '[]', 3500.00, 0),
(109, 52, 'od-002', 'Dinuguan (1 kg)', 300.00, 3, 'Regular', '[]', 900.00, 0),
(110, 53, 'od-002', 'Dinuguan (1 kg)', 300.00, 3, 'Regular', '[]', 900.00, 0),
(111, 54, 'od-002', 'Dinuguan (1 kg)', 300.00, 1, 'Regular', '[]', 300.00, 0),
(112, 55, 'od-002', 'Dinuguan (1 kg)', 300.00, 1, 'Regular', '[]', 300.00, 0),
(113, 58, 'od-002', 'Dinuguan (1 kg)', 300.00, 1, 'Regular', '[]', 300.00, 0),
(114, 60, 'od-002', 'Dinuguan (1 kg)', 300.00, 1, 'Regular', '[]', 300.00, 0),
(115, 61, 'od-002', 'Dinuguan (1 kg)', 300.00, 3, 'Regular', '[]', 900.00, 0),
(116, 62, 'od-002', 'Dinuguan (1 kg)', 300.00, 1, 'Regular', '[]', 300.00, 0),
(117, 63, 'od-002', 'Dinuguan (1 kg)', 300.00, 6, 'Regular', '[]', 1800.00, 0),
(118, 64, 'od-002', 'Dinuguan (1 kg)', 300.00, 1, 'Regular', '[]', 300.00, 0),
(119, 65, 'od-002', 'Dinuguan (1 kg)', 300.00, 2, 'Regular', '[]', 600.00, 0),
(120, 66, 'od-002', 'Dinuguan (1 kg)', 300.00, 1, 'Regular', '[]', 300.00, 0),
(121, 67, 'od-002', 'Dinuguan (1 kg)', 300.00, 2, 'Regular', '[]', 600.00, 0),
(122, 68, 'od-002', 'Dinuguan (1 kg)', 300.00, 4, 'Regular', '[]', 1200.00, 0),
(123, 69, 'od-002', 'Dinuguan (1 kg)', 300.00, 4, 'Regular', '[]', 1200.00, 0),
(124, 70, 'sd-003', 'Atchara (500g)', 120.00, 1, 'Regular', '[]', 120.00, 0),
(125, 71, 'od-002', 'Dinuguan (1 kg)', 300.00, 1, 'Regular', '[]', 300.00, 0),
(126, 72, 'unknown-699474003bba', 'ely kain tae', 120.00, 15, 'Regular', '[]', 1800.00, 0),
(127, 73, 'wl-002', 'Boneless Whole Lechon', 3800.00, 3, 'Regular', '[]', 11400.00, 0),
(128, 74, 'sd-003', 'Atchara (500g)', 120.00, 19, 'Regular', '[]', 2280.00, 0),
(129, 75, 'od-001', 'Lechon Paksiw (1 kg)', 350.00, 1, 'Regular', '[]', 350.00, 0),
(130, 76, 'od-001', 'Lechon Paksiw (1 kg)', 350.00, 3, 'Regular', '[]', 1050.00, 0),
(131, 77, 'wl-001', 'Whole Lechon (10-12 kg)', 3500.00, 4, 'Regular', '[]', 14000.00, 1),
(132, 78, 'od-002', 'Dinuguan (1 kg)', 300.00, 1, 'Regular', '[]', 300.00, 0),
(133, 79, 'sd-003', 'Atchara (500g)', 120.00, 4, 'Regular', '[]', 480.00, 1),
(134, 80, 'sd-003', 'Atchara (500g)', 120.00, 2, 'Regular', '[]', 240.00, 0),
(135, 81, 'sd-003', 'Atchara (500g)', 120.00, 1, 'Regular', '[]', 120.00, 1),
(136, 82, 'sd-003', 'Atchara (500g)', 120.00, 1, 'Regular', '[]', 120.00, 0),
(137, 82, 'wl-002', 'Boneless Whole Lechon', 3800.00, 1, 'Regular', '[]', 3800.00, 0),
(138, 83, 'sd-003', 'Atchara (500g)', 120.00, 1, 'Regular', '[]', 120.00, 0),
(139, 83, 'wl-002', 'Boneless Whole Lechon', 3800.00, 1, 'Regular', '[]', 3800.00, 0),
(140, 84, 'sd-003', 'Atchara (500g)', 120.00, 1, 'Regular', '[]', 120.00, 0),
(141, 84, 'wl-002', 'Boneless Whole Lechon', 3800.00, 1, 'Regular', '[]', 3800.00, 0),
(142, 85, 'sd-003', 'Atchara (500g)', 120.00, 5, 'Regular', '[]', 600.00, 1),
(143, 86, 'prod-1b8198', 'asd', 123123.00, 3, 'Regular', '[]', 369369.00, 0),
(144, 87, 'prod-1b8198', 'asd', 123123.00, 1, 'Regular', '[]', 123123.00, 0),
(145, 88, 'prod-1b8198', 'asd', 123123.00, 1, 'Regular', '[]', 123123.00, 0),
(146, 89, 'prod-1b8198', 'asd', 123123.00, 1, 'Regular', '[]', 123123.00, 0),
(147, 90, 'wl-002', 'Boneless Whole Lechon', 3800.00, 1, 'Regular', '[]', 3800.00, 0),
(148, 91, 'wl-002', 'Boneless Whole Lechon', 3800.00, 3, 'Regular', '[]', 11400.00, 0),
(149, 92, 'wl-002', 'Boneless Whole Lechon', 3800.00, 1, 'Regular', '[]', 3800.00, 0),
(150, 93, 'wl-002', 'Boneless Whole Lechon', 3800.00, 1, 'Regular', '[]', 3800.00, 0),
(151, 94, 'lp-001', 'Half Lechon (5-6 kg)', 1900.00, 1, 'Regular', '[]', 1900.00, 0),
(152, 95, 'lp-001', 'Half Lechon (5-6 kg)', 1900.00, 2, 'Regular', '[]', 3800.00, 0),
(153, 96, 'lp-001', 'Half Lechon (5-6 kg)', 1900.00, 1, 'Regular', '[]', 1900.00, 0),
(154, 97, 'lp-001', 'Half Lechon (5-6 kg)', 1900.00, 1, 'Regular', '[]', 1900.00, 0),
(155, 98, 'lp-001', 'Half Lechon (5-6 kg)', 1900.00, 3, 'Regular', '[]', 5700.00, 0),
(156, 99, 'sd-003', 'Atchara (500g)', 120.00, 1, 'Regular', '[]', 120.00, 1),
(157, 100, 'sd-003', 'Atchara', 120.00, 1, 'Regular', '[]', 120.00, 0),
(158, 101, 'sd-003', 'Atchara', 120.00, 1, 'Regular', '[]', 120.00, 0),
(159, 102, 'sd-003', 'Atchara', 120.00, 1, 'Regular', '[]', 120.00, 1),
(160, 103, 'sd-003', 'Atchara', 120.00, 1, 'Regular', '[]', 120.00, 0),
(161, 104, 'prod-1386b2', 'Cochinillo', 10900.00, 1, 'Regular', '[]', 10900.00, 1),
(162, 105, 'prod-1386b2', 'Cochinillo', 10900.00, 1, 'Regular', '[]', 10900.00, 0),
(163, 106, 'prod-1386b2', 'Cochinillo', 10900.00, 1, 'Regular', '[]', 10900.00, 1),
(164, 107, 'prod-1386b2', 'Cochinillo', 10900.00, 1, 'Regular', '[]', 10900.00, 1),
(165, 108, 'prod-1386b2', 'Cochinillo', 10900.00, 1, 'Regular', '[]', 10900.00, 0),
(166, 109, 'prod-1386b2', 'Cochinillo', 10900.00, 1, 'Regular', '[]', 10900.00, 0),
(167, 110, 'lp-003', 'Lechon Belly (1kg)', 650.00, 1, 'Regular', '[]', 650.00, 0),
(168, 111, 'lp-003', 'Lechon Belly (1kg)', 650.00, 1, 'Regular', '[]', 650.00, 0);

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `payment_type` enum('downpayment','full','balance') DEFAULT 'full',
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `checkout_session_id` varchar(100) DEFAULT NULL,
  `status` enum('pending','processing','paid','failed','cancelled') DEFAULT 'pending',
  `paymongo_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`paymongo_data`)),
  `paid_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `order_id`, `payment_type`, `amount`, `payment_method`, `transaction_id`, `checkout_session_id`, `status`, `paymongo_data`, `paid_at`, `created_at`) VALUES
(1, 9, 'downpayment', 1101.00, 'gcash', NULL, NULL, 'pending', NULL, NULL, '2026-01-16 09:48:48'),
(2, 10, 'downpayment', 1101.00, 'gcash', NULL, NULL, 'pending', NULL, NULL, '2026-01-16 09:49:11'),
(3, 11, 'downpayment', 1101.00, 'gcash', NULL, NULL, 'pending', NULL, NULL, '2026-01-16 09:54:36'),
(4, 13, 'downpayment', 1101.00, 'gcash', NULL, NULL, 'pending', NULL, NULL, '2026-01-16 09:54:44'),
(5, 14, 'downpayment', 1101.00, 'gcash', NULL, NULL, 'pending', NULL, NULL, '2026-01-16 09:56:07'),
(6, 15, 'downpayment', 1101.00, 'gcash', NULL, NULL, 'pending', NULL, NULL, '2026-01-16 09:57:16'),
(7, 16, 'downpayment', 1101.00, 'gcash', NULL, NULL, 'pending', NULL, NULL, '2026-01-16 09:57:23'),
(8, 17, 'downpayment', 1101.00, 'gcash', NULL, NULL, 'pending', NULL, NULL, '2026-01-16 09:58:51'),
(9, 18, 'downpayment', 1101.00, 'gcash', NULL, NULL, 'pending', NULL, NULL, '2026-01-16 10:10:02'),
(10, 19, 'downpayment', 1101.00, 'gcash', NULL, NULL, 'pending', NULL, NULL, '2026-01-16 10:12:36'),
(11, 21, 'downpayment', 1101.00, 'gcash', NULL, NULL, 'pending', NULL, NULL, '2026-01-16 10:13:00'),
(12, 22, 'downpayment', 1101.00, 'gcash', NULL, NULL, 'pending', NULL, NULL, '2026-01-16 10:13:34'),
(13, 23, 'downpayment', 1101.00, 'gcash', NULL, NULL, 'pending', NULL, NULL, '2026-01-16 10:14:19'),
(14, 24, 'downpayment', 1101.00, 'gcash', NULL, NULL, 'pending', NULL, NULL, '2026-01-16 10:15:08'),
(15, 25, 'downpayment', 1101.00, 'gcash', NULL, NULL, 'pending', NULL, NULL, '2026-01-16 10:21:55'),
(16, 26, 'full', 550.00, 'paymongo', 'cs_Zr28vLAUFgDmRaz588aehSvR', 'cs_Zr28vLAUFgDmRaz588aehSvR', 'paid', NULL, '2026-01-22 07:14:26', '2026-01-22 07:14:06'),
(17, 27, 'full', 1650.00, 'paymongo', 'cs_Hg22t2i2HKNr1aHogZiD128f', 'cs_Hg22t2i2HKNr1aHogZiD128f', 'paid', NULL, '2026-01-22 15:35:47', '2026-01-22 15:35:26'),
(18, 28, 'full', 400.00, 'paymongo', NULL, 'cs_PFkpB7X9sVZXMqe57HmXr6qy', 'cancelled', NULL, NULL, '2026-01-22 15:58:43'),
(19, 29, 'full', 1.00, 'paymongo', 'cs_MU3AAasH9xDUUSkA9wsDmAEU', 'cs_MU3AAasH9xDUUSkA9wsDmAEU', 'paid', NULL, '2026-01-22 17:49:22', '2026-01-22 17:49:00'),
(20, 30, 'full', 650.00, 'paymongo', 'cs_dqjqMxyb6t5Gwstn26pBLbS4', 'cs_dqjqMxyb6t5Gwstn26pBLbS4', 'paid', NULL, '2026-01-23 07:04:18', '2026-01-23 07:03:47'),
(21, 31, 'full', 550.00, 'paymongo', 'cs_5PY2BZyYvFyyJVVCwe7b5DEs', 'cs_5PY2BZyYvFyyJVVCwe7b5DEs', 'paid', NULL, '2026-01-27 16:24:06', '2026-01-27 16:23:46'),
(22, 32, 'full', 4350.00, 'paymongo', 'cs_FnQW1pDov9798rb8smBMzKsz', 'cs_FnQW1pDov9798rb8smBMzKsz', 'paid', NULL, '2026-01-28 07:10:37', '2026-01-28 07:10:17'),
(23, 33, 'full', 350.00, 'paymongo', 'cs_1jSEWBHV3YqphbXxfKuUPLsY', 'cs_1jSEWBHV3YqphbXxfKuUPLsY', 'paid', NULL, '2026-01-29 08:18:42', '2026-01-29 08:18:29'),
(24, 34, 'full', 200.00, 'paymongo', NULL, 'cs_41af48b0ef979c7ecac14637', 'pending', NULL, NULL, '2026-02-09 17:32:39'),
(25, 35, 'full', 350.00, 'paymongo', NULL, 'cs_fb94a88d8339cfe14a09db1f', 'pending', NULL, NULL, '2026-02-09 17:33:18'),
(26, 36, 'full', 450.00, 'paymongo', NULL, 'cs_ca977eb6c3af15843d672912', 'pending', NULL, NULL, '2026-02-09 17:34:14'),
(27, 37, 'full', 151.00, 'paymongo', NULL, 'cs_456ec06b474d208316a26a11', 'pending', NULL, NULL, '2026-02-09 17:57:15'),
(28, 38, 'full', 3950.00, 'paymongo', NULL, 'cs_b6877a86278c09680f64e015', 'pending', NULL, NULL, '2026-02-16 15:49:38'),
(29, 39, 'full', 3950.00, 'paymongo', 'cs_7f0a7e7f6e547a9971fa6e7a', 'cs_7f0a7e7f6e547a9971fa6e7a', 'paid', NULL, '2026-02-16 15:52:27', '2026-02-16 15:51:02'),
(30, 40, 'full', 3650.00, 'paymongo', 'cs_46703a098a70e14119fadea2', 'cs_46703a098a70e14119fadea2', 'paid', NULL, '2026-02-17 10:26:20', '2026-02-17 10:26:03'),
(31, 41, 'full', 3500.00, 'paymongo', NULL, NULL, 'pending', NULL, NULL, '2026-02-17 10:32:04'),
(32, 44, 'full', 3650.00, 'paymongo', 'cs_ecb122b90e9f874680ccc62a', 'cs_ecb122b90e9f874680ccc62a', 'paid', NULL, '2026-02-17 10:32:36', '2026-02-17 10:32:23'),
(33, 45, 'full', 300.00, 'paymongo', 'cs_90f22e88b36275664d4a496e', 'cs_90f22e88b36275664d4a496e', 'paid', NULL, '2026-02-17 10:34:05', '2026-02-17 10:33:52'),
(34, 46, 'downpayment', 225.00, 'paymongo', 'cs_61bec8cffa12fda69d6373b9', 'cs_61bec8cffa12fda69d6373b9', 'paid', NULL, '2026-02-17 10:44:03', '2026-02-17 10:43:45'),
(35, 47, 'full', 300.00, 'paymongo', 'cs_003db62d76161f58005e0e81', 'cs_003db62d76161f58005e0e81', 'paid', NULL, '2026-02-17 10:52:24', '2026-02-17 10:51:54'),
(36, 48, 'full', 900.00, 'paymongo', 'cs_506c1dfa053dc511e4195a7a', 'cs_506c1dfa053dc511e4195a7a', 'paid', NULL, '2026-02-17 11:02:54', '2026-02-17 11:02:36'),
(37, 49, 'full', 900.00, 'paymongo', 'cs_ae2b54d7628273d3d65a5171', 'cs_ae2b54d7628273d3d65a5171', 'paid', NULL, '2026-02-17 11:07:18', '2026-02-17 11:06:59'),
(38, 50, 'full', 3500.00, 'paymongo', 'cs_9001e679849e590c6ff2d6bd', 'cs_9001e679849e590c6ff2d6bd', 'paid', NULL, '2026-02-17 11:21:08', '2026-02-17 11:20:54'),
(39, 51, 'full', 3500.00, 'paymongo', 'cs_ab17e60403cc48d9f875c8f7', 'cs_ab17e60403cc48d9f875c8f7', 'paid', NULL, '2026-02-17 11:28:06', '2026-02-17 11:27:46'),
(40, 52, 'full', 1050.00, 'paymongo', 'cs_288ae27f8f4b8e1d1fa01237', 'cs_288ae27f8f4b8e1d1fa01237', 'paid', NULL, '2026-02-17 12:35:31', '2026-02-17 12:35:10'),
(41, 53, 'full', 900.00, 'paymongo', 'cs_41d20c97ff3b526a9e0f86bb', 'cs_41d20c97ff3b526a9e0f86bb', 'paid', NULL, '2026-02-17 12:41:30', '2026-02-17 12:41:17'),
(42, 54, 'full', 300.00, 'paymongo', NULL, NULL, 'pending', NULL, NULL, '2026-02-17 12:46:21'),
(43, 55, 'full', 300.00, 'paymongo', NULL, NULL, 'pending', NULL, NULL, '2026-02-17 12:46:25'),
(44, 58, 'full', 300.00, 'paymongo', NULL, NULL, 'pending', NULL, NULL, '2026-02-17 12:46:41'),
(45, 60, 'full', 450.00, 'paymongo', 'cs_25e3d72ca7ee253b438a3f2e', 'cs_25e3d72ca7ee253b438a3f2e', 'paid', NULL, '2026-02-17 12:47:51', '2026-02-17 12:47:35'),
(46, 61, 'full', 900.00, 'paymongo', 'cs_53d9b476e8a4abcfd632786a', 'cs_53d9b476e8a4abcfd632786a', 'paid', NULL, '2026-02-17 12:59:11', '2026-02-17 12:58:57'),
(47, 62, 'full', 300.00, 'paymongo', 'cs_fdcc7e691ca995406c179f22', 'cs_fdcc7e691ca995406c179f22', 'paid', NULL, '2026-02-17 13:01:30', '2026-02-17 13:01:15'),
(48, 63, 'full', 1800.00, 'paymongo', 'cs_ef241fa9aa075b2358635519', 'cs_ef241fa9aa075b2358635519', 'paid', NULL, '2026-02-17 13:02:23', '2026-02-17 13:02:09'),
(49, 64, 'full', 450.00, 'paymongo', 'cs_7cb9413f8932bbfab110f201', 'cs_7cb9413f8932bbfab110f201', 'paid', NULL, '2026-02-17 13:04:15', '2026-02-17 13:03:49'),
(50, 65, 'full', 600.00, 'paymongo', 'cs_1b76f0ccc85c7296feab61c4', 'cs_1b76f0ccc85c7296feab61c4', 'paid', NULL, '2026-02-17 13:14:26', '2026-02-17 13:14:08'),
(51, 66, 'full', 450.00, 'paymongo', 'cs_89aca8367e7623ac1bc16e47', 'cs_89aca8367e7623ac1bc16e47', 'paid', NULL, '2026-02-17 13:30:59', '2026-02-17 13:30:44'),
(52, 67, 'full', 600.00, 'paymongo', 'cs_8cc87ba6b357786be8cbe443', 'cs_8cc87ba6b357786be8cbe443', 'paid', NULL, '2026-02-17 13:33:57', '2026-02-17 13:33:42'),
(53, 68, 'full', 1200.00, 'paymongo', NULL, NULL, 'pending', NULL, NULL, '2026-02-17 13:34:43'),
(54, 69, 'full', 1200.00, 'paymongo', 'cs_7f841eb2d00b896c382c455f', 'cs_7f841eb2d00b896c382c455f', 'paid', NULL, '2026-02-17 13:35:54', '2026-02-17 13:35:25'),
(55, 70, 'full', 120.00, 'paymongo', 'cs_6f4314a835e6fa06c66202be', 'cs_6f4314a835e6fa06c66202be', 'paid', NULL, '2026-02-17 13:39:56', '2026-02-17 13:39:41'),
(56, 71, 'full', 300.00, 'paymongo', 'cs_6fda9da3934a113ab7eba0ac', 'cs_6fda9da3934a113ab7eba0ac', 'paid', NULL, '2026-02-17 13:54:22', '2026-02-17 13:54:02'),
(57, 72, 'full', 1800.00, 'paymongo', 'cs_3ea1ea3215b8f9bc14469ec5', 'cs_3ea1ea3215b8f9bc14469ec5', 'paid', NULL, '2026-02-17 13:58:38', '2026-02-17 13:58:24'),
(58, 73, 'full', 11400.00, 'paymongo', 'cs_17c8ca878708485745663771', 'cs_17c8ca878708485745663771', 'paid', NULL, '2026-02-17 13:59:37', '2026-02-17 13:59:19'),
(59, 74, 'full', 2280.00, 'paymongo', 'cs_8811548d3eb8a694520d73dc', 'cs_8811548d3eb8a694520d73dc', 'paid', NULL, '2026-02-17 14:00:35', '2026-02-17 14:00:20'),
(60, 75, 'full', 350.00, 'paymongo', 'cs_74ee4f58c1f5cdb94166e01d', 'cs_74ee4f58c1f5cdb94166e01d', 'paid', NULL, '2026-02-17 14:42:10', '2026-02-17 14:41:07'),
(61, 76, 'full', 1050.00, 'paymongo', 'cs_4e2f7bc2b8a00205bc519b02', 'cs_4e2f7bc2b8a00205bc519b02', 'paid', NULL, '2026-02-17 14:43:07', '2026-02-17 14:42:45'),
(62, 77, 'full', 14000.00, 'paymongo', 'cs_bf9f4e6cde7676cf4163f550', 'cs_bf9f4e6cde7676cf4163f550', 'paid', NULL, '2026-02-17 14:57:29', '2026-02-17 14:57:15'),
(63, 78, 'full', 300.00, 'paymongo', 'cs_26c7ee90d4e62d8a0c388655', 'cs_26c7ee90d4e62d8a0c388655', 'paid', NULL, '2026-02-17 15:28:34', '2026-02-17 15:28:15'),
(64, 79, 'full', 480.00, 'paymongo', 'cs_02dceec3e292a9ca280f2336', 'cs_02dceec3e292a9ca280f2336', 'paid', NULL, '2026-02-24 12:18:52', '2026-02-24 12:18:38'),
(65, 80, 'full', 390.00, 'paymongo', 'cs_52c3c91e3015b5980423396b', 'cs_52c3c91e3015b5980423396b', 'paid', NULL, '2026-02-24 12:30:23', '2026-02-24 12:30:01'),
(66, 81, 'full', 120.00, 'paymongo', 'cs_82673a56e76546b2d996e5f8', 'cs_82673a56e76546b2d996e5f8', 'paid', NULL, '2026-02-24 12:31:18', '2026-02-24 12:31:05'),
(67, 82, 'full', 3920.00, 'paymongo', 'cs_28efc4f0c6ce63950f0e4a3b', 'cs_28efc4f0c6ce63950f0e4a3b', 'paid', NULL, '2026-02-24 13:29:14', '2026-02-24 13:29:01'),
(68, 83, 'full', 3920.00, 'paymongo', 'cs_dec876c198dcb43cad516b26', 'cs_dec876c198dcb43cad516b26', 'paid', NULL, '2026-02-24 13:48:11', '2026-02-24 13:47:56'),
(69, 84, 'full', 3920.00, 'paymongo', 'cs_d27f63e0b8d5eba642e811ca', 'cs_d27f63e0b8d5eba642e811ca', 'paid', NULL, '2026-02-24 14:08:09', '2026-02-24 14:07:49'),
(70, 88, 'full', 123123.00, 'paymongo', 'cs_a01440d2bca77123c6c0e824', 'cs_a01440d2bca77123c6c0e824', 'paid', NULL, '2026-03-13 02:51:35', '2026-03-13 02:51:06'),
(71, 89, 'full', 123123.00, 'paymongo', 'cs_64c58f9c2dfbe822c3781ffd', 'cs_64c58f9c2dfbe822c3781ffd', 'paid', NULL, '2026-03-13 03:32:06', '2026-03-13 03:31:43'),
(72, 90, 'full', 3800.00, 'paymongo', 'cs_962c63c00cff7e448740138e', 'cs_962c63c00cff7e448740138e', 'paid', NULL, '2026-03-16 05:46:47', '2026-03-16 05:46:29'),
(73, 91, 'full', 11400.00, 'paymongo', NULL, NULL, 'pending', NULL, NULL, '2026-03-16 06:12:01'),
(74, 92, 'full', 3800.00, 'paymongo', 'cs_9571dfa06372a8c995177279', 'cs_9571dfa06372a8c995177279', 'paid', NULL, '2026-03-16 06:12:42', '2026-03-16 06:12:25'),
(75, 93, 'full', 3800.00, 'paymongo', 'cs_d41a0f938e08eebf10febd5e', 'cs_d41a0f938e08eebf10febd5e', 'paid', NULL, '2026-03-16 06:33:26', '2026-03-16 06:27:25'),
(76, 94, 'full', 1900.00, 'paymongo', 'cs_67d1e33c78d4d79e7e1fb1d5', 'cs_67d1e33c78d4d79e7e1fb1d5', 'paid', NULL, '2026-03-16 06:53:08', '2026-03-16 06:52:53'),
(77, 95, 'full', 3800.00, 'paymongo', 'cs_dc280bd7e0ecaa1952dff204', 'cs_dc280bd7e0ecaa1952dff204', 'paid', NULL, '2026-03-16 07:00:38', '2026-03-16 07:00:23'),
(78, 96, 'full', 2100.00, 'paymongo', 'cs_e7682cafbf4ba21ccf395ca8', 'cs_e7682cafbf4ba21ccf395ca8', 'paid', NULL, '2026-03-16 07:13:56', '2026-03-16 07:13:39'),
(79, 97, 'downpayment', 630.00, 'paymongo', 'cs_4e1c992fa4badf26107be9ba', 'cs_4e1c992fa4badf26107be9ba', 'paid', NULL, '2026-03-16 07:33:10', '2026-03-16 07:32:56'),
(80, 98, 'downpayment', 1770.00, 'paymongo', 'cs_fef65623c8f18b6accd69373', 'cs_fef65623c8f18b6accd69373', 'paid', NULL, '2026-03-16 09:08:45', '2026-03-16 09:08:30'),
(81, 99, 'downpayment', 36.00, 'paymongo', 'cs_17ce665b0b65147da46f7a0e', 'cs_17ce665b0b65147da46f7a0e', 'paid', NULL, '2026-03-17 05:45:43', '2026-03-17 05:45:30'),
(82, 100, 'full', 120.00, 'paymongo', 'cs_35435c637d95972eb59478a3', 'cs_35435c637d95972eb59478a3', 'paid', NULL, '2026-03-17 07:37:05', '2026-03-17 07:36:51'),
(83, 101, 'full', 120.00, 'paymongo', 'cs_4ebc366348c7c26e2d37259d', 'cs_4ebc366348c7c26e2d37259d', 'paid', NULL, '2026-03-17 13:37:23', '2026-03-17 13:37:01'),
(84, 102, 'full', 120.00, 'paymongo', 'cs_c8f249e12a8723bc8201739b', 'cs_c8f249e12a8723bc8201739b', 'paid', NULL, '2026-03-17 13:57:24', '2026-03-17 13:57:11'),
(85, 104, 'full', 12408.00, 'paymongo', 'cs_4573bf5607cb9e027e0a52f5', 'cs_4573bf5607cb9e027e0a52f5', 'paid', NULL, '2026-03-23 17:04:16', '2026-03-23 17:04:00'),
(86, 105, 'full', 12208.00, 'paymongo', 'cs_284663065991f637c89faed6', 'cs_284663065991f637c89faed6', 'paid', NULL, '2026-03-23 17:43:35', '2026-03-23 17:43:22'),
(87, 106, 'full', 12408.00, 'paymongo', 'cs_a661a61dae120c4139fbfb48', 'cs_a661a61dae120c4139fbfb48', 'paid', NULL, '2026-03-23 17:45:13', '2026-03-23 17:44:59'),
(88, 107, 'full', 12208.00, 'paymongo', 'cs_b618d71397fa8f6f254f6664', 'cs_b618d71397fa8f6f254f6664', 'paid', NULL, '2026-03-23 17:53:03', '2026-03-23 17:52:50'),
(89, 108, 'full', 12208.00, 'paymongo', 'cs_709b0307844c15a2322a5940', 'cs_709b0307844c15a2322a5940', 'paid', NULL, '2026-03-23 18:02:14', '2026-03-23 18:01:19'),
(90, 109, 'full', 12208.00, 'paymongo', 'cs_c4e19b054d7e757e5348ecef', 'cs_c4e19b054d7e757e5348ecef', 'paid', NULL, '2026-03-23 18:07:14', '2026-03-23 18:07:01'),
(91, 110, 'full', 728.00, 'paymongo', 'cs_9d3cc9258ba3f1478ad90482', 'cs_9d3cc9258ba3f1478ad90482', 'paid', NULL, '2026-03-25 14:36:12', '2026-03-25 14:35:58'),
(92, 111, 'full', 972.00, 'paymongo', 'cs_a8c7d7efe3b1aee130fc93be', 'cs_a8c7d7efe3b1aee130fc93be', 'paid', NULL, '2026-03-25 17:36:39', '2026-03-25 17:31:44');

-- --------------------------------------------------------

--
-- Table structure for table `payroll`
--

CREATE TABLE `payroll` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `pay_period_start` date NOT NULL,
  `pay_period_end` date NOT NULL,
  `base_salary` decimal(12,2) NOT NULL,
  `overtime_hours` decimal(5,2) DEFAULT 0.00,
  `overtime_pay` decimal(12,2) DEFAULT 0.00,
  `bonuses` decimal(12,2) DEFAULT 0.00,
  `deductions` decimal(12,2) DEFAULT 0.00,
  `gross_pay` decimal(12,2) NOT NULL,
  `net_pay` decimal(12,2) NOT NULL,
  `payment_method` enum('bank_transfer','cash','check') DEFAULT 'bank_transfer',
  `payment_date` date DEFAULT NULL,
  `payment_proof_path` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','processed','paid','rejected','cancelled') DEFAULT 'pending',
  `approved_by` int(11) DEFAULT NULL COMMENT 'ID of admin who approved/rejected',
  `approved_at` datetime DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `holiday_pay` decimal(10,2) DEFAULT 0.00,
  `late_deductions` decimal(12,2) DEFAULT 0.00,
  `other_deductions_breakdown` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'JSON array of other deduction details' CHECK (json_valid(`other_deductions_breakdown`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payroll`
--

INSERT INTO `payroll` (`id`, `employee_id`, `pay_period_start`, `pay_period_end`, `base_salary`, `overtime_hours`, `overtime_pay`, `bonuses`, `deductions`, `gross_pay`, `net_pay`, `payment_method`, `payment_date`, `payment_proof_path`, `status`, `approved_by`, `approved_at`, `rejection_reason`, `notes`, `created_at`, `updated_at`, `holiday_pay`, `late_deductions`, `other_deductions_breakdown`) VALUES
(4, 3, '2026-01-01', '2026-01-31', 10000.00, 0.00, 1500.00, 0.00, 0.00, 12000.00, 11100.00, 'bank_transfer', NULL, NULL, 'paid', NULL, NULL, NULL, NULL, '2026-01-30 08:36:32', '2026-01-30 08:36:32', 0.00, 0.00, NULL),
(5, 3, '2026-01-01', '2026-01-31', 10000.00, 0.00, 1500.00, 0.00, 0.00, 12000.00, 11100.00, 'bank_transfer', NULL, NULL, 'paid', NULL, NULL, NULL, NULL, '2026-01-30 08:36:35', '2026-01-30 08:36:35', 0.00, 0.00, NULL),
(6, 3, '2026-01-01', '2026-01-31', 10000.00, 0.00, 1500.00, 0.00, 0.00, 12000.00, 11100.00, 'bank_transfer', NULL, NULL, 'paid', NULL, NULL, NULL, NULL, '2026-01-30 08:36:37', '2026-01-30 08:36:37', 0.00, 0.00, NULL),
(7, 3, '2026-01-01', '2026-01-31', 10000.00, 0.00, 1500.00, 0.00, 0.00, 12000.00, 11100.00, 'bank_transfer', NULL, NULL, 'paid', NULL, NULL, NULL, NULL, '2026-01-30 08:36:44', '2026-01-30 08:36:44', 0.00, 0.00, NULL),
(8, 3, '2026-02-01', '2026-02-28', 11000.00, 0.00, 2000.00, 0.00, 500.00, 13500.00, 12030.00, 'bank_transfer', NULL, NULL, 'rejected', 9, '2026-02-17 19:34:07', '', NULL, '2026-02-01 11:02:12', '2026-02-17 11:34:07', 0.00, 0.00, NULL),
(9, 2, '2026-01-20', '2026-01-31', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, -250.00, 'bank_transfer', NULL, NULL, '', 9, '2026-02-10 22:44:41', '', NULL, '2026-02-01 13:43:28', '2026-02-10 14:44:41', 0.00, 0.00, NULL),
(11, 2, '2026-01-25', '2026-02-02', 0.00, 0.00, 0.00, 0.00, 548.95, 0.00, -548.95, 'bank_transfer', NULL, NULL, '', 9, '2026-02-10 22:44:39', '', NULL, '2026-02-02 07:41:27', '2026-02-10 14:44:39', 0.00, 0.00, NULL),
(12, 2, '2026-02-10', '2026-02-12', 0.00, 0.00, 0.00, 0.00, 548.95, 0.00, -548.95, 'bank_transfer', NULL, NULL, '', 9, '2026-02-10 22:44:35', '', NULL, '2026-02-09 18:10:55', '2026-02-10 14:44:35', 0.00, 0.00, NULL),
(13, 2, '2026-02-10', '2026-02-12', 0.00, 0.00, 0.00, 0.00, 548.95, 0.00, -548.95, 'bank_transfer', NULL, NULL, '', 9, '2026-02-10 22:44:33', '', NULL, '2026-02-09 18:10:57', '2026-02-10 14:44:33', 0.00, 0.00, NULL),
(14, 7, '2026-02-01', '2026-02-14', 0.00, 0.00, 0.00, 0.00, 250.00, 0.00, -250.00, 'bank_transfer', NULL, NULL, 'rejected', 9, '2026-02-16 23:07:44', '', NULL, '2026-02-10 12:37:27', '2026-02-16 15:07:44', 0.00, 0.00, NULL),
(15, 7, '2026-02-01', '2026-02-14', 0.00, 0.00, 0.00, 0.00, 250.00, 0.00, -250.00, 'bank_transfer', NULL, NULL, 'rejected', 9, '2026-02-16 23:07:42', '', NULL, '2026-02-10 12:37:32', '2026-02-16 15:07:42', 0.00, 0.00, NULL),
(16, 7, '2026-02-01', '2026-02-14', 0.00, 0.00, 0.00, 0.00, 250.00, 0.00, -250.00, 'bank_transfer', NULL, NULL, 'rejected', 9, '2026-02-16 23:07:39', '', NULL, '2026-02-10 12:37:54', '2026-02-16 15:07:39', 0.00, 0.00, NULL),
(17, 2, '2026-02-01', '2026-02-15', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'bank_transfer', NULL, NULL, '', 9, '2026-02-10 22:44:30', '', NULL, '2026-02-10 14:06:10', '2026-02-10 14:44:30', 0.00, 0.00, NULL),
(18, 11, '2026-02-01', '2026-02-28', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'bank_transfer', NULL, NULL, '', 9, '2026-02-10 22:34:53', NULL, NULL, '2026-02-10 14:24:07', '2026-02-10 14:34:53', 0.00, 0.00, NULL),
(19, 7, '2026-02-01', '2026-02-10', 0.00, 0.00, 0.00, 0.00, 0.00, 1137.50, 1137.50, 'bank_transfer', NULL, NULL, '', 9, '2026-02-10 22:35:52', NULL, NULL, '2026-02-10 14:35:40', '2026-02-10 14:35:52', 0.00, 0.00, NULL),
(20, 7, '2026-02-01', '2026-02-14', 0.00, 0.00, 0.00, 0.00, 0.00, 1137.50, 1137.50, 'bank_transfer', NULL, NULL, '', 9, '2026-02-10 22:37:07', NULL, NULL, '2026-02-10 14:36:58', '2026-02-10 14:37:07', 0.00, 0.00, NULL),
(21, 11, '2026-02-01', '2026-02-28', 0.00, 0.00, 0.00, 0.00, 0.00, 99.38, 99.38, 'bank_transfer', NULL, NULL, '', 9, '2026-02-10 22:42:52', NULL, NULL, '2026-02-10 14:42:32', '2026-02-10 14:42:52', 0.00, 0.00, NULL),
(22, 7, '2026-02-01', '2026-02-28', 0.00, 0.00, 0.00, 0.00, 0.00, 1137.50, 1137.50, 'bank_transfer', NULL, NULL, '', 9, '2026-02-10 22:47:58', NULL, NULL, '2026-02-10 14:45:25', '2026-02-10 14:47:58', 0.00, 0.00, NULL),
(23, 7, '2026-02-01', '2026-02-28', 0.00, 0.00, 0.00, 0.00, 0.00, 1137.50, 1137.50, 'bank_transfer', NULL, NULL, '', 9, '2026-02-10 22:59:19', NULL, NULL, '2026-02-10 14:48:58', '2026-02-10 14:59:19', 0.00, 0.00, NULL),
(24, 7, '2026-02-01', '2026-02-28', 0.00, 0.00, 0.00, 0.00, 0.00, 1137.50, 1137.50, 'bank_transfer', NULL, NULL, '', 9, '2026-02-10 23:34:33', NULL, NULL, '2026-02-10 15:31:46', '2026-02-10 15:34:33', 0.00, 0.00, NULL),
(25, 16, '2026-02-01', '2026-02-15', 0.00, 0.00, 0.00, 0.00, 0.00, 693.75, 693.75, 'bank_transfer', NULL, NULL, '', 6, '2026-02-12 14:54:56', NULL, NULL, '2026-02-12 06:54:10', '2026-02-12 06:54:56', 0.00, 0.00, NULL),
(26, 17, '2026-02-01', '2026-02-15', 0.00, 0.00, 0.00, 0.00, 0.00, 693.75, 693.75, 'bank_transfer', NULL, NULL, 'approved', 6, '2026-02-12 15:22:20', NULL, NULL, '2026-02-12 07:15:15', '2026-02-12 07:22:20', 0.00, 0.00, NULL),
(27, 7, '2026-02-01', '2026-02-28', 0.00, 0.00, 0.00, 0.00, 0.00, 1137.50, 1137.50, 'bank_transfer', NULL, NULL, 'approved', 9, '2026-02-16 22:53:35', NULL, NULL, '2026-02-16 14:53:24', '2026-02-16 14:53:35', 0.00, 0.00, NULL),
(28, 7, '2026-02-17', '2026-02-17', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'bank_transfer', NULL, NULL, 'approved', 9, '2026-02-17 20:13:14', NULL, NULL, '2026-02-17 11:42:35', '2026-02-17 12:13:14', 0.00, 0.00, NULL),
(29, 7, '2026-02-01', '2026-02-28', 0.00, 0.00, 0.00, 0.00, 0.00, 1137.50, 1137.50, 'bank_transfer', NULL, NULL, 'approved', 9, '2026-02-17 19:48:07', NULL, NULL, '2026-02-17 11:48:00', '2026-02-17 11:48:07', 0.00, 0.00, NULL),
(30, 7, '2026-02-01', '2026-02-28', 0.00, 0.00, 0.00, 0.00, 75.83, 1946.88, 1871.04, 'bank_transfer', NULL, NULL, 'approved', 9, '2026-02-17 20:13:55', NULL, NULL, '2026-02-17 12:13:48', '2026-02-17 12:13:55', 0.00, 0.00, NULL),
(31, 18, '2026-03-01', '2026-03-31', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'bank_transfer', NULL, NULL, 'approved', 9, '2026-03-17 21:53:34', NULL, NULL, '2026-03-17 13:30:26', '2026-03-17 13:53:34', 0.00, 0.00, '[]'),
(32, 19, '2026-03-01', '2026-03-31', 0.00, 0.00, 0.00, 0.00, 0.00, 1293.75, 1293.75, 'bank_transfer', NULL, NULL, 'approved', 9, '2026-03-17 21:53:30', NULL, NULL, '2026-03-17 13:51:21', '2026-03-17 13:53:30', 0.00, 0.00, '[]');

-- --------------------------------------------------------

--
-- Table structure for table `payroll_cutoff_periods`
--

CREATE TABLE `payroll_cutoff_periods` (
  `id` int(11) NOT NULL,
  `period_name` varchar(100) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `cutoff_date` date NOT NULL,
  `payment_date` date NOT NULL,
  `status` enum('draft','active','closed','processed') DEFAULT 'draft',
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payroll_settings`
--

CREATE TABLE `payroll_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payroll_settings`
--

INSERT INTO `payroll_settings` (`id`, `setting_key`, `setting_value`, `description`, `created_at`, `updated_at`) VALUES
(1, 'STANDARD_WORKDAY_HOURS', '8', 'Standard hours per workday', '2026-02-10 14:08:05', '2026-02-10 14:08:05'),
(2, 'LATE_THRESHOLD_TIME', '10:00:00', 'Time after which employee is considered late', '2026-02-10 14:08:05', '2026-02-10 14:08:05'),
(3, 'OVERTIME_MULTIPLIER', '1.25', 'Multiplier for overtime pay (1.25 = 125%)', '2026-02-10 14:08:05', '2026-02-10 14:08:05'),
(4, 'WORKING_DAYS_PER_MONTH', '20', 'Average working days per month for salary conversion', '2026-02-10 14:08:05', '2026-02-10 14:08:05'),
(5, 'CURRENCY_SYMBOL', '₱', 'Currency symbol for display', '2026-02-10 14:08:05', '2026-02-10 14:08:05'),
(6, 'ENABLE_GOVERNMENT_DEDUCTIONS', '0', 'Enable SSS, PhilHealth, PagIBIG deductions', '2026-02-10 14:08:05', '2026-02-10 14:08:05');

-- --------------------------------------------------------

--
-- Table structure for table `payslips`
--

CREATE TABLE `payslips` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `payroll_id` int(11) DEFAULT NULL,
  `payslip_number` varchar(50) NOT NULL,
  `pay_period_start` date NOT NULL,
  `pay_period_end` date NOT NULL,
  `base_salary` decimal(12,2) NOT NULL,
  `overtime_hours` decimal(5,2) DEFAULT 0.00,
  `overtime_pay` decimal(12,2) DEFAULT 0.00,
  `bonuses` decimal(12,2) DEFAULT 0.00,
  `allowances` decimal(12,2) DEFAULT 0.00,
  `gross_pay` decimal(12,2) NOT NULL,
  `sss_contribution` decimal(12,2) DEFAULT 0.00,
  `philhealth_contribution` decimal(12,2) DEFAULT 0.00,
  `pagibig_contribution` decimal(12,2) DEFAULT 0.00,
  `bir_tax` decimal(12,2) DEFAULT 0.00,
  `other_deductions` decimal(12,2) DEFAULT 0.00,
  `total_deductions` decimal(12,2) NOT NULL,
  `net_pay` decimal(12,2) NOT NULL,
  `generated_at` timestamp NULL DEFAULT NULL,
  `sent_at` timestamp NULL DEFAULT NULL,
  `viewed_at` timestamp NULL DEFAULT NULL,
  `status` enum('draft','generated','sent','viewed') DEFAULT 'draft',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payslips`
--

INSERT INTO `payslips` (`id`, `employee_id`, `payroll_id`, `payslip_number`, `pay_period_start`, `pay_period_end`, `base_salary`, `overtime_hours`, `overtime_pay`, `bonuses`, `allowances`, `gross_pay`, `sss_contribution`, `philhealth_contribution`, `pagibig_contribution`, `bir_tax`, `other_deductions`, `total_deductions`, `net_pay`, `generated_at`, `sent_at`, `viewed_at`, `status`, `created_at`, `updated_at`) VALUES
(1, 3, 8, 'PS-20260209-00008', '2026-02-01', '0000-00-00', 11000.00, 0.00, 2000.00, 0.00, 0.00, 13000.00, 495.00, 275.00, 50.00, 0.00, 500.00, 1320.00, 11680.00, '2026-02-09 14:41:30', NULL, NULL, 'generated', '2026-02-09 14:41:30', '2026-02-09 14:41:30'),
(4, 17, 26, 'PS-20260212-EMP-20260212-7349-26', '2026-02-01', '2026-02-15', 0.00, 0.00, 0.00, 0.00, 0.00, 693.75, 31.22, 13.88, 13.88, 0.00, 0.00, 0.00, 693.75, '2026-02-12 07:22:20', NULL, NULL, 'generated', '2026-02-12 07:22:20', '2026-02-12 07:22:20'),
(5, 7, 27, 'PS-20260216-EMP-20260210-2435-27', '2026-02-01', '2026-02-28', 0.00, 0.00, 0.00, 0.00, 0.00, 1137.50, 51.19, 22.75, 22.75, 0.00, 0.00, 0.00, 1137.50, '2026-02-16 14:53:35', NULL, NULL, 'generated', '2026-02-16 14:53:35', '2026-02-16 14:53:35'),
(6, 7, 29, 'PS-20260217-EMP-20260210-2435-29', '2026-02-01', '2026-02-28', 0.00, 0.00, 0.00, 0.00, 0.00, 1137.50, 51.19, 22.75, 22.75, 0.00, 0.00, 0.00, 1137.50, '2026-02-17 11:48:07', NULL, NULL, 'generated', '2026-02-17 11:48:07', '2026-02-17 11:48:07'),
(7, 7, 28, 'PS-20260217-EMP-20260210-2435-28', '2026-02-17', '2026-02-17', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '2026-02-17 12:13:14', NULL, NULL, 'generated', '2026-02-17 12:13:14', '2026-02-17 12:13:14'),
(8, 7, 30, 'PS-20260217-EMP-20260210-2435-30', '2026-02-01', '2026-02-28', 0.00, 0.00, 0.00, 0.00, 0.00, 1946.88, 87.61, 38.94, 38.94, 0.00, 0.00, 75.83, 1871.04, '2026-02-17 12:13:55', NULL, NULL, 'generated', '2026-02-17 12:13:55', '2026-02-17 12:13:55'),
(9, 7, 24, 'PS-20260312-00024', '2026-02-01', '0000-00-00', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '2026-03-12 06:37:40', NULL, NULL, 'generated', '2026-03-12 06:37:40', '2026-03-12 06:37:40'),
(10, 11, 18, 'PS-20260312-00018', '2026-02-01', '0000-00-00', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '2026-03-12 06:37:42', NULL, NULL, 'generated', '2026-03-12 06:37:42', '2026-03-12 06:37:42'),
(11, 11, 21, 'PS-20260313-00021', '2026-02-01', '0000-00-00', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '2026-03-13 02:40:38', NULL, NULL, 'generated', '2026-03-13 02:40:38', '2026-03-13 02:40:38'),
(12, 18, 31, 'PS-20260317-00031', '2026-03-01', '0000-00-00', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '2026-03-17 13:43:52', NULL, NULL, 'generated', '2026-03-17 13:43:52', '2026-03-17 13:43:52'),
(13, 19, 32, 'PS-20260317-EMP-20260317-3382-32', '2026-03-01', '2026-03-31', 0.00, 0.00, 0.00, 0.00, 0.00, 1293.75, 58.22, 25.88, 25.88, 0.00, 0.00, 0.00, 1293.75, '2026-03-17 13:53:30', NULL, NULL, 'generated', '2026-03-17 13:53:30', '2026-03-17 13:53:30'),
(14, 18, 31, 'PS-20260317-EMP-20260317-2059-31', '2026-03-01', '2026-03-31', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '2026-03-17 13:53:34', NULL, NULL, 'generated', '2026-03-17 13:53:34', '2026-03-17 13:53:34');

-- --------------------------------------------------------

--
-- Table structure for table `performance_reviews`
--

CREATE TABLE `performance_reviews` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `reviewer_id` int(11) NOT NULL,
  `review_date` date NOT NULL,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `attendance_rating` int(11) DEFAULT 0,
  `performance_rating` int(11) DEFAULT 0,
  `teamwork_rating` int(11) DEFAULT 0,
  `communication_rating` int(11) DEFAULT 0,
  `overall_rating` int(11) DEFAULT 0,
  `strengths` text DEFAULT NULL,
  `areas_for_improvement` text DEFAULT NULL,
  `goals_for_next_period` text DEFAULT NULL,
  `comments` text DEFAULT NULL,
  `status` enum('draft','submitted','acknowledged') DEFAULT 'draft',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `performance_reviews`
--

INSERT INTO `performance_reviews` (`id`, `employee_id`, `reviewer_id`, `review_date`, `period_start`, `period_end`, `attendance_rating`, `performance_rating`, `teamwork_rating`, `communication_rating`, `overall_rating`, `strengths`, `areas_for_improvement`, `goals_for_next_period`, `comments`, `status`, `created_at`, `updated_at`) VALUES
(2, 7, 9, '0000-00-00', '2026-03-01', '2026-03-07', 5, 5, 5, 5, 5, 'asd', 'asd', 'ads', 'asd', '', '2026-03-12 06:37:01', '2026-03-12 06:37:01');

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

CREATE TABLE `permissions` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `module` varchar(50) DEFAULT NULL,
  `action` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `permissions`
--

INSERT INTO `permissions` (`id`, `name`, `module`, `action`, `description`, `created_at`) VALUES
(1, 'dashboard.view', 'dashboard', 'view', 'View Dashboard', '2026-02-06 09:11:09'),
(2, 'dashboard.analytics', 'dashboard', 'view', 'View Analytics and Reports', '2026-02-06 09:11:09'),
(3, 'orders.view', 'orders', 'view', 'View Orders', '2026-02-06 09:11:09'),
(4, 'orders.create', 'orders', 'create', 'Create Orders', '2026-02-06 09:11:09'),
(5, 'orders.edit', 'orders', 'edit', 'Edit Orders', '2026-02-06 09:11:09'),
(6, 'orders.delete', 'orders', 'delete', 'Delete Orders', '2026-02-06 09:11:09'),
(7, 'orders.export', 'orders', 'export', 'Export Orders', '2026-02-06 09:11:09'),
(8, 'preorders.view', 'preorders', 'view', 'View Pre-Orders', '2026-02-06 09:11:09'),
(9, 'preorders.create', 'preorders', 'create', 'Create Pre-Orders', '2026-02-06 09:11:09'),
(10, 'preorders.edit', 'preorders', 'edit', 'Edit Pre-Orders', '2026-02-06 09:11:09'),
(11, 'preorders.delete', 'preorders', 'delete', 'Delete Pre-Orders', '2026-02-06 09:11:09'),
(12, 'preorders.export', 'preorders', 'export', 'Export Pre-Orders', '2026-02-06 09:11:09'),
(13, 'logistics.view', 'logistics', 'view', 'View Deliveries', '2026-02-06 09:11:09'),
(14, 'logistics.assign', 'logistics', 'create', 'Assign Drivers', '2026-02-06 09:11:09'),
(15, 'logistics.update', 'logistics', 'edit', 'Update Delivery Status', '2026-02-06 09:11:09'),
(16, 'logistics.settings', 'logistics', 'manage', 'Manage Logistics Settings', '2026-02-06 09:11:09'),
(17, 'inventory.view', 'inventory', 'view', 'View Inventory', '2026-02-06 09:11:09'),
(18, 'inventory.create', 'inventory', 'create', 'Create Materials', '2026-02-06 09:11:09'),
(19, 'inventory.edit', 'inventory', 'edit', 'Edit Materials', '2026-02-06 09:11:09'),
(20, 'inventory.delete', 'inventory', 'delete', 'Delete Materials', '2026-02-06 09:11:09'),
(21, 'inventory.view_bom', 'inventory', 'view', 'View Bill of Materials', '2026-02-06 09:11:09'),
(22, 'inventory.manage_bom', 'inventory', 'edit', 'Manage Bill of Materials', '2026-02-06 09:11:09'),
(23, 'products.view', 'products', 'view', 'View Products', '2026-02-06 09:11:09'),
(24, 'products.create', 'products', 'create', 'Create Products', '2026-02-06 09:11:09'),
(25, 'products.edit', 'products', 'edit', 'Edit Products', '2026-02-06 09:11:09'),
(26, 'products.delete', 'products', 'delete', 'Delete Products', '2026-02-06 09:11:09'),
(27, 'mrp.view', 'mrp', 'view', 'View MRP', '2026-02-06 09:11:09'),
(28, 'mrp.manage', 'mrp', 'manage', 'Manage MRP', '2026-02-06 09:11:09'),
(29, 'hr.view', 'hr', 'view', 'View HR Module', '2026-02-06 09:11:09'),
(30, 'employees.view', 'hr', 'view', 'View Employees', '2026-02-06 09:11:09'),
(31, 'employees.create', 'hr', 'create', 'Create Employees', '2026-02-06 09:11:09'),
(32, 'employees.edit', 'hr', 'edit', 'Edit Employees', '2026-02-06 09:11:09'),
(33, 'employees.delete', 'hr', 'delete', 'Delete Employees', '2026-02-06 09:11:09'),
(34, 'attendance.view', 'hr', 'view', 'View Attendance', '2026-02-06 09:11:09'),
(35, 'attendance.manage', 'hr', 'edit', 'Manage Attendance', '2026-02-06 09:11:09'),
(37, 'payroll.view', 'payroll', 'view', 'View Payroll', '2026-02-06 09:11:09'),
(38, 'payroll.manage', 'payroll', 'manage', 'Manage Payroll', '2026-02-06 09:11:09'),
(39, 'payslip.view', 'payroll', 'view', 'View Payslips', '2026-02-06 09:11:09'),
(40, 'payslip.generate', 'payroll', 'create', 'Generate Payslips', '2026-02-06 09:11:09'),
(41, 'leave.view', 'hr', 'view', 'View Leave Requests', '2026-02-06 09:11:09'),
(42, 'leave.approve', 'hr', 'manage', 'Approve Leave Requests', '2026-02-06 09:11:09'),
(43, 'performance.view', 'hr', 'view', 'View Performance Data', '2026-02-06 09:11:09'),
(44, 'performance.manage', 'hr', 'manage', 'Manage Performance', '2026-02-06 09:11:09'),
(45, 'finance.view', 'finance', 'view', 'View Finance', '2026-02-06 09:11:09'),
(46, 'finance.manage', 'finance', 'manage', 'Manage Finance', '2026-02-06 09:11:09'),
(47, 'expenses.view', 'finance', 'view', 'View Expenses', '2026-02-06 09:11:09'),
(48, 'expenses.manage', 'finance', 'manage', 'Manage Expenses', '2026-02-06 09:11:09'),
(49, 'users.view', 'admin', 'view', 'View Users', '2026-02-06 09:11:09'),
(50, 'users.create', 'admin', 'create', 'Create Users', '2026-02-06 09:11:09'),
(51, 'users.edit', 'admin', 'edit', 'Edit Users', '2026-02-06 09:11:09'),
(52, 'users.delete', 'admin', 'delete', 'Delete Users', '2026-02-06 09:11:09'),
(53, 'roles.manage', 'admin', 'manage', 'Manage Roles and Permissions', '2026-02-06 09:11:09'),
(54, 'franchise.view', 'admin', 'view', 'View Franchise Applications', '2026-02-06 09:11:09'),
(55, 'franchise.manage', 'admin', 'manage', 'Manage Franchise Applications', '2026-02-06 09:11:09'),
(56, 'audit.view', 'admin', 'view', 'View Audit Logs', '2026-02-06 09:11:09'),
(57, 'departments.view', 'hr', 'view', 'View Departments', '2026-03-12 16:08:30'),
(58, 'departments.create', 'hr', 'create', 'Create Departments', '2026-03-12 16:08:30'),
(59, 'departments.edit', 'hr', 'edit', 'Edit Departments', '2026-03-12 16:08:30'),
(60, 'departments.delete', 'hr', 'delete', 'Delete Departments', '2026-03-12 16:08:30'),
(61, 'deductions.view', 'payroll', 'view', 'View Employee Deductions', '2026-03-12 16:08:30'),
(62, 'deductions.manage', 'payroll', 'manage', 'Manage Employee Deductions', '2026-03-12 16:08:30');

-- --------------------------------------------------------

--
-- Table structure for table `pre_orders`
--

CREATE TABLE `pre_orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `unit_price` decimal(10,2) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `reservation_date` date NOT NULL,
  `preferred_pickup_date` date NOT NULL,
  `preferred_pickup_time` varchar(50) DEFAULT NULL,
  `pickup_location` varchar(255) DEFAULT NULL,
  `delivery_address` text DEFAULT NULL,
  `delivery_method` enum('pickup','delivery') DEFAULT 'pickup',
  `special_instructions` text DEFAULT NULL,
  `payment_type` enum('full_payment','downpayment') DEFAULT 'full_payment',
  `downpayment_amount` decimal(10,2) DEFAULT NULL,
  `remaining_amount` decimal(10,2) DEFAULT NULL,
  `downpayment_status` enum('pending','paid','overdue') DEFAULT 'pending',
  `final_payment_status` enum('pending','paid','overdue') DEFAULT 'pending',
  `downpayment_paid_at` datetime DEFAULT NULL,
  `final_payment_paid_at` datetime DEFAULT NULL,
  `reservation_status` enum('pending','confirmed','in_preparation','ready_for_pickup','completed','cancelled') DEFAULT 'pending',
  `cancellation_reason` text DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `admin_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `paymongo_session_id` varchar(255) DEFAULT NULL,
  `paymongo_payment_id` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pre_orders`
--

INSERT INTO `pre_orders` (`id`, `user_id`, `product_id`, `product_name`, `quantity`, `unit_price`, `total_price`, `reservation_date`, `preferred_pickup_date`, `preferred_pickup_time`, `pickup_location`, `delivery_address`, `delivery_method`, `special_instructions`, `payment_type`, `downpayment_amount`, `remaining_amount`, `downpayment_status`, `final_payment_status`, `downpayment_paid_at`, `final_payment_paid_at`, `reservation_status`, `cancellation_reason`, `cancelled_at`, `notes`, `admin_notes`, `created_at`, `updated_at`, `latitude`, `longitude`, `paymongo_session_id`, `paymongo_payment_id`) VALUES
(1, 9, 1, 'Whole Lechon (10-12 kg)', 1, 3500.00, 3500.00, '2026-01-23', '2026-01-24', '9:00 AM - 12:00 PM', 'Main Branch - Makati', '', 'pickup', 'asd', 'full_payment', 3500.00, 0.00, 'pending', 'pending', NULL, NULL, 'cancelled', 'Payment not completed', '2026-02-16 23:15:32', NULL, 'test', '2026-01-22 16:38:17', '2026-02-16 15:15:32', NULL, NULL, NULL, NULL),
(2, 9, 1, 'Whole Lechon (10-12 kg)', 1, 3500.00, 3500.00, '2026-01-23', '2026-01-24', '9:00 AM - 12:00 PM', 'Quezon City Branch', '', 'pickup', 'asd', 'full_payment', 3500.00, 0.00, 'pending', 'pending', NULL, NULL, 'in_preparation', NULL, NULL, NULL, '', '2026-01-22 16:38:34', '2026-01-22 19:08:36', NULL, NULL, NULL, NULL),
(3, 9, 1, 'Whole Lechon (10-12 kg)', 1, 3500.00, 3500.00, '2026-01-23', '2026-01-24', '9:00 AM - 12:00 PM', 'Quezon City Branch', '', 'pickup', 'asd', 'full_payment', 3500.00, 0.00, 'pending', 'pending', NULL, NULL, 'confirmed', NULL, NULL, NULL, '', '2026-01-22 16:39:33', '2026-01-22 17:20:54', NULL, NULL, NULL, NULL),
(4, 9, 1, 'Whole Lechon (10-12 kg)', 1, 3500.00, 3500.00, '2026-01-23', '2026-01-24', '9:00 AM - 12:00 PM', 'Quezon City Branch', '', 'pickup', 'asd', 'full_payment', 3500.00, 0.00, 'pending', 'paid', NULL, '2026-01-23 00:43:15', 'completed', NULL, NULL, NULL, NULL, '2026-01-22 16:40:24', '2026-01-22 16:43:15', NULL, NULL, NULL, NULL),
(5, 9, 1, 'Whole Lechon (10-12 kg)', 1, 3500.00, 3500.00, '2026-01-23', '2026-01-24', '9:00 AM - 12:00 PM', 'Main Branch - Makati', '', 'pickup', 'asd', 'full_payment', 3500.00, 0.00, 'pending', 'paid', NULL, NULL, 'in_preparation', NULL, NULL, NULL, '', '2026-01-22 16:43:30', '2026-01-22 16:44:21', NULL, NULL, NULL, NULL),
(6, 9, 7, 'Dinuguan (1 kg)', 1, 300.00, 300.00, '2026-01-23', '2026-01-24', '9:00 AM - 12:00 PM', 'Main Branch - Makati', '', 'pickup', '', 'full_payment', 300.00, 0.00, 'pending', 'paid', NULL, NULL, 'confirmed', NULL, NULL, NULL, '', '2026-01-22 16:53:21', '2026-01-22 17:21:34', NULL, NULL, NULL, NULL),
(7, 9, 7, 'Dinuguan (1 kg)', 1, 300.00, 300.00, '2026-01-23', '2026-01-24', '9:00 AM - 12:00 PM', 'Main Branch - Makati', '', 'pickup', '', 'full_payment', 300.00, 0.00, 'pending', 'paid', NULL, NULL, 'confirmed', NULL, NULL, NULL, 'okui', '2026-01-22 16:55:51', '2026-01-22 17:13:14', NULL, NULL, NULL, NULL),
(15, 9, 8, 'Lechon Sisig (1 kg)', 1, 400.00, 400.00, '0000-00-00', '0000-00-00', NULL, NULL, 'asd, Paliparan III, Dasmarinas, Cavite', 'delivery', NULL, 'full_payment', 400.00, 0.00, 'pending', 'pending', NULL, NULL, 'ready_for_pickup', NULL, NULL, NULL, '', '2026-01-27 14:48:04', '2026-02-24 14:59:29', NULL, NULL, NULL, NULL),
(16, 9, 19, 'Linda Lechon tie', 1, 160.00, 160.00, '0000-00-00', '0000-00-00', NULL, NULL, '123, Poblacion 1B, Carmona, Cavite', 'delivery', NULL, 'full_payment', 160.00, 0.00, 'pending', 'pending', NULL, NULL, 'confirmed', NULL, NULL, NULL, '', '2026-01-27 14:48:44', '2026-01-27 14:57:52', NULL, NULL, NULL, NULL),
(17, 9, 7, 'Dinuguan (1 kg)', 1, 300.00, 300.00, '0000-00-00', '0000-00-00', NULL, NULL, 'asd, Poblacion II, Alfonso, Cavite', 'delivery', NULL, 'full_payment', 300.00, 0.00, 'pending', 'pending', NULL, NULL, 'ready_for_pickup', NULL, NULL, NULL, '', '2026-01-27 15:03:17', '2026-02-24 14:59:46', NULL, NULL, NULL, NULL),
(18, 9, 6, 'Lechon Paksiw (1 kg)', 1, 350.00, 350.00, '0000-00-00', '0000-00-00', NULL, NULL, 'asd, Poblacion 1C, Carmona, Cavite', 'delivery', NULL, 'full_payment', 350.00, 0.00, 'pending', 'pending', NULL, NULL, 'pending', NULL, NULL, NULL, NULL, '2026-01-27 15:03:47', '2026-01-27 15:03:47', NULL, NULL, NULL, NULL),
(19, 9, 6, 'Lechon Paksiw (1 kg)', 1, 350.00, 350.00, '0000-00-00', '0000-00-00', NULL, NULL, '123, Poblacion 1B, Carmona, Cavite', 'delivery', NULL, 'full_payment', 350.00, 0.00, 'pending', 'pending', NULL, NULL, 'pending', NULL, NULL, NULL, NULL, '2026-01-27 15:11:21', '2026-01-27 15:11:21', NULL, NULL, NULL, NULL),
(20, 9, 6, 'Lechon Paksiw (1 kg)', 1, 350.00, 350.00, '0000-00-00', '0000-00-00', NULL, NULL, '123, Sulsugin, Alfonso, Cavite', 'delivery', NULL, 'full_payment', 350.00, 0.00, 'pending', 'pending', NULL, NULL, 'pending', NULL, NULL, NULL, NULL, '2026-01-27 15:17:31', '2026-01-27 15:17:31', NULL, NULL, NULL, NULL),
(21, 9, 7, 'Dinuguan (1 kg)', 2, 300.00, 600.00, '0000-00-00', '0000-00-00', NULL, NULL, '123, Taywanak, Alfonso, Cavite', 'delivery', NULL, 'full_payment', 600.00, 0.00, 'pending', 'pending', NULL, NULL, 'pending', NULL, NULL, NULL, NULL, '2026-01-27 15:20:23', '2026-01-27 15:20:23', NULL, NULL, NULL, NULL),
(22, 9, 7, 'Dinuguan (1 kg)', 1, 300.00, 300.00, '0000-00-00', '0000-00-00', NULL, NULL, '123, Daine II, Indang, Cavite', 'delivery', NULL, 'full_payment', 300.00, 0.00, 'pending', 'pending', NULL, NULL, 'ready_for_pickup', NULL, NULL, NULL, 'Oki na po.', '2026-01-27 15:22:55', '2026-02-01 11:11:22', NULL, NULL, NULL, NULL),
(23, 9, 7, 'Dinuguan (1 kg)', 1, 300.00, 300.00, '0000-00-00', '0000-00-00', NULL, NULL, '123, Daine II, Indang, Cavite', 'delivery', NULL, 'full_payment', 300.00, 0.00, 'pending', 'paid', NULL, NULL, 'confirmed', NULL, NULL, NULL, 'asd', '2026-01-27 15:23:07', '2026-01-30 08:56:20', NULL, NULL, NULL, NULL),
(24, 9, 7, 'Dinuguan (1 kg)', 1, 300.00, 300.00, '0000-00-00', '0000-00-00', NULL, NULL, '123, Poblacion 1C, Carmona, Cavite', 'delivery', NULL, 'full_payment', 300.00, 0.00, 'pending', 'pending', NULL, NULL, 'completed', NULL, NULL, NULL, '', '2026-01-27 15:26:58', '2026-01-28 07:07:30', NULL, NULL, NULL, NULL),
(25, 9, 7, 'Dinuguan (1 kg)', 1, 300.00, 300.00, '0000-00-00', '0000-00-00', NULL, NULL, 'asd, Poblacion 1B, Carmona, Cavite', 'delivery', NULL, 'full_payment', 300.00, 0.00, 'pending', 'pending', NULL, NULL, 'completed', NULL, NULL, NULL, '', '2026-01-27 15:31:39', '2026-01-28 07:07:27', NULL, NULL, NULL, NULL),
(26, 9, 7, 'Dinuguan (1 kg)', 1, 300.00, 300.00, '0000-00-00', '0000-00-00', NULL, NULL, '123, Taywanak, Alfonso, Cavite', 'delivery', NULL, 'full_payment', 300.00, 0.00, 'pending', 'paid', NULL, '2026-01-27 23:39:09', 'confirmed', NULL, NULL, NULL, NULL, '2026-01-27 15:38:54', '2026-01-27 15:39:09', NULL, NULL, 'cs_Mk1nrZuPJb7Bt9TX29GeNBdx', NULL),
(27, 9, 6, 'Lechon Paksiw (1 kg)', 1, 350.00, 350.00, '0000-00-00', '0000-00-00', NULL, NULL, 'asd, Kapitan Kua, General Mariano Alvarez, Cavite', 'delivery', NULL, 'full_payment', 350.00, 0.00, 'pending', 'paid', NULL, '2026-01-27 23:45:15', 'cancelled', 'asd', '2026-01-27 23:47:44', NULL, NULL, '2026-01-27 15:44:59', '2026-01-27 15:47:44', NULL, NULL, 'cs_XpCNJeQXu9iSqg9ySbpfwC4t', NULL),
(28, 9, 1, 'Whole Lechon (10-12 kg)', 1, 3500.00, 3500.00, '0000-00-00', '0000-00-00', NULL, NULL, '123, Makina, Naic, Cavite', 'delivery', NULL, 'full_payment', 3500.00, 0.00, 'pending', 'paid', NULL, '2026-01-28 15:04:02', 'cancelled', 'lkj', '2026-01-28 15:06:15', NULL, '', '2026-01-28 07:03:49', '2026-02-01 11:32:18', NULL, NULL, 'cs_cjzMtxBb6MHqJC1668iY5drX', NULL),
(29, 10, 20, 'Lechong Kawali', 1, 200.00, 200.00, '0000-00-00', '0000-00-00', NULL, NULL, 'asddsa, Burol I, Dasmarinas, Cavite', 'delivery', NULL, 'full_payment', 200.00, 0.00, 'pending', 'paid', NULL, '2026-02-01 21:48:00', 'confirmed', NULL, NULL, NULL, NULL, '2026-02-01 13:47:26', '2026-02-01 13:48:00', NULL, NULL, 'cs_WWtBiz6xSUSQGQ56HebCaUJ6', NULL),
(30, 10, 20, 'Lechong Kawali', 1, 200.00, 200.00, '0000-00-00', '0000-00-00', NULL, NULL, 'asddsa, Burol I, Dasmarinas, Cavite', 'delivery', NULL, 'full_payment', 200.00, 0.00, 'pending', 'paid', NULL, '2026-02-01 21:51:41', 'confirmed', NULL, NULL, NULL, NULL, '2026-02-01 13:50:39', '2026-02-01 13:51:41', NULL, NULL, 'cs_96nhFcNZPy9eiCM7o2WPbZ4N', NULL),
(31, 10, 20, 'Lechong Kawali', 1, 200.00, 200.00, '0000-00-00', '0000-00-00', NULL, NULL, 'asddsa, Burol I, Dasmarinas, Cavite', 'delivery', NULL, 'full_payment', 200.00, 0.00, 'pending', 'pending', NULL, NULL, 'pending', NULL, NULL, NULL, NULL, '2026-02-01 13:53:22', '2026-02-01 13:53:22', NULL, NULL, 'cs_zj9h66cCK5epBrUjjFKCXUp6', NULL),
(32, 6, 20, 'Lechong Kawali', 1, 200.00, 200.00, '0000-00-00', '0000-00-00', NULL, NULL, 'asddsa, Burol I, Dasmarinas, Cavite', 'delivery', NULL, 'full_payment', 200.00, 0.00, 'pending', 'paid', NULL, '2026-02-01 21:57:12', 'confirmed', NULL, NULL, NULL, NULL, '2026-02-01 13:55:52', '2026-02-01 13:57:12', NULL, NULL, 'cs_c6BW89XxcrwTfN1S8KTpLUFT', NULL),
(33, 9, 1, 'Whole Lechon (10-12 kg)', 1, 3500.00, 3500.00, '0000-00-00', '0000-00-00', NULL, NULL, '123, Taywanak, Alfonso, Cavite', 'delivery', NULL, 'full_payment', 3500.00, 0.00, 'pending', 'paid', NULL, '2026-02-16 23:16:07', 'confirmed', NULL, NULL, NULL, '', '2026-02-16 15:15:55', '2026-02-17 11:29:20', NULL, NULL, 'cs_589eacc403798487076d456d', NULL),
(34, 9, 4, 'Quarter Lechon (2-3 kg)', 3, 1100.00, 3300.00, '0000-00-00', '0000-00-00', NULL, NULL, '123, Bancal, Carmona, Cavite', 'delivery', NULL, 'downpayment', 990.00, 2310.00, 'paid', 'pending', '2026-02-17 20:45:48', NULL, 'cancelled', 'asdasd', '2026-02-24 23:59:21', NULL, NULL, '2026-02-17 12:45:36', '2026-02-24 15:59:21', NULL, NULL, 'cs_8da513ce1f92b9dce6f0102c', NULL),
(35, 9, 7, 'Dinuguan (1 kg)', 1, 300.00, 300.00, '0000-00-00', '0000-00-00', NULL, NULL, '123, Poblacion 1A, Carmona, Cavite', 'delivery', NULL, 'full_payment', 300.00, 0.00, 'pending', 'paid', NULL, '2026-02-17 20:48:55', 'confirmed', NULL, NULL, NULL, NULL, '2026-02-17 12:48:42', '2026-02-17 12:48:55', NULL, NULL, 'cs_e7b66d60810a88bc9358c83f', NULL),
(36, 9, 6, 'Lechon Paksiw (1 kg)', 3, 350.00, 1050.00, '0000-00-00', '0000-00-00', NULL, NULL, '123, Macario Dacon, General Mariano Alvarez, Cavite', 'delivery', NULL, 'full_payment', 1050.00, 0.00, 'pending', 'paid', NULL, '2026-02-17 22:02:03', 'confirmed', NULL, NULL, NULL, NULL, '2026-02-17 14:01:53', '2026-02-17 14:02:03', NULL, NULL, 'cs_3297a59dbaccd717444550b6', NULL),
(37, 9, 1, 'Whole Lechon (10-12 kg)', 3, 3500.00, 10500.00, '0000-00-00', '0000-00-00', NULL, NULL, '123, Poblacion 1C, Carmona, Cavite', 'delivery', NULL, 'full_payment', 10500.00, 0.00, 'pending', 'paid', NULL, '2026-02-17 22:06:53', 'confirmed', NULL, NULL, NULL, NULL, '2026-02-17 14:06:39', '2026-02-17 14:06:53', NULL, NULL, 'cs_843aa8e379a3e115966880cb', NULL),
(38, 9, 3, 'Half Lechon (5-6 kg)', 2, 1900.00, 3800.00, '0000-00-00', '0000-00-00', NULL, NULL, '123, Taywanak, Alfonso, Cavite', 'delivery', NULL, 'full_payment', 3800.00, 0.00, 'pending', 'paid', NULL, '2026-02-17 22:10:27', 'confirmed', NULL, NULL, NULL, NULL, '2026-02-17 14:10:17', '2026-02-17 14:10:27', NULL, NULL, 'cs_b3312ae1196d85d3d9855aa0', NULL),
(39, 9, 1, 'Whole Lechon (10-12 kg)', 2, 3500.00, 7000.00, '0000-00-00', '2026-02-19', '6:00 PM', NULL, '123, Koronel Jose P. Elises, General Mariano Alvarez, Cavite', 'delivery', NULL, 'full_payment', 7000.00, 0.00, 'pending', 'paid', NULL, '2026-02-17 22:27:38', 'confirmed', NULL, NULL, NULL, NULL, '2026-02-17 14:27:29', '2026-02-17 14:27:38', NULL, NULL, 'cs_722a78fdc64e96f11ce48758', NULL),
(40, 9, 7, 'Dinuguan (1 kg)', 2, 300.00, 600.00, '0000-00-00', '2026-02-19', '12:00 PM', NULL, '123, Taywanak, Alfonso, Cavite', 'delivery', NULL, 'full_payment', 600.00, 0.00, 'pending', 'paid', NULL, '2026-02-17 22:45:31', 'completed', NULL, NULL, NULL, '', '2026-02-17 14:45:20', '2026-02-17 15:01:52', NULL, NULL, 'cs_938fc6d6594762bcbaeeb025', NULL),
(41, 9, 1, 'Whole Lechon (10-12 kg)', 1, 3500.00, 3500.00, '0000-00-00', '2026-02-19', '7:00 PM', NULL, '123, Upli, Alfonso, Cavite', 'delivery', NULL, 'full_payment', 3500.00, 0.00, 'pending', 'paid', NULL, '2026-02-17 22:54:07', 'cancelled', 'kjh', '2026-02-24 20:41:35', NULL, NULL, '2026-02-17 14:53:57', '2026-02-24 12:41:35', NULL, NULL, 'cs_111ca9127574bd58e6644fc6', NULL),
(42, 9, 4, 'Whole Lechon (X-Large)', 2, 24900.00, 49800.00, '0000-00-00', '2026-03-20', '12:00 PM', NULL, 'san marino city, Salawag, Dasmarinas, Cavite', 'delivery', NULL, 'downpayment', 14940.00, 34860.00, 'paid', 'paid', '2026-03-17 22:16:27', NULL, 'pending', NULL, NULL, NULL, NULL, '2026-03-17 14:16:16', '2026-03-17 14:19:54', NULL, NULL, 'cs_f69dd6b756e38b250ddc3d27', NULL),
(43, 9, 27, 'Whole Lechon (Jumbo)', 1, 30900.00, 30900.00, '0000-00-00', '2026-03-18', '12:00 PM', NULL, 'san marino city, Salawag, Dasmarinas, Cavite', 'delivery', NULL, 'downpayment', 9270.00, 21630.00, 'paid', 'pending', '2026-03-18 10:00:11', NULL, 'pending', NULL, NULL, NULL, NULL, '2026-03-18 01:59:59', '2026-03-18 02:00:11', NULL, NULL, 'cs_d5168965c2eb60502ce00616', NULL),
(44, 9, 4, 'Whole Lechon (X-Large)', 1, 24900.00, 24900.00, '0000-00-00', '2026-03-18', '6:00 PM', NULL, 'san marino city, Sulsugin, Alfonso, Cavite', 'delivery', NULL, 'full_payment', 24900.00, 0.00, 'pending', 'paid', NULL, '2026-03-18 10:44:11', 'confirmed', NULL, NULL, NULL, NULL, '2026-03-18 02:43:57', '2026-03-18 02:44:11', NULL, NULL, 'cs_4b13a4790fc1c1286f4e376b', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `pre_order_notifications`
--

CREATE TABLE `pre_order_notifications` (
  `id` int(11) NOT NULL,
  `pre_order_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `notification_type` enum('confirmation','payment_reminder','ready_for_pickup','cancellation','completion') NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `email_sent` tinyint(1) DEFAULT 0,
  `sms_sent` tinyint(1) DEFAULT 0,
  `sent_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pre_order_notifications`
--

INSERT INTO `pre_order_notifications` (`id`, `pre_order_id`, `user_id`, `notification_type`, `title`, `message`, `email_sent`, `sms_sent`, `sent_at`, `created_at`) VALUES
(1, 1, 9, 'confirmation', 'Pre-Order Confirmation', 'Your pre-order for Whole Lechon (10-12 kg) has been received. Total: ₱3,500.00', 0, 0, NULL, '2026-01-22 16:38:17'),
(2, 2, 9, 'confirmation', 'Pre-Order Confirmation', 'Your pre-order for Whole Lechon (10-12 kg) has been received. Total: ₱3,500.00', 0, 0, NULL, '2026-01-22 16:38:34'),
(3, 3, 9, 'confirmation', 'Pre-Order Confirmation', 'Your pre-order for Whole Lechon (10-12 kg) has been received. Total: ₱3,500.00', 0, 0, NULL, '2026-01-22 16:39:33'),
(4, 4, 9, 'confirmation', 'Pre-Order Confirmation', 'Your pre-order for Whole Lechon (10-12 kg) has been received. Total: ₱3,500.00', 0, 0, NULL, '2026-01-22 16:40:24'),
(5, 5, 9, 'confirmation', 'Pre-Order Confirmation', 'Your pre-order for Whole Lechon (10-12 kg) has been received. Total: ₱3,500.00', 0, 0, NULL, '2026-01-22 16:43:30'),
(6, 6, 9, 'confirmation', 'Pre-Order Confirmation', 'Your pre-order for Dinuguan (1 kg) has been received. Total: ₱300.00', 0, 0, NULL, '2026-01-22 16:53:21'),
(7, 7, 9, 'confirmation', 'Pre-Order Confirmation', 'Your pre-order for Dinuguan (1 kg) has been received. Total: ₱300.00', 0, 0, NULL, '2026-01-22 16:55:51');

-- --------------------------------------------------------

--
-- Table structure for table `pre_order_payments`
--

CREATE TABLE `pre_order_payments` (
  `id` int(11) NOT NULL,
  `pre_order_id` int(11) NOT NULL,
  `payment_type` enum('downpayment','final_payment') NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `transaction_id` varchar(255) DEFAULT NULL,
  `payment_status` enum('pending','paid','failed','refunded') DEFAULT 'pending',
  `payment_gateway` enum('paymongo','bank_transfer','cash') DEFAULT 'paymongo',
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pre_order_payments`
--

INSERT INTO `pre_order_payments` (`id`, `pre_order_id`, `payment_type`, `amount`, `payment_method`, `transaction_id`, `payment_status`, `payment_gateway`, `paid_at`, `created_at`, `updated_at`) VALUES
(1, 4, 'final_payment', 3500.00, NULL, 'cs_r1KaMEmMCVwjQ13VLSp4HJzK', 'pending', 'paymongo', NULL, '2026-01-22 16:40:36', '2026-01-22 16:40:36'),
(2, 4, 'final_payment', 3500.00, NULL, 'cs_DRrTgWKRytGSrU4mvKUSAgLF', 'pending', 'paymongo', NULL, '2026-01-22 16:41:17', '2026-01-22 16:41:17'),
(3, 4, 'final_payment', 3500.00, 'cash', 'CASH-4-1769100195', 'paid', 'cash', '2026-01-23 00:43:15', '2026-01-22 16:43:15', '2026-01-22 16:43:15'),
(4, 5, 'final_payment', 3500.00, NULL, 'cs_QvPBoa2VwsigsEEeYbrKsBBJ', 'paid', 'paymongo', '2026-01-23 00:43:46', '2026-01-22 16:43:36', '2026-01-22 16:43:46'),
(5, 7, 'final_payment', 300.00, NULL, 'cs_5HeAPZef8cTYnsqhHD7daHNS', 'paid', 'paymongo', '2026-01-23 01:04:34', '2026-01-22 16:56:04', '2026-01-22 17:04:34'),
(6, 6, 'final_payment', 300.00, NULL, 'cs_SKJnJFt4VvfTg5Wpniht5Naq', 'paid', 'paymongo', '2026-01-23 01:21:34', '2026-01-22 17:21:24', '2026-01-22 17:21:34'),
(7, 23, 'final_payment', 300.00, NULL, 'cs_Qq4RWsfwUhH45tBx2JG1471z', 'paid', 'paymongo', '2026-01-27 23:48:41', '2026-01-27 15:48:33', '2026-01-27 15:48:41'),
(8, 42, 'final_payment', 49800.00, NULL, 'cs_571f4ce314031bae99054e99', 'paid', 'paymongo', '2026-03-17 22:19:54', '2026-03-17 14:19:41', '2026-03-17 14:19:54');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `product_id` varchar(20) NOT NULL,
  `seller_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock` int(11) NOT NULL DEFAULT 0 COMMENT 'Master stock count',
  `labor_cost` decimal(10,2) NOT NULL DEFAULT 0.00,
  `category` varchar(50) NOT NULL,
  `image` varchar(100) DEFAULT NULL,
  `sizes` text DEFAULT NULL,
  `addons` text DEFAULT NULL,
  `weight_info` varchar(100) DEFAULT NULL,
  `pax_info` varchar(100) DEFAULT NULL,
  `lead_time_hours` int(11) NOT NULL DEFAULT 24 COMMENT 'Minimum hours notice required for pre-order',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_archived` tinyint(1) DEFAULT 0,
  `avg_rating` decimal(3,2) NOT NULL DEFAULT 0.00,
  `review_count` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `product_id`, `seller_id`, `name`, `description`, `price`, `stock`, `labor_cost`, `category`, `image`, `sizes`, `addons`, `weight_info`, `pax_info`, `lead_time_hours`, `is_active`, `created_at`, `updated_at`, `is_archived`, `avg_rating`, `review_count`) VALUES
(1, 'wl-001', 1, 'Whole Lechon (Large)', 'Perfect for large gatherings and celebrations. Serves 50+ people.', 21900.00, 10, 0.00, 'Whole Lechon', 'uploads/products/1773731101_69b8fd1d0eb94.jpg', NULL, NULL, '16-20 kg', '50+ pax', 24, 1, '2026-01-15 08:42:00', '2026-03-25 14:23:05', 0, 5.00, 1),
(2, 'wl-002', 1, 'Whole Lechon (Medium)', '', 17900.00, 10, 5.00, 'Whole Lechon', 'uploads/products/1773731348_69b8fe14369af.jpg', NULL, NULL, '12-15 kg', '30-50 pax', 24, 1, '2026-01-15 08:42:00', '2026-03-25 14:23:05', 0, 0.00, 0),
(3, 'lp-001', 1, 'Whole Lechon (Small)', '', 14900.00, 10, 0.00, 'Whole Lechon', 'uploads/products/1773731393_69b8fe4196f72.jpg', NULL, NULL, '8-11 kg', '20-25 pax', 24, 1, '2026-01-15 08:42:00', '2026-03-25 14:23:05', 0, 0.00, 0),
(4, 'lp-002', 1, 'Whole Lechon (X-Large)', '', 24900.00, 10, 0.00, 'Whole Lechon', 'uploads/products/1773731442_69b8fe725a855.jpg', NULL, NULL, '21-25 kg', '50+ pax', 24, 1, '2026-01-15 08:42:00', '2026-03-25 14:23:05', 0, 0.00, 0),
(5, 'lp-003', 1, 'Lechon Belly (1kg)', 'Crispy skin with tender meat. Serves 4-6 people.', 650.00, 10, 0.00, 'Lechon Belly', 'uploads/products/1773731574_69b8fef6a5cc3.jpg', NULL, NULL, '1 kg', '4-6 pax', 24, 1, '2026-01-15 08:42:00', '2026-03-25 14:23:05', 0, 0.00, 0),
(6, 'od-001', 1, 'Lechon Paksiw (Tray)', 'Savory lechon cooked in vinegar and spices.', 998.00, 10, 0.00, 'Platters', 'uploads/products/1773731700_69b8ff743fde7.jpg', NULL, NULL, '1-2 kg', '8-10 pax', 24, 1, '2026-01-15 08:42:00', '2026-03-25 14:23:05', 0, 0.00, 0),
(7, 'od-002', 1, 'Lechon Dinuguan (Tray)', 'Rich pork blood stew with vinegar and chili.', 998.00, 10, 0.00, 'Platters', 'uploads/products/1773731748_69b8ffa47a3a5.jpg', NULL, NULL, '1-2 kg', '8-10 pax', 24, 1, '2026-01-15 08:42:00', '2026-03-25 14:23:05', 0, 0.00, 0),
(8, 'od-003', 1, 'Lechon Sisig (Tray)', 'Sizzling chopped lechon with onions and chili.', 898.00, 10, 0.00, 'Platters', 'uploads/products/1773731810_69b8ffe20dddb.jpg', NULL, NULL, '1kg', '8-10 pax', 24, 1, '2026-01-15 08:42:00', '2026-03-25 14:23:05', 0, 0.00, 0),
(9, 'sd-001', 1, 'Rice', 'Steamed Rice.', 35.00, 10, 0.00, 'Rice Meals', 'uploads/products/1773731903_69b9003f4cded.jpg', NULL, NULL, '150g', '1 pax', 24, 1, '2026-01-15 08:42:00', '2026-03-25 14:23:05', 0, 0.00, 0),
(10, 'sd-002', 1, 'Plain Rice (1 kg)', 'Steamed white rice.', 100.00, 0, 0.00, 'Rice & Side Dishes', 'rice.jpg', NULL, NULL, '1 kg', 'Serves 4-6 people', 24, 0, '2026-01-15 08:42:00', '2026-03-17 07:18:30', 1, 0.00, 0),
(11, 'sd-003', 1, 'Atchara', 'Pickled green papaya side dish.', 120.00, 10, 5.00, 'Sides', 'uploads/products/1773731950_69b9006e2e472.jpg', NULL, NULL, '200g', '2-3 pax', 24, 1, '2026-01-15 08:42:00', '2026-03-25 14:23:05', 0, 5.00, 5),
(12, 'ex-001', 1, 'Lechon Sauce (250ml)', 'Our signature sweet and savory liver sauce.', 50.00, 10, 0.00, 'Sides', 'uploads/products/1773732052_69b900d4cab20.jpg', NULL, NULL, '250ml', '', 24, 1, '2026-01-15 08:42:00', '2026-03-25 14:23:05', 0, 0.00, 0),
(13, 'ex-002', 1, 'Soy Sauce with Calamansi', 'Perfect dipping sauce for lechon.', 30.00, 10, 0.00, 'Sides', 'uploads/products/1773732069_69b900e50a3d4.jpg', NULL, NULL, '250ml', '', 24, 1, '2026-01-15 08:42:00', '2026-03-25 14:23:05', 0, 0.00, 0),
(14, '', 1, 'Lechon Kawali (Tray)', 'sarap to promise.', 850.00, 10, 0.00, 'Whole Lechon', 'uploads/products/1773730979_69b8fca383ac6.jpg', NULL, NULL, '1kg', '4-6 pax', 24, 1, '2026-01-22 16:16:49', '2026-03-25 14:23:05', 0, 0.00, 0),
(17, 'prod-9ae2e9', 1, 'Lechon Leg', 'asdasd asder', 240.00, 0, 0.00, 'Pork', 'uploads/products/1769409384_69770b6876b4d.png', NULL, NULL, '2kg', '2', 24, 0, '2026-01-26 06:36:24', '2026-02-01 11:55:42', 1, 0.00, 0),
(18, 'prod-8dc623', 10, 'Lydia Pork Chao', 'asdasd', 240.00, 0, 0.00, 'Pork', 'uploads/products/1769411913_697715493b093.png', NULL, NULL, '2kg', '2', 24, 0, '2026-01-26 07:18:33', '2026-02-01 11:55:09', 1, 0.00, 0),
(19, 'prod-70ff44', 11, 'Linda Lechon tie', '1pc of Lechon tie with Rice', 160.00, 0, 0.00, 'Tie', 'uploads/products/1769515327_6978a93fe72cf.png', NULL, NULL, '1', '1', 24, 0, '2026-01-27 12:02:07', '2026-02-01 11:55:37', 1, 0.00, 0),
(20, 'prod-7f209e', NULL, 'Lechong Kawali', 'Masarap to pramis.', 200.00, 0, 0.00, 'Fried', 'uploads/products/1769945320_697f38e89482e.png', NULL, NULL, '100g', 'Serves 1-2 persons', 24, 0, '2026-02-01 11:28:40', '2026-02-16 15:40:55', 1, 0.00, 0),
(21, 'prod-1b8198', NULL, 'Lechon Panis (Tray)', 'Sarap to promise.', 850.00, 10, 0.00, 'Whole Lechon', 'uploads/products/1773730928_69b8fc70a8a4a.jpg', NULL, NULL, '1kg', '4-6 pax', 24, 1, '2026-02-26 15:14:44', '2026-03-25 14:23:05', 0, 0.00, 0),
(22, 'prod-584793', NULL, 'Lechon Belly (500g)', '', 550.00, 10, 0.00, 'Lechon Belly', 'uploads/products/1773731604_69b8ff1499f12.jpg', NULL, NULL, '500g', '2-3 pax', 24, 1, '2026-03-17 07:13:24', '2026-03-25 14:23:05', 0, 0.00, 0),
(23, 'prod-9690d7', NULL, 'Leche Plan', '', 150.00, 10, 0.00, 'Desserts', 'uploads/products/1773732149_69b90135798b7.jpg', NULL, NULL, '250g', '2-3 pax', 24, 1, '2026-03-17 07:22:29', '2026-03-25 14:23:05', 0, 0.00, 0),
(24, 'prod-477852', NULL, 'Graham Mango', '', 150.00, 10, 0.00, 'Desserts', 'uploads/products/1773732179_69b90153be426.jpg', NULL, NULL, '100g', '2-3 pax', 24, 1, '2026-03-17 07:22:59', '2026-03-25 14:23:05', 0, 0.00, 0),
(25, 'prod-042df3', NULL, 'Bananaqtie', '', 50.00, 10, 0.00, 'Desserts', 'uploads/products/1773732211_69b90173be8df.jpg', NULL, NULL, '100g', '2-3 pax', 24, 1, '2026-03-17 07:23:31', '2026-03-25 14:23:05', 0, 0.00, 0),
(26, 'prod-1386b2', NULL, 'Cochinillo', '', 10900.00, 10, 0.00, 'Whole Lechon', 'uploads/products/1773732340_69b901f4980cc.jpg', NULL, NULL, '2-3 kg', '8-10 pax', 24, 1, '2026-03-17 07:25:40', '2026-03-25 14:23:05', 0, 5.00, 3),
(27, 'prod-0aed6c', NULL, 'Whole Lechon (Jumbo)', '', 30900.00, 10, 0.00, 'Whole Lechon', 'uploads/products/1773732387_69b90223c584c.jpg', NULL, NULL, '26-30 kg', '50+ pax', 24, 1, '2026-03-17 07:26:27', '2026-03-25 14:23:05', 0, 0.00, 0);

-- --------------------------------------------------------

--
-- Table structure for table `product_demand_forecasts`
--

CREATE TABLE `product_demand_forecasts` (
  `forecast_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `forecast_date` date NOT NULL,
  `predicted_quantity` decimal(10,2) DEFAULT NULL,
  `predicted_revenue` decimal(10,2) DEFAULT NULL,
  `confidence_level` decimal(5,2) DEFAULT 0.80,
  `trend` enum('up','down','stable') DEFAULT 'stable',
  `trend_strength` decimal(5,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `product_reviews`
--

CREATE TABLE `product_reviews` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(1) NOT NULL COMMENT 'Overall rating 1-5',
  `comment` text DEFAULT NULL,
  `is_approved` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_reviews`
--

INSERT INTO `product_reviews` (`id`, `order_id`, `product_id`, `user_id`, `rating`, `comment`, `is_approved`, `created_at`) VALUES
(1, 79, 11, 9, 5, '123', 1, '2026-02-24 12:19:44'),
(2, 81, 11, 9, 5, 'asd', 1, '2026-02-24 12:36:26'),
(3, 77, 1, 9, 5, 'sarap tol!', 1, '2026-02-24 14:39:54'),
(4, 85, 11, 9, 5, '', 1, '2026-02-26 15:15:49'),
(5, 99, 11, 1, 5, 'sarapppp', 1, '2026-03-17 06:52:49'),
(6, 102, 11, 9, 5, 'sarap', 1, '2026-03-17 13:58:49'),
(7, 104, 26, 9, 5, '', 1, '2026-03-23 17:07:12'),
(8, 106, 26, 9, 5, '', 1, '2026-03-23 17:47:11'),
(9, 107, 26, 9, 5, '', 1, '2026-03-23 17:54:42');

-- --------------------------------------------------------

--
-- Table structure for table `proof_of_delivery`
--

CREATE TABLE `proof_of_delivery` (
  `id` int(11) NOT NULL,
  `tracking_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `driver_id` int(11) NOT NULL,
  `photo_path` varchar(255) NOT NULL,
  `signature_path` varchar(255) DEFAULT NULL,
  `location_latitude` decimal(10,8) DEFAULT NULL,
  `location_longitude` decimal(11,8) DEFAULT NULL,
  `delivery_condition` varchar(50) DEFAULT 'good',
  `delivery_time` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `proof_of_delivery`
--

INSERT INTO `proof_of_delivery` (`id`, `tracking_id`, `order_id`, `driver_id`, `photo_path`, `signature_path`, `location_latitude`, `location_longitude`, `delivery_condition`, `delivery_time`) VALUES
(1, 4, 99, 18, 'proof_of_delivery/POD_ORD-20260317-69B8EA7_eed154542951afbd8eab27b3d9628b5f.jpg', 'proof_of_delivery/SIG_99_326ebd5da48a4166c162d1de20525c8a.png', 14.32470875, 120.98059100, 'good', '2026-03-17 07:30:03'),
(2, 5, 100, 18, 'proof_of_delivery/POD_ORD-20260317-69B9049_5a87fa2fdc8ba8c05fc1702160473ca8.jpg', 'proof_of_delivery/SIG_100_bc6c331d45ad1135059bab9dccbeaa8b.png', 14.32470875, 120.98059100, 'good', '2026-03-17 13:23:10'),
(3, 6, 101, 18, 'proof_of_delivery/POD_ORD-20260317-69B958F_fc0ea574e74fb98dde2b4142489da3a2.jpg', 'proof_of_delivery/SIG_101_d0d4ab947959f53a061c47aff0848c35.png', 14.32477650, 120.98059100, 'good', '2026-03-17 13:38:24'),
(4, 7, 102, 19, 'proof_of_delivery/POD_ORD-20260317-69B95DB_2dee74a68b354746aeb9bf27086c9d15.jpg', 'proof_of_delivery/SIG_102_be808fc56da1f7584b62ae794c579e36.png', 14.32478267, 120.98060014, 'good', '2026-03-17 13:58:33'),
(5, 8, 104, 19, 'proof_of_delivery/POD_ORD-20260324-69C1728_df42289d9a98a2b5c7b06d920ed63c0b.jpg', 'proof_of_delivery/SIG_104_7bbfbf9e9feca90f1daf765dc8487381.png', 14.32477625, 120.98059450, 'good', '2026-03-23 17:05:37'),
(6, 10, 106, 19, 'proof_of_delivery/POD_ORD-20260324-69C17C1_42c18f08828197dcf44819f98eb2f523.jpg', 'proof_of_delivery/SIG_106_19d7ff1306c545505fff5d6c5ec1dc2b.png', 14.32477600, 120.98059800, 'good', '2026-03-23 17:46:54'),
(7, 11, 107, 19, 'proof_of_delivery/POD_ORD-20260324-69C17DF_37b38310fce4eab558d41c04847e8799.jpg', 'proof_of_delivery/SIG_107_5d3556f8874d445d0e066613be4ac4f2.png', 14.32477600, 120.98059800, 'good', '2026-03-23 17:54:35');

-- --------------------------------------------------------

--
-- Table structure for table `purchase_orders`
--

CREATE TABLE `purchase_orders` (
  `id` int(11) NOT NULL,
  `po_number` varchar(50) NOT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `order_date` date NOT NULL,
  `expected_delivery_date` date DEFAULT NULL,
  `total_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('draft','ordered','partially_received','completed','cancelled') NOT NULL DEFAULT 'draft',
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `pr_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `purchase_orders`
--

INSERT INTO `purchase_orders` (`id`, `po_number`, `supplier_id`, `order_date`, `expected_delivery_date`, `total_amount`, `status`, `notes`, `created_by`, `created_at`, `pr_id`) VALUES
(1, 'PO-20260226-D591', 1, '2026-02-26', '2026-02-27', 500.00, 'partially_received', 'asdasd', 9, '2026-02-26 14:41:16', NULL),
(2, 'PO-20260226-F13F', 1, '2026-02-26', NULL, 0.00, 'ordered', '', 9, '2026-02-26 15:01:53', 1);

-- --------------------------------------------------------

--
-- Table structure for table `purchase_order_items`
--

CREATE TABLE `purchase_order_items` (
  `id` int(11) NOT NULL,
  `purchase_order_id` int(11) NOT NULL,
  `material_id` int(11) NOT NULL,
  `quantity_ordered` decimal(10,2) NOT NULL,
  `quantity_received` decimal(10,2) NOT NULL DEFAULT 0.00,
  `unit_cost` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `purchase_order_items`
--

INSERT INTO `purchase_order_items` (`id`, `purchase_order_id`, `material_id`, `quantity_ordered`, `quantity_received`, `unit_cost`) VALUES
(1, 1, 3, 50.00, 0.00, 10.00),
(2, 2, 3, 5.00, 0.00, 0.00),
(3, 2, 3, 2.00, 0.00, 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `purchase_requisitions`
--

CREATE TABLE `purchase_requisitions` (
  `id` int(11) NOT NULL,
  `pr_number` varchar(50) NOT NULL,
  `requested_by` int(11) NOT NULL,
  `request_date` date NOT NULL,
  `status` enum('pending','approved','rejected','po_created') DEFAULT 'pending',
  `approved_by` int(11) DEFAULT NULL,
  `approval_date` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `purchase_requisitions`
--

INSERT INTO `purchase_requisitions` (`id`, `pr_number`, `requested_by`, `request_date`, `status`, `approved_by`, `approval_date`, `notes`, `created_at`) VALUES
(1, 'PR-20260226-C3D9', 9, '2026-02-26', 'po_created', 9, '2026-02-26 23:01:42', 'asd', '2026-02-26 15:00:07');

-- --------------------------------------------------------

--
-- Table structure for table `purchase_requisition_items`
--

CREATE TABLE `purchase_requisition_items` (
  `id` int(11) NOT NULL,
  `pr_id` int(11) NOT NULL,
  `material_id` int(11) NOT NULL,
  `quantity_requested` decimal(10,2) NOT NULL,
  `estimated_cost` decimal(10,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `purchase_requisition_items`
--

INSERT INTO `purchase_requisition_items` (`id`, `pr_id`, `material_id`, `quantity_requested`, `estimated_cost`) VALUES
(1, 1, 3, 5.00, 0.00),
(2, 1, 3, 2.00, 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `refunds`
--

CREATE TABLE `refunds` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `cancellation_id` bigint(20) UNSIGNED NOT NULL,
  `refund_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `currency` char(3) NOT NULL DEFAULT 'PHP',
  `refund_status` enum('Refund Pending','Refund Approved','Refund Rejected','Refund Completed') NOT NULL DEFAULT 'Refund Pending',
  `computed_rule` enum('FULL','PARTIAL','NONE') DEFAULT NULL,
  `percentage` decimal(5,2) DEFAULT NULL,
  `processed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `processed_date` datetime DEFAULT NULL,
  `remarks` varchar(500) DEFAULT NULL,
  `payout_channel` varchar(40) DEFAULT NULL,
  `payout_reference` varchar(120) DEFAULT NULL,
  `payout_account_name` varchar(120) DEFAULT NULL,
  `payout_account_masked` varchar(80) DEFAULT NULL,
  `payout_proof` varchar(255) DEFAULT NULL,
  `payout_finance_signature` varchar(255) DEFAULT NULL,
  `payout_sent_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `refunds_reason` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `refunds`
--

INSERT INTO `refunds` (`id`, `cancellation_id`, `refund_amount`, `currency`, `refund_status`, `computed_rule`, `percentage`, `processed_by`, `processed_date`, `remarks`, `payout_channel`, `payout_reference`, `payout_account_name`, `payout_account_masked`, `payout_proof`, `payout_finance_signature`, `payout_sent_at`, `created_at`, `updated_at`, `refunds_reason`) VALUES
(1, 1, 120.00, 'PHP', 'Refund Pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-02-24 13:44:59', '2026-02-24 13:44:59', NULL),
(2, 2, 120.00, 'PHP', 'Refund Pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-02-24 13:45:08', '2026-02-24 13:45:08', NULL),
(3, 3, 120.00, 'PHP', 'Refund Pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-02-24 13:45:23', '2026-02-24 13:45:23', NULL),
(4, 4, 1050.00, 'PHP', 'Refund Pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-02-24 13:45:44', '2026-02-24 13:45:44', NULL),
(5, 5, 3920.00, 'PHP', 'Refund Pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-02-24 13:48:25', '2026-02-24 13:48:25', NULL),
(6, 6, 3920.00, 'PHP', 'Refund Approved', NULL, NULL, 9, '2026-02-24 23:12:41', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-02-24 14:08:27', '2026-02-24 15:12:41', NULL),
(7, 7, 120.00, 'PHP', 'Refund Pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-02-24 14:22:21', '2026-02-24 14:22:21', NULL),
(8, 8, 120.00, 'PHP', 'Refund Pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-02-24 14:22:25', '2026-02-24 14:22:25', NULL),
(9, 9, 120.00, 'PHP', 'Refund Pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-02-24 14:36:40', '2026-02-24 14:36:40', NULL),
(10, 10, 120.00, 'PHP', 'Refund Pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-02-24 14:36:44', '2026-02-24 14:36:44', NULL),
(11, 11, 120.00, 'PHP', 'Refund Pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-02-24 14:37:12', '2026-02-24 14:37:12', NULL),
(12, 12, 120.00, 'PHP', 'Refund Rejected', NULL, NULL, 9, '2026-02-24 23:02:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-02-24 14:37:54', '2026-02-24 15:02:00', NULL),
(13, 13, 14000.00, 'PHP', 'Refund Approved', NULL, NULL, 9, '2026-02-24 23:01:43', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-02-24 14:39:32', '2026-02-24 15:01:43', NULL),
(14, 14, 990.00, 'PHP', 'Refund Rejected', NULL, NULL, 9, '2026-02-25 01:13:22', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-02-24 15:59:21', '2026-02-24 17:13:22', NULL),
(15, 15, 123123.00, 'PHP', 'Refund Approved', NULL, NULL, 9, '2026-03-13 11:40:10', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-03-13 03:32:22', '2026-03-13 03:40:10', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `level` int(11) DEFAULT 0,
  `department_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`, `description`, `is_active`, `level`, `department_id`, `created_at`, `updated_at`) VALUES
(1, 'super_admin', 'System Owner - Full Access', 1, 100, NULL, '2026-02-06 09:11:09', '2026-02-06 09:11:09'),
(2, 'business_owner', 'Shop Owner - Can manage their business operations', 1, 80, NULL, '2026-02-06 09:11:09', '2026-02-06 09:11:09'),
(3, 'hr_manager', 'HR Manager - Manage employees, attendance, payroll', 1, 60, NULL, '2026-02-06 09:11:09', '2026-02-06 09:11:09'),
(4, 'operations_manager', 'Operations Manager - Manage orders, preorders, logistics', 1, 60, NULL, '2026-02-06 09:11:09', '2026-02-06 09:11:09'),
(5, 'finance_manager', 'Finance Manager - Manage finances and expenses', 1, 60, NULL, '2026-02-06 09:11:09', '2026-02-06 09:11:09'),
(6, 'inventory_manager', 'Inventory Manager - Manage inventory and materials', 1, 60, NULL, '2026-02-06 09:11:09', '2026-02-06 09:11:09'),
(7, 'driver', 'Delivery Driver - Assigned deliveries and status updates', 1, 20, NULL, '2026-02-06 09:11:09', '2026-02-06 09:11:09'),
(8, 'viewer', 'View-Only Access - Can view reports and data only', 1, 10, NULL, '2026-02-06 09:11:09', '2026-02-06 09:11:09');

-- --------------------------------------------------------

--
-- Table structure for table `role_permissions`
--

CREATE TABLE `role_permissions` (
  `role_id` int(11) NOT NULL,
  `permission_id` int(11) NOT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `role_permissions`
--

INSERT INTO `role_permissions` (`role_id`, `permission_id`, `assigned_at`) VALUES
(1, 1, '2026-03-25 05:59:02'),
(1, 2, '2026-03-25 05:59:02'),
(1, 3, '2026-03-25 05:59:02'),
(1, 4, '2026-03-25 05:59:02'),
(1, 5, '2026-03-25 05:59:02'),
(1, 6, '2026-03-25 05:59:02'),
(1, 7, '2026-03-25 05:59:02'),
(1, 8, '2026-03-25 05:59:02'),
(1, 9, '2026-03-25 05:59:02'),
(1, 10, '2026-03-25 05:59:02'),
(1, 11, '2026-03-25 05:59:02'),
(1, 12, '2026-03-25 05:59:02'),
(1, 13, '2026-03-25 05:59:02'),
(1, 14, '2026-03-25 05:59:02'),
(1, 15, '2026-03-25 05:59:02'),
(1, 16, '2026-03-25 05:59:02'),
(1, 17, '2026-03-25 05:59:02'),
(1, 18, '2026-03-25 05:59:02'),
(1, 19, '2026-03-25 05:59:02'),
(1, 20, '2026-03-25 05:59:02'),
(1, 21, '2026-03-25 05:59:02'),
(1, 22, '2026-03-25 05:59:02'),
(1, 23, '2026-03-25 05:59:02'),
(1, 24, '2026-03-25 05:59:02'),
(1, 25, '2026-03-25 05:59:02'),
(1, 26, '2026-03-25 05:59:02'),
(1, 27, '2026-03-25 05:59:02'),
(1, 28, '2026-03-25 05:59:02'),
(1, 29, '2026-03-25 05:59:02'),
(1, 30, '2026-03-25 05:59:02'),
(1, 31, '2026-03-25 05:59:02'),
(1, 32, '2026-03-25 05:59:02'),
(1, 33, '2026-03-25 05:59:02'),
(1, 34, '2026-03-25 05:59:02'),
(1, 35, '2026-03-25 05:59:02'),
(1, 37, '2026-03-25 05:59:02'),
(1, 38, '2026-03-25 05:59:02'),
(1, 39, '2026-03-25 05:59:02'),
(1, 40, '2026-03-25 05:59:02'),
(1, 41, '2026-03-25 05:59:02'),
(1, 42, '2026-03-25 05:59:02'),
(1, 43, '2026-03-25 05:59:02'),
(1, 44, '2026-03-25 05:59:02'),
(1, 45, '2026-03-25 05:59:02'),
(1, 46, '2026-03-25 05:59:02'),
(1, 47, '2026-03-25 05:59:02'),
(1, 48, '2026-03-25 05:59:02'),
(1, 49, '2026-03-25 05:59:02'),
(1, 50, '2026-03-25 05:59:02'),
(1, 51, '2026-03-25 05:59:02'),
(1, 52, '2026-03-25 05:59:02'),
(1, 53, '2026-03-25 05:59:02'),
(1, 54, '2026-03-25 05:59:02'),
(1, 55, '2026-03-25 05:59:02'),
(1, 56, '2026-03-25 05:59:02'),
(1, 57, '2026-03-25 05:59:02'),
(1, 58, '2026-03-25 05:59:02'),
(1, 59, '2026-03-25 05:59:02'),
(1, 60, '2026-03-25 05:59:02'),
(1, 61, '2026-03-25 05:59:02'),
(1, 62, '2026-03-25 05:59:02'),
(2, 1, '2026-02-06 09:11:09'),
(2, 2, '2026-02-06 09:11:09'),
(2, 3, '2026-02-06 09:11:09'),
(2, 4, '2026-02-06 09:11:09'),
(2, 5, '2026-02-06 09:11:09'),
(2, 8, '2026-02-06 09:11:09'),
(2, 9, '2026-02-06 09:11:09'),
(2, 10, '2026-02-06 09:11:09'),
(2, 13, '2026-02-06 09:11:09'),
(2, 14, '2026-02-06 09:11:09'),
(2, 15, '2026-02-06 09:11:09'),
(2, 17, '2026-02-06 09:11:09'),
(2, 18, '2026-02-06 09:11:09'),
(2, 19, '2026-02-06 09:11:09'),
(2, 23, '2026-02-06 09:11:09'),
(2, 24, '2026-02-06 09:11:09'),
(2, 25, '2026-02-06 09:11:09'),
(2, 26, '2026-02-06 09:11:09'),
(2, 27, '2026-02-06 09:11:09'),
(2, 28, '2026-02-06 09:11:09'),
(2, 30, '2026-02-06 09:11:09'),
(2, 37, '2026-02-06 09:11:09'),
(2, 45, '2026-02-06 09:11:09'),
(2, 47, '2026-02-06 09:11:09'),
(2, 49, '2026-02-06 09:11:09'),
(2, 50, '2026-02-06 09:11:09'),
(2, 51, '2026-02-06 09:11:09'),
(3, 1, '2026-02-06 09:11:09'),
(3, 30, '2026-02-06 09:11:09'),
(3, 31, '2026-02-06 09:11:09'),
(3, 32, '2026-02-06 09:11:09'),
(3, 33, '2026-02-06 09:11:09'),
(3, 34, '2026-02-06 09:11:09'),
(3, 35, '2026-02-06 09:11:09'),
(3, 37, '2026-02-06 09:11:09'),
(3, 38, '2026-02-06 09:11:09'),
(3, 39, '2026-02-06 09:11:09'),
(3, 40, '2026-02-06 09:11:09'),
(3, 41, '2026-02-06 09:11:09'),
(3, 42, '2026-02-06 09:11:09'),
(3, 43, '2026-02-06 09:11:09'),
(3, 44, '2026-02-06 09:11:09'),
(4, 1, '2026-02-06 09:11:09'),
(4, 3, '2026-02-06 09:11:09'),
(4, 4, '2026-02-06 09:11:09'),
(4, 5, '2026-02-06 09:11:09'),
(4, 7, '2026-02-06 09:11:09'),
(4, 8, '2026-02-06 09:11:09'),
(4, 9, '2026-02-06 09:11:09'),
(4, 10, '2026-02-06 09:11:09'),
(4, 12, '2026-02-06 09:11:09'),
(4, 13, '2026-02-06 09:11:09'),
(4, 14, '2026-02-06 09:11:09'),
(4, 15, '2026-02-06 09:11:09'),
(4, 16, '2026-02-06 09:11:09'),
(5, 1, '2026-02-06 09:11:09'),
(5, 3, '2026-02-06 09:11:09'),
(5, 45, '2026-02-06 09:11:09'),
(5, 46, '2026-02-06 09:11:09'),
(5, 47, '2026-02-06 09:11:09'),
(5, 48, '2026-02-06 09:11:09'),
(6, 1, '2026-02-06 09:11:09'),
(6, 17, '2026-02-06 09:11:09'),
(6, 18, '2026-02-06 09:11:09'),
(6, 19, '2026-02-06 09:11:09'),
(6, 20, '2026-02-06 09:11:09'),
(6, 21, '2026-02-06 09:11:09'),
(6, 22, '2026-02-06 09:11:09'),
(6, 23, '2026-02-06 09:11:09'),
(6, 27, '2026-02-06 09:11:09'),
(7, 13, '2026-02-06 09:11:09'),
(7, 15, '2026-02-06 09:11:09'),
(8, 1, '2026-02-06 09:11:09'),
(8, 2, '2026-02-06 09:11:09'),
(8, 3, '2026-02-06 09:11:09'),
(8, 8, '2026-02-06 09:11:09'),
(8, 13, '2026-02-06 09:11:09'),
(8, 17, '2026-02-06 09:11:09'),
(8, 21, '2026-02-06 09:11:09'),
(8, 23, '2026-02-06 09:11:09'),
(8, 27, '2026-02-06 09:11:09'),
(8, 29, '2026-02-06 09:11:09'),
(8, 30, '2026-02-06 09:11:09'),
(8, 34, '2026-02-06 09:11:09'),
(8, 37, '2026-02-06 09:11:09'),
(8, 39, '2026-02-06 09:11:09'),
(8, 41, '2026-02-06 09:11:09'),
(8, 43, '2026-02-06 09:11:09'),
(8, 45, '2026-02-06 09:11:09'),
(8, 47, '2026-02-06 09:11:09'),
(8, 49, '2026-02-06 09:11:09'),
(8, 54, '2026-02-06 09:11:09'),
(8, 56, '2026-02-06 09:11:09');

-- --------------------------------------------------------

--
-- Table structure for table `schedules`
--

CREATE TABLE `schedules` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `schedule_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `shift_type` enum('morning','afternoon','evening','night','full_day') DEFAULT 'full_day',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `schedules`
--

INSERT INTO `schedules` (`id`, `employee_id`, `schedule_date`, `start_time`, `end_time`, `shift_type`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 7, '2026-02-11', '11:16:00', '23:16:00', '', 9, '2026-02-10 15:16:30', '2026-02-10 15:16:30');

-- --------------------------------------------------------

--
-- Table structure for table `store_locations`
--

CREATE TABLE `store_locations` (
  `store_id` int(11) NOT NULL,
  `store_name` varchar(255) NOT NULL,
  `address` text NOT NULL,
  `city` varchar(100) NOT NULL,
  `province` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `email` varchar(100) NOT NULL,
  `opening_hours` text NOT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `store_locations`
--

INSERT INTO `store_locations` (`store_id`, `store_name`, `address`, `city`, `province`, `phone`, `email`, `opening_hours`, `latitude`, `longitude`, `is_active`) VALUES
(1, 'Main Branch - Makati', '123 Ayala Avenue', 'Makati', 'Metro Manila', '(02) 1234-5678', 'makati@lechondelights.com', '8:00 AM - 10:00 PM', 14.55472900, 121.02444500, 1),
(2, 'Quezon City Branch', '456 Tomas Morato Avenue', 'Quezon City', 'Metro Manila', '(02) 8765-4321', 'qc@lechondelights.com', '8:00 AM - 10:00 PM', 14.63291600, 121.03320300, 1),
(3, 'Alabang Branch', '789 Commerce Avenue', 'Muntinlupa', 'Metro Manila', '(02) 3456-7890', 'alabang@lechondelights.com', '8:00 AM - 10:00 PM', 14.42553300, 121.03948900, 1),
(4, 'Antipolo Branch', '101 Sumulong Highway', 'Antipolo', 'Rizal', '(02) 9876-5432', 'antipolo@lechondelights.com', '8:00 AM - 9:00 PM', 14.58976800, 121.17359900, 1);

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `contact_person` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `suppliers`
--

INSERT INTO `suppliers` (`id`, `name`, `contact_person`, `email`, `phone`, `address`, `created_at`) VALUES
(1, 'Onion ni bai', 'si bai', 'bai@gmail.com', '123123123', 'asd', '2026-02-26 14:32:48');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `user_type` enum('customer','admin','employee') DEFAULT 'customer',
  `role_id` int(11) DEFAULT NULL,
  `account_type` enum('individual','organization') DEFAULT 'individual',
  `business_name` varchar(200) DEFAULT NULL,
  `business_type` varchar(100) DEFAULT NULL,
  `business_registration` varchar(100) DEFAULT NULL,
  `website` varchar(200) DEFAULT NULL,
  `tax_id` varchar(50) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL,
  `reset_token` varchar(100) DEFAULT NULL,
  `reset_expires` timestamp NULL DEFAULT NULL,
  `oauth_provider` varchar(50) DEFAULT NULL,
  `oauth_provider_id` varchar(255) DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `remember_expires` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `email`, `password`, `full_name`, `phone`, `address`, `user_type`, `role_id`, `account_type`, `business_name`, `business_type`, `business_registration`, `website`, `tax_id`, `is_active`, `created_at`, `last_login`, `reset_token`, `reset_expires`, `oauth_provider`, `oauth_provider_id`, `remember_token`, `remember_expires`) VALUES
(1, 'admin@lechondelights.com', '123', 'Admin User', '09171234567', NULL, 'admin', 1, 'individual', NULL, NULL, NULL, NULL, NULL, 1, '2026-01-15 09:12:13', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(4, 'justineher0@gmail.com', '$2y$10$zdQWlPmslxrOa4Oy0GbkEeagVh3m7W53Pf/zIwaaYesQmERIMMTZ.', 'justine santos', '123', '', 'customer', NULL, 'individual', NULL, NULL, NULL, NULL, NULL, 1, '2026-01-15 15:04:39', '2026-03-19 06:45:33', NULL, NULL, NULL, NULL, NULL, NULL),
(5, 'justinehero1@gmail.com', '$2y$10$Ej0nCgQ6sIT.WBySDE/1Ru23SstzBpQt..joZqScEA5EBLe79QANu', 'justine santos', '09917471283', 'adsasd', 'customer', NULL, 'individual', '', '', '', '', '', 1, '2026-01-15 16:20:24', '2026-01-15 17:06:37', NULL, NULL, NULL, NULL, NULL, NULL),
(6, 'adminaccount@gmail.com', '$2y$10$4LM1uYCQIt.u3gcHEYMJm.JIdjQZuZC4m./IQFWJIfdiP9M2go8Ce', 'Local Admin', '09123456789', 'asdasdasdasd', 'admin', 1, 'individual', '', '', '', '', '', 1, '2026-01-18 10:43:09', '2026-02-24 17:19:53', NULL, NULL, NULL, NULL, NULL, NULL),
(8, 'useraccount2@gmail.com', '$2y$10$DaONyE3FoK7fKNne1Quoz.zqZJX68Si922qJaVutD3815xx9Esj/a', 'Local Two', '09123456789', 'asd', 'customer', NULL, 'individual', '', '', '', '', '', 0, '2026-01-20 13:58:50', '2026-01-20 14:03:26', NULL, NULL, NULL, NULL, NULL, NULL),
(9, 'asd@gmail.com', '$2y$10$ON81s.bkWh1qXUh2G.B7FuuJifZ1cv4SmIe1eNCck/lVkwgw0M/ay', 'justine santos', '09917471283', 'taga dito lang sa tabi tabi boss.', 'admin', 1, 'individual', '', '', '', '', '', 1, '2026-01-22 07:13:26', '2026-03-27 03:16:08', NULL, NULL, NULL, NULL, NULL, NULL),
(10, 'useraccount@gmail.com', '$2y$10$Nsk86hdAkSrQXfXtm8RCXOr6iBI7FF/tJ47hv0LHTNhalj9IOq6M6', 'Local Account', '09123456789', 'asd asd dds d', 'customer', NULL, 'organization', 'Lydias', 'sole_proprietorship', '', '', '', 1, '2026-01-26 07:03:50', '2026-02-01 13:53:00', NULL, NULL, NULL, NULL, NULL, NULL),
(11, 'localone@gmail.com', '$2y$10$EE3zCP4CdI0HZvl9Ybn7se3h1IcNAWQZJWt8pxIqZatEWPoDgtQTO', 'Local One', '09123456789', 'asdasd asdasd asd', 'customer', NULL, 'organization', 'Linda', 'sole_proprietorship', '', '', '', 0, '2026-01-27 11:58:16', '2026-01-27 12:01:08', NULL, NULL, NULL, NULL, NULL, NULL),
(12, 'employee@gmail.colm', '$2y$10$o1uI.jrka8lxqpFQlnhoxuoc08Q1Np9Quzt9iGtRAGCBUghG7xjJ.', 'justine santos', '09917471283', 'Employee', 'employee', NULL, 'individual', '', '', '', '', '', 1, '2026-02-03 12:40:58', '2026-02-09 17:39:35', NULL, NULL, NULL, NULL, NULL, NULL),
(13, 'maria.ops@example.com', '*C350442FAD512B4A9ED73554F66FF544DE4E9A88', 'Maria Operations', '09123456789', NULL, 'employee', 4, 'individual', NULL, NULL, NULL, NULL, NULL, 1, '2026-02-06 10:20:22', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(14, 'employee@gmail.com', '$2y$10$ky9FXDLutX8OafM8ZMn9oeyfXGe6UeN73vhxdsSF0uLpW76FC2tsi', 'justine santos', '09917471283', NULL, 'employee', 3, 'individual', NULL, NULL, NULL, NULL, NULL, 1, '2026-02-06 10:26:32', '2026-03-13 05:42:16', NULL, NULL, NULL, NULL, NULL, NULL),
(15, 'asdasd@gmail.com', '$2y$10$0oy/teO9TRkBGGOEd9VFg.SfIz1pK8uyeBdh8DyZyqMIzqtuBzIf2', 'asd asd', '123123123', NULL, 'employee', 1, 'individual', NULL, NULL, NULL, NULL, NULL, 1, '2026-02-09 16:12:00', '2026-02-17 11:46:56', NULL, NULL, NULL, NULL, NULL, NULL),
(17, 'asdasdasd@gmail.com', '$2y$10$.SeVmrdX2fCfoShpR8ozkut.ZBK14RnYq1bmVJNtgpsFXkRCwdkS2', 'asdsad asdasd', '09926421200', 'blk 14 lot 3 brunei st.', 'customer', NULL, 'individual', '', '', '', '', '', 1, '2026-02-09 17:31:58', '2026-02-16 14:54:31', NULL, NULL, NULL, NULL, NULL, NULL),
(18, 'justinehero03@gmail.com', '$2y$10$83Z4uEC6XKH5z2NhIWVZiuUcKelOHzlP5CGq3Q.kat1hyrT8D5qJu', 'justine santos', '12345678901', NULL, 'employee', 7, 'individual', NULL, NULL, NULL, NULL, NULL, 1, '2026-02-10 14:11:30', '2026-03-25 14:35:18', NULL, NULL, NULL, NULL, NULL, NULL),
(19, 'bob.johnson@company.com', '$2y$10$atzlra3F9X8roH49EEj21ePgcwt6oJPPrrCTN22/XJWSmZcPeZqiS', 'Bob Johnson', NULL, NULL, 'employee', 8, 'individual', NULL, NULL, NULL, NULL, NULL, 1, '2026-02-10 14:39:27', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(26, 'localemployee@gmail.com', '$2y$10$otTN7BnYbMJNwK39dVE5TO9rQg.0DVqkzlbCN3lj.BEZrPf4gyaZO', 'Local Employee', '09987654321', NULL, 'employee', 4, 'individual', NULL, NULL, NULL, NULL, NULL, 1, '2026-02-12 06:51:46', '2026-02-16 14:46:48', NULL, NULL, NULL, NULL, NULL, NULL),
(27, 'localemployee2@gmail.com', '$2y$10$73NhEHRCKR09j9JVho6CEeWNHEHzL1Qb0wJh9mzFQkoRyatlQqvvi', 'Local Two Employee', '09912345678', NULL, 'employee', 4, 'individual', NULL, NULL, NULL, NULL, NULL, 1, '2026-02-12 07:13:42', '2026-02-16 14:47:01', NULL, NULL, NULL, NULL, NULL, NULL),
(28, 'asd123@gmail.com', '$2y$10$yQf3AyUFcEa9UtuP2RNtV.StibrHKi9XlAIO.Jpt7ws2tvjXluTmS', 'asd asd', '09917471283', 'asdasdasd', 'customer', NULL, 'individual', '', '', '', '', '', 1, '2026-02-17 10:21:19', '2026-03-25 14:35:39', NULL, NULL, NULL, NULL, NULL, NULL),
(29, 'asd123123@gmail.com', '$2y$10$eutPLU8V279GZ4s6e2p5IuusqMWzFCQV8bH2.aw9Vonu3BeisxAQ2', 'justine budoy', '09917471283', NULL, 'employee', 7, 'individual', NULL, NULL, NULL, NULL, NULL, 1, '2026-03-17 05:43:54', '2026-03-17 13:05:45', NULL, NULL, NULL, NULL, NULL, NULL),
(30, 'asdasd123123@gmail.com', '$2y$10$TUqhvtJNOGloIuc0ebi5XeK5K4i8iuEvPMR7t9zTB5LUBIof/EFGa', 'justine asdasd', '09917471283', NULL, 'employee', 7, 'individual', NULL, NULL, NULL, NULL, NULL, 1, '2026-03-17 13:49:25', '2026-03-23 17:04:48', NULL, NULL, NULL, NULL, NULL, NULL),
(31, 'justinehero033@gmail.com', '$2y$10$7JBps8TCdyHW4GzAJReQWOG6BJhMQlQLzWVv0D1aBVS4o.qLRGQlK', 'justine santos', '09917471283', 'asdasd', 'customer', NULL, 'organization', 'justine business', 'partnership', '', '', '', 1, '2026-03-23 18:06:44', '2026-03-25 14:26:16', NULL, NULL, NULL, NULL, NULL, NULL),
(32, 'asdasd222@gmail.com', '$2y$10$fSox0EyEH8VPpDzJYbo0NeJPqwtJtY9vu2uWO4uDuOiscOSbL4UuO', 'Justine asd asd', '09917471281', 'blk 14 lot 3 brunei st., Salawag, City of Dasmariñas, Cavite, CALABARZON', 'customer', NULL, 'individual', '', '', NULL, NULL, NULL, 1, '2026-03-25 17:29:42', NULL, NULL, NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user_permissions`
--

CREATE TABLE `user_permissions` (
  `permission_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `permission_key` varchar(100) NOT NULL,
  `permission_value` tinyint(1) DEFAULT 1,
  `granted_by` int(11) DEFAULT NULL,
  `granted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_permissions`
--

INSERT INTO `user_permissions` (`permission_id`, `user_id`, `permission_key`, `permission_value`, `granted_by`, `granted_at`) VALUES
(1, 1, 'view_dashboard', 1, NULL, '2026-03-11 05:22:18'),
(2, 1, 'create_decision', 1, NULL, '2026-03-11 05:22:18'),
(3, 1, 'modify_decision', 1, NULL, '2026-03-11 05:22:18'),
(4, 1, 'delete_decision', 1, NULL, '2026-03-11 05:22:18'),
(5, 1, 'view_reports', 1, NULL, '2026-03-11 05:22:18'),
(6, 1, 'export_data', 1, NULL, '2026-03-11 05:22:18'),
(7, 1, 'manage_users', 1, NULL, '2026-03-11 05:22:18'),
(8, 1, 'manage_settings', 1, NULL, '2026-03-11 05:22:18'),
(9, 1, 'view_audit_log', 1, NULL, '2026-03-11 05:22:18');

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_cancellations_refunds`
-- (See below for the actual view)
--
CREATE TABLE `v_cancellations_refunds` (
`cancellation_id` bigint(20) unsigned
,`user_id` bigint(20) unsigned
,`order_id` bigint(20) unsigned
,`reservation_id` bigint(20) unsigned
,`service_request_id` bigint(20) unsigned
,`reason` enum('Change of mind','Wrong order','Emergency','Other')
,`other_reason_text` varchar(500)
,`cancellation_date` datetime
,`cancellation_status` enum('Requested','Cancelled','Rejected')
,`refund_id` bigint(20) unsigned
,`refund_amount` decimal(12,2)
,`currency` char(3)
,`refund_status` enum('Refund Pending','Refund Approved','Refund Rejected','Refund Completed')
,`computed_rule` enum('FULL','PARTIAL','NONE')
,`percentage` decimal(5,2)
,`processed_by` bigint(20) unsigned
,`processed_date` datetime
,`remarks` varchar(500)
,`refund_created_at` timestamp
,`refund_updated_at` timestamp
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_chat_conversations_with_context`
-- (See below for the actual view)
--
CREATE TABLE `v_chat_conversations_with_context` (
`id` bigint(20) unsigned
,`customer_id` int(11)
,`assigned_agent_id` int(11)
,`order_id` int(11)
,`refund_id` bigint(20) unsigned
,`subject` varchar(255)
,`status` enum('open','in_progress','resolved','closed')
,`priority` enum('low','medium','high','urgent')
,`is_escalated` tinyint(1)
,`entity_type` enum('general','order','refund')
,`conversation_type` enum('support','order_tracking','refund_inquiry','complaint')
,`customer_name` varchar(100)
,`customer_email` varchar(255)
,`customer_phone` varchar(20)
,`agent_name` varchar(100)
,`order_number` varchar(20)
,`order_total` decimal(10,2)
,`order_status` enum('pending','confirmed','preparing','delivered','cancelled')
,`refund_status` enum('Refund Pending','Refund Approved','Refund Rejected','Refund Completed')
,`refund_amount` decimal(12,2)
,`message_count` bigint(21)
,`unread_customer_messages` bigint(21)
,`last_message_preview` varchar(100)
,`first_message_time` timestamp
,`last_message_time` timestamp
,`created_at` timestamp
,`updated_at` timestamp
);

-- --------------------------------------------------------

--
-- Table structure for table `whatif_scenarios`
--

CREATE TABLE `whatif_scenarios` (
  `scenario_id` int(11) NOT NULL,
  `recommendation_id` int(11) NOT NULL,
  `scenario_name` varchar(255) DEFAULT NULL,
  `base_option` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`base_option`)),
  `modified_option` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`modified_option`)),
  `parameter_changed` varchar(100) DEFAULT NULL,
  `original_value` text DEFAULT NULL,
  `new_value` text DEFAULT NULL,
  `base_score` decimal(5,2) DEFAULT NULL,
  `modified_score` decimal(5,2) DEFAULT NULL,
  `score_impact` decimal(5,2) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `work_centers`
--

CREATE TABLE `work_centers` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `daily_capacity` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `work_centers`
--

INSERT INTO `work_centers` (`id`, `name`, `daily_capacity`) VALUES
(1, 'Roasting Pit', 20),
(2, 'Kitchen Prep', 50);

-- --------------------------------------------------------

--
-- Structure for view `delivery_ratings`
--
DROP TABLE IF EXISTS `delivery_ratings`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `delivery_ratings`  AS SELECT `delivery_reviews`.`id` AS `id`, `delivery_reviews`.`order_id` AS `order_id`, `delivery_reviews`.`user_id` AS `user_id`, `delivery_reviews`.`rating` AS `rating`, `delivery_reviews`.`comment` AS `comment`, `delivery_reviews`.`created_at` AS `created_at` FROM `delivery_reviews` ;

-- --------------------------------------------------------

--
-- Structure for view `job_openings`
--
DROP TABLE IF EXISTS `job_openings`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `job_openings`  AS SELECT `job_positions`.`id` AS `id`, `job_positions`.`position_title` AS `position_title`, `job_positions`.`position_title` AS `job_title`, `job_positions`.`department_id` AS `department_id`, `job_positions`.`description` AS `description`, `job_positions`.`requirements` AS `requirements`, `job_positions`.`salary_range_min` AS `salary_range_min`, `job_positions`.`salary_range_max` AS `salary_range_max`, `job_positions`.`employment_type` AS `employment_type`, `job_positions`.`status` AS `status`, `job_positions`.`posted_date` AS `posted_date`, `job_positions`.`closing_date` AS `closing_date`, `job_positions`.`created_by` AS `created_by`, `job_positions`.`created_at` AS `created_at`, `job_positions`.`updated_at` AS `updated_at` FROM `job_positions` ;

-- --------------------------------------------------------

--
-- Structure for view `v_cancellations_refunds`
--
DROP TABLE IF EXISTS `v_cancellations_refunds`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_cancellations_refunds`  AS SELECT `c`.`id` AS `cancellation_id`, `c`.`user_id` AS `user_id`, `c`.`order_id` AS `order_id`, `c`.`reservation_id` AS `reservation_id`, `c`.`service_request_id` AS `service_request_id`, `c`.`reason` AS `reason`, `c`.`other_reason_text` AS `other_reason_text`, `c`.`cancellation_date` AS `cancellation_date`, `c`.`status` AS `cancellation_status`, `r`.`id` AS `refund_id`, `r`.`refund_amount` AS `refund_amount`, `r`.`currency` AS `currency`, `r`.`refund_status` AS `refund_status`, `r`.`computed_rule` AS `computed_rule`, `r`.`percentage` AS `percentage`, `r`.`processed_by` AS `processed_by`, `r`.`processed_date` AS `processed_date`, `r`.`remarks` AS `remarks`, `r`.`created_at` AS `refund_created_at`, `r`.`updated_at` AS `refund_updated_at` FROM (`cancellations` `c` left join `refunds` `r` on(`r`.`cancellation_id` = `c`.`id`)) ;

-- --------------------------------------------------------

--
-- Structure for view `v_chat_conversations_with_context`
--
DROP TABLE IF EXISTS `v_chat_conversations_with_context`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_chat_conversations_with_context`  AS SELECT `cc`.`id` AS `id`, `cc`.`customer_id` AS `customer_id`, `cc`.`assigned_agent_id` AS `assigned_agent_id`, `cc`.`order_id` AS `order_id`, `cc`.`refund_id` AS `refund_id`, `cc`.`subject` AS `subject`, `cc`.`status` AS `status`, `cc`.`priority` AS `priority`, `cc`.`is_escalated` AS `is_escalated`, `cc`.`entity_type` AS `entity_type`, `cc`.`conversation_type` AS `conversation_type`, `cu`.`full_name` AS `customer_name`, `cu`.`email` AS `customer_email`, `cu`.`phone` AS `customer_phone`, `au`.`full_name` AS `agent_name`, `o`.`order_number` AS `order_number`, `o`.`total_amount` AS `order_total`, `o`.`status` AS `order_status`, `r`.`refund_status` AS `refund_status`, `r`.`refund_amount` AS `refund_amount`, (select count(0) from `chat_messages` where `chat_messages`.`conversation_id` = `cc`.`id`) AS `message_count`, (select count(0) from `chat_messages` where `chat_messages`.`conversation_id` = `cc`.`id` and `chat_messages`.`is_read` = 0 and `chat_messages`.`sender_type` = 'customer') AS `unread_customer_messages`, (select substr(`chat_messages`.`message_text`,1,100) from `chat_messages` where `chat_messages`.`conversation_id` = `cc`.`id` order by `chat_messages`.`id` desc limit 1) AS `last_message_preview`, `cc`.`first_message_time` AS `first_message_time`, `cc`.`last_message_time` AS `last_message_time`, `cc`.`created_at` AS `created_at`, `cc`.`updated_at` AS `updated_at` FROM ((((`chat_conversations` `cc` left join `users` `cu` on(`cc`.`customer_id` = `cu`.`id`)) left join `users` `au` on(`cc`.`assigned_agent_id` = `au`.`id`)) left join `orders` `o` on(`cc`.`order_id` = `o`.`id`)) left join `refunds` `r` on(`cc`.`refund_id` = `r`.`id`)) ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_activity_user` (`user_id`),
  ADD KEY `idx_activity_entity` (`entity_type`,`entity_id`),
  ADD KEY `idx_activity_action` (`action`);

--
-- Indexes for table `anomaly_alerts`
--
ALTER TABLE `anomaly_alerts`
  ADD PRIMARY KEY (`alert_id`),
  ADD KEY `idx_type` (`alert_type`),
  ADD KEY `idx_level` (`alert_level`),
  ADD KEY `idx_status` (`resolved_at`),
  ADD KEY `idx_date` (`created_at`);

--
-- Indexes for table `api_tokens`
--
ALTER TABLE `api_tokens`
  ADD PRIMARY KEY (`token_id`),
  ADD UNIQUE KEY `token_hash` (`token_hash`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_expires` (`expires_at`),
  ADD KEY `idx_active` (`is_active`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_attendance` (`employee_id`,`attendance_date`),
  ADD KEY `idx_attendance_status` (`status`),
  ADD KEY `idx_attendance_date_status` (`attendance_date`,`hr_status`);

--
-- Indexes for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_action` (`action`),
  ADD KEY `idx_table` (`table_name`),
  ADD KEY `idx_date` (`created_at`),
  ADD KEY `idx_record` (`record_id`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `bill_of_materials`
--
ALTER TABLE `bill_of_materials`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `material_id` (`material_id`);

--
-- Indexes for table `business_events`
--
ALTER TABLE `business_events`
  ADD PRIMARY KEY (`event_id`),
  ADD KEY `idx_date` (`event_date`);

--
-- Indexes for table `cancellations`
--
ALTER TABLE `cancellations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_cxl_user` (`user_id`),
  ADD KEY `idx_cxl_order` (`order_id`),
  ADD KEY `idx_cxl_reservation` (`reservation_id`),
  ADD KEY `idx_cxl_service` (`service_request_id`),
  ADD KEY `idx_cxl_status_date` (`status`,`cancellation_date`);

--
-- Indexes for table `candidates`
--
ALTER TABLE `candidates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_application_number` (`application_number`),
  ADD KEY `position_id` (`position_id`);

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`cart_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `session_id` (`session_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `chat_activity_log`
--
ALTER TABLE `chat_activity_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_conversation_id` (`conversation_id`),
  ADD KEY `idx_activity_type` (`activity_type`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `chat_attachments`
--
ALTER TABLE `chat_attachments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `uploaded_by` (`uploaded_by`),
  ADD KEY `idx_message_id` (`message_id`);

--
-- Indexes for table `chat_conversations`
--
ALTER TABLE `chat_conversations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_customer_id` (`customer_id`),
  ADD KEY `idx_assigned_agent_id` (`assigned_agent_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_order_id` (`order_id`),
  ADD KEY `idx_refund_id` (`refund_id`),
  ADD KEY `idx_entity_type` (`entity_type`),
  ADD KEY `idx_conversation_type` (`conversation_type`);

--
-- Indexes for table `chat_conversation_metrics`
--
ALTER TABLE `chat_conversation_metrics`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_conversation` (`conversation_id`);

--
-- Indexes for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_conversation_id` (`conversation_id`),
  ADD KEY `idx_sender_id` (`sender_id`),
  ADD KEY `idx_is_read` (`is_read`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_referenced_order` (`referenced_order_id`),
  ADD KEY `idx_referenced_refund` (`referenced_refund_id`);

--
-- Indexes for table `chat_notifications`
--
ALTER TABLE `chat_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `conversation_id` (`conversation_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_is_read` (`is_read`);

--
-- Indexes for table `chat_quick_responses`
--
ALTER TABLE `chat_quick_responses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `agent_id` (`agent_id`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_is_global` (`is_global`);

--
-- Indexes for table `chat_read_receipts`
--
ALTER TABLE `chat_read_receipts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_message_reader` (`message_id`,`read_by_user_id`),
  ADD KEY `read_by_user_id` (`read_by_user_id`),
  ADD KEY `idx_message_id` (`message_id`);

--
-- Indexes for table `chat_refund_requests`
--
ALTER TABLE `chat_refund_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `conversation_id` (`conversation_id`),
  ADD KEY `requested_by` (`requested_by`),
  ADD KEY `processed_by` (`processed_by`),
  ADD KEY `idx_order_id` (`order_id`),
  ADD KEY `idx_refund_id` (`refund_id`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `chat_typing_indicators`
--
ALTER TABLE `chat_typing_indicators`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_conversation_user` (`conversation_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `customer_notifications`
--
ALTER TABLE `customer_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `is_read` (`is_read`);

--
-- Indexes for table `customer_notification_preferences`
--
ALTER TABLE `customer_notification_preferences`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `decisions_recommendations`
--
ALTER TABLE `decisions_recommendations`
  ADD PRIMARY KEY (`recommendation_id`),
  ADD KEY `idx_category` (`decision_category`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_date` (`recommendation_date`),
  ADD KEY `idx_priority` (`priority`),
  ADD KEY `idx_created_by` (`created_by`);

--
-- Indexes for table `decision_comparisons`
--
ALTER TABLE `decision_comparisons`
  ADD PRIMARY KEY (`comparison_id`),
  ADD KEY `idx_name` (`comparison_name`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_date` (`created_at`);

--
-- Indexes for table `decision_history`
--
ALTER TABLE `decision_history`
  ADD PRIMARY KEY (`history_id`),
  ADD KEY `idx_recommendation` (`recommendation_id`),
  ADD KEY `idx_date` (`action_date`);

--
-- Indexes for table `decision_implementations`
--
ALTER TABLE `decision_implementations`
  ADD PRIMARY KEY (`implementation_id`),
  ADD KEY `idx_status` (`implementation_status`),
  ADD KEY `idx_recommendation` (`recommendation_id`),
  ADD KEY `idx_date` (`created_at`);

--
-- Indexes for table `decision_scores`
--
ALTER TABLE `decision_scores`
  ADD PRIMARY KEY (`score_id`),
  ADD KEY `idx_recommendation` (`recommendation_id`),
  ADD KEY `idx_score` (`total_score`),
  ADD KEY `idx_date` (`created_at`);

--
-- Indexes for table `deduction_rates`
--
ALTER TABLE `deduction_rates`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `delivery_chat_messages`
--
ALTER TABLE `delivery_chat_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_delivery_chat_order_id` (`order_id`),
  ADD KEY `idx_delivery_chat_order_message` (`order_id`,`id`),
  ADD KEY `idx_delivery_chat_sender` (`sender_user_id`);

--
-- Indexes for table `delivery_driver_assignments`
--
ALTER TABLE `delivery_driver_assignments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tracking_id` (`tracking_id`);

--
-- Indexes for table `delivery_methods`
--
ALTER TABLE `delivery_methods`
  ADD PRIMARY KEY (`id`),
  ADD KEY `provider_id` (`provider_id`);

--
-- Indexes for table `delivery_reviews`
--
ALTER TABLE `delivery_reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_order` (`user_id`,`order_id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `department_name` (`department_name`),
  ADD KEY `departments_ibfk_1` (`manager_id`);

--
-- Indexes for table `driver_assignment_history`
--
ALTER TABLE `driver_assignment_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tracking_id` (`tracking_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `driver_id` (`driver_id`);

--
-- Indexes for table `driver_availability`
--
ALTER TABLE `driver_availability`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_driver_date` (`driver_id`,`date`);

--
-- Indexes for table `driver_delivery_stats`
--
ALTER TABLE `driver_delivery_stats`
  ADD PRIMARY KEY (`driver_id`);

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `employee_id` (`employee_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `employees_ibfk_1` (`department_id`),
  ADD KEY `employees_ibfk_2` (`user_id`);

--
-- Indexes for table `employees_geo_tracking`
--
ALTER TABLE `employees_geo_tracking`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_employee_tracking` (`employee_id`);

--
-- Indexes for table `employee_deductions`
--
ALTER TABLE `employee_deductions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `employee_id` (`employee_id`);

--
-- Indexes for table `employee_turnover`
--
ALTER TABLE `employee_turnover`
  ADD PRIMARY KEY (`id`),
  ADD KEY `employee_id` (`employee_id`);

--
-- Indexes for table `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `recorded_by` (`recorded_by`),
  ADD KEY `idx_expenses_date` (`expense_date`),
  ADD KEY `idx_expenses_category_status` (`category`,`status`);

--
-- Indexes for table `finance_signature_audit_log`
--
ALTER TABLE `finance_signature_audit_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_fsal_admin_user_id` (`admin_user_id`),
  ADD KEY `idx_fsal_entity` (`entity_type`,`entity_id`),
  ADD KEY `idx_fsal_action_type` (`action_type`),
  ADD KEY `idx_fsal_signed_at` (`signed_at`);

--
-- Indexes for table `food_delivery_integrations`
--
ALTER TABLE `food_delivery_integrations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_platform_name` (`platform_name`);

--
-- Indexes for table `forecasting_config`
--
ALTER TABLE `forecasting_config`
  ADD PRIMARY KEY (`config_id`),
  ADD UNIQUE KEY `config_key` (`config_key`);

--
-- Indexes for table `forecasts`
--
ALTER TABLE `forecasts`
  ADD PRIMARY KEY (`forecast_id`),
  ADD KEY `idx_type_date` (`forecast_type`,`forecast_start_date`),
  ADD KEY `idx_created` (`created_at`),
  ADD KEY `idx_metric` (`metric_name`),
  ADD KEY `idx_status` (`updated_at`);

--
-- Indexes for table `forecast_accuracy_metrics`
--
ALTER TABLE `forecast_accuracy_metrics`
  ADD PRIMARY KEY (`metric_id`),
  ADD KEY `idx_type_date` (`forecast_type`,`evaluation_date`);

--
-- Indexes for table `franchise_applications`
--
ALTER TABLE `franchise_applications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `application_number` (`application_number`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `admin_id` (`admin_id`);

--
-- Indexes for table `franchise_documents`
--
ALTER TABLE `franchise_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `application_id` (`application_id`);

--
-- Indexes for table `hr_reports_cache`
--
ALTER TABLE `hr_reports_cache`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_report_type_period` (`report_type`,`report_month`,`report_year`);

--
-- Indexes for table `inventory`
--
ALTER TABLE `inventory`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `product_date` (`product_id`,`inventory_date`),
  ADD UNIQUE KEY `product_date_unique` (`product_id`,`inventory_date`);

--
-- Indexes for table `inventory_history`
--
ALTER TABLE `inventory_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `admin_id` (`admin_id`);

--
-- Indexes for table `job_positions`
--
ALTER TABLE `job_positions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `department_id` (`department_id`);

--
-- Indexes for table `kpi_metrics`
--
ALTER TABLE `kpi_metrics`
  ADD PRIMARY KEY (`metric_id`),
  ADD UNIQUE KEY `unique_metric_date` (`metric_name`,`metric_date`,`period_type`),
  ADD KEY `idx_name` (`metric_name`),
  ADD KEY `idx_date` (`metric_date`);

--
-- Indexes for table `leave_balance`
--
ALTER TABLE `leave_balance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_emp_leave_year` (`employee_id`,`leave_type`,`year`);

--
-- Indexes for table `leave_requests`
--
ALTER TABLE `leave_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `leave_requests_ibfk_1` (`employee_id`),
  ADD KEY `leave_requests_ibfk_2` (`reviewed_by`),
  ADD KEY `idx_leave_status_dates` (`status`,`start_date`,`end_date`);

--
-- Indexes for table `leave_types`
--
ALTER TABLE `leave_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `login_history`
--
ALTER TABLE `login_history`
  ADD PRIMARY KEY (`login_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_time` (`login_time`),
  ADD KEY `idx_ip` (`ip_address`);

--
-- Indexes for table `logistics_api_logs`
--
ALTER TABLE `logistics_api_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `provider_name` (`provider_name`),
  ADD KEY `created_at` (`created_at`);

--
-- Indexes for table `logistics_audit_log`
--
ALTER TABLE `logistics_audit_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tracking_id` (`tracking_id`),
  ADD KEY `idx_order_id` (`order_id`);

--
-- Indexes for table `logistics_issues`
--
ALTER TABLE `logistics_issues`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tracking_id` (`tracking_id`),
  ADD KEY `idx_issue_type` (`issue_type`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `logistics_providers`
--
ALTER TABLE `logistics_providers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `provider_name` (`provider_name`);

--
-- Indexes for table `logistics_tracking`
--
ALTER TABLE `logistics_tracking`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_id` (`order_id`),
  ADD KEY `idx_tracking_status` (`current_status`),
  ADD KEY `idx_tracking_provider` (`logistics_provider_id`),
  ADD KEY `idx_driver_id` (`driver_id`);

--
-- Indexes for table `logistics_tracking_history`
--
ALTER TABLE `logistics_tracking_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_history_tracking` (`tracking_id`);

--
-- Indexes for table `materials`
--
ALTER TABLE `materials`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `created_at` (`created_at`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `fk_pickup_location` (`pickup_location`),
  ADD KEY `idx_orders_user_status_archived_updated` (`user_id`,`status`,`is_archived`,`updated_at`),
  ADD KEY `idx_orders_email_status_archived_updated` (`customer_email`,`status`,`is_archived`,`updated_at`),
  ADD KEY `idx_orders_phone_status_archived_updated` (`customer_phone`,`status`,`is_archived`,`updated_at`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `payroll`
--
ALTER TABLE `payroll`
  ADD PRIMARY KEY (`id`),
  ADD KEY `payroll_ibfk_1` (`employee_id`);

--
-- Indexes for table `payroll_cutoff_periods`
--
ALTER TABLE `payroll_cutoff_periods`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `payroll_settings`
--
ALTER TABLE `payroll_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `payslips`
--
ALTER TABLE `payslips`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_payslip_number` (`payslip_number`),
  ADD KEY `idx_payslips_employee` (`employee_id`),
  ADD KEY `idx_payslips_period` (`pay_period_start`,`pay_period_end`),
  ADD KEY `idx_payslips_status` (`status`),
  ADD KEY `fk_payslips_payroll` (`payroll_id`);

--
-- Indexes for table `performance_reviews`
--
ALTER TABLE `performance_reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `performance_reviews_ibfk_1` (`employee_id`),
  ADD KEY `performance_reviews_ibfk_2` (`reviewer_id`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `pre_orders`
--
ALTER TABLE `pre_orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `reservation_status` (`reservation_status`),
  ADD KEY `preferred_pickup_date` (`preferred_pickup_date`);

--
-- Indexes for table `pre_order_notifications`
--
ALTER TABLE `pre_order_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pre_order_id` (`pre_order_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `pre_order_payments`
--
ALTER TABLE `pre_order_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pre_order_id` (`pre_order_id`),
  ADD KEY `payment_status` (`payment_status`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `product_id` (`product_id`),
  ADD KEY `seller_id_idx` (`seller_id`);

--
-- Indexes for table `product_demand_forecasts`
--
ALTER TABLE `product_demand_forecasts`
  ADD PRIMARY KEY (`forecast_id`),
  ADD UNIQUE KEY `unique_product_date` (`product_id`,`forecast_date`),
  ADD KEY `idx_product` (`product_id`),
  ADD KEY `idx_date` (`forecast_date`),
  ADD KEY `idx_trend` (`trend`),
  ADD KEY `idx_status` (`created_at`);

--
-- Indexes for table `product_reviews`
--
ALTER TABLE `product_reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_order_product` (`user_id`,`order_id`,`product_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `proof_of_delivery`
--
ALTER TABLE `proof_of_delivery`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_tracking_pod` (`tracking_id`),
  ADD KEY `tracking_id` (`tracking_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `driver_id` (`driver_id`);

--
-- Indexes for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `po_number` (`po_number`),
  ADD KEY `supplier_id` (`supplier_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `pr_id` (`pr_id`);

--
-- Indexes for table `purchase_order_items`
--
ALTER TABLE `purchase_order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `purchase_order_id` (`purchase_order_id`),
  ADD KEY `material_id` (`material_id`);

--
-- Indexes for table `purchase_requisitions`
--
ALTER TABLE `purchase_requisitions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pr_number` (`pr_number`),
  ADD KEY `requested_by` (`requested_by`),
  ADD KEY `approved_by` (`approved_by`);

--
-- Indexes for table `purchase_requisition_items`
--
ALTER TABLE `purchase_requisition_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pr_id` (`pr_id`),
  ADD KEY `material_id` (`material_id`);

--
-- Indexes for table `refunds`
--
ALTER TABLE `refunds`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_refund_cancellation` (`cancellation_id`),
  ADD KEY `idx_refund_status` (`refund_status`),
  ADD KEY `idx_refund_processed_by` (`processed_by`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD UNIQUE KEY `unique_department_id` (`department_id`);

--
-- Indexes for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD PRIMARY KEY (`role_id`,`permission_id`),
  ADD KEY `permission_id` (`permission_id`);

--
-- Indexes for table `schedules`
--
ALTER TABLE `schedules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_schedule` (`employee_id`,`schedule_date`),
  ADD KEY `schedules_ibfk_2` (`created_by`);

--
-- Indexes for table `store_locations`
--
ALTER TABLE `store_locations`
  ADD PRIMARY KEY (`store_id`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `uc_remember_token` (`remember_token`),
  ADD KEY `idx_role_id` (`role_id`);

--
-- Indexes for table `user_permissions`
--
ALTER TABLE `user_permissions`
  ADD PRIMARY KEY (`permission_id`),
  ADD UNIQUE KEY `unique_user_permission` (`user_id`,`permission_key`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_permission` (`permission_key`);

--
-- Indexes for table `whatif_scenarios`
--
ALTER TABLE `whatif_scenarios`
  ADD PRIMARY KEY (`scenario_id`),
  ADD KEY `idx_recommendation` (`recommendation_id`),
  ADD KEY `idx_user` (`user_id`);

--
-- Indexes for table `work_centers`
--
ALTER TABLE `work_centers`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `anomaly_alerts`
--
ALTER TABLE `anomaly_alerts`
  MODIFY `alert_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `api_tokens`
--
ALTER TABLE `api_tokens`
  MODIFY `token_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `bill_of_materials`
--
ALTER TABLE `bill_of_materials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `business_events`
--
ALTER TABLE `business_events`
  MODIFY `event_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `cancellations`
--
ALTER TABLE `cancellations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `candidates`
--
ALTER TABLE `candidates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `cart_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chat_activity_log`
--
ALTER TABLE `chat_activity_log`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chat_attachments`
--
ALTER TABLE `chat_attachments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `chat_conversations`
--
ALTER TABLE `chat_conversations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `chat_conversation_metrics`
--
ALTER TABLE `chat_conversation_metrics`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chat_messages`
--
ALTER TABLE `chat_messages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=59;

--
-- AUTO_INCREMENT for table `chat_notifications`
--
ALTER TABLE `chat_notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chat_quick_responses`
--
ALTER TABLE `chat_quick_responses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `chat_read_receipts`
--
ALTER TABLE `chat_read_receipts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chat_refund_requests`
--
ALTER TABLE `chat_refund_requests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chat_typing_indicators`
--
ALTER TABLE `chat_typing_indicators`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=258;

--
-- AUTO_INCREMENT for table `customer_notifications`
--
ALTER TABLE `customer_notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_notification_preferences`
--
ALTER TABLE `customer_notification_preferences`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `decisions_recommendations`
--
ALTER TABLE `decisions_recommendations`
  MODIFY `recommendation_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `decision_comparisons`
--
ALTER TABLE `decision_comparisons`
  MODIFY `comparison_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `decision_history`
--
ALTER TABLE `decision_history`
  MODIFY `history_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `decision_implementations`
--
ALTER TABLE `decision_implementations`
  MODIFY `implementation_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `decision_scores`
--
ALTER TABLE `decision_scores`
  MODIFY `score_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `deduction_rates`
--
ALTER TABLE `deduction_rates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `delivery_chat_messages`
--
ALTER TABLE `delivery_chat_messages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `delivery_driver_assignments`
--
ALTER TABLE `delivery_driver_assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `delivery_methods`
--
ALTER TABLE `delivery_methods`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `delivery_reviews`
--
ALTER TABLE `delivery_reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `driver_assignment_history`
--
ALTER TABLE `driver_assignment_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `driver_availability`
--
ALTER TABLE `driver_availability`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `employees_geo_tracking`
--
ALTER TABLE `employees_geo_tracking`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `employee_deductions`
--
ALTER TABLE `employee_deductions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `employee_turnover`
--
ALTER TABLE `employee_turnover`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `finance_signature_audit_log`
--
ALTER TABLE `finance_signature_audit_log`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `food_delivery_integrations`
--
ALTER TABLE `food_delivery_integrations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `forecasting_config`
--
ALTER TABLE `forecasting_config`
  MODIFY `config_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `forecasts`
--
ALTER TABLE `forecasts`
  MODIFY `forecast_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=148;

--
-- AUTO_INCREMENT for table `forecast_accuracy_metrics`
--
ALTER TABLE `forecast_accuracy_metrics`
  MODIFY `metric_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `franchise_applications`
--
ALTER TABLE `franchise_applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `franchise_documents`
--
ALTER TABLE `franchise_documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=115;

--
-- AUTO_INCREMENT for table `hr_reports_cache`
--
ALTER TABLE `hr_reports_cache`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `inventory`
--
ALTER TABLE `inventory`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=108;

--
-- AUTO_INCREMENT for table `inventory_history`
--
ALTER TABLE `inventory_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=121;

--
-- AUTO_INCREMENT for table `job_positions`
--
ALTER TABLE `job_positions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `kpi_metrics`
--
ALTER TABLE `kpi_metrics`
  MODIFY `metric_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `leave_balance`
--
ALTER TABLE `leave_balance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `leave_requests`
--
ALTER TABLE `leave_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `leave_types`
--
ALTER TABLE `leave_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `login_history`
--
ALTER TABLE `login_history`
  MODIFY `login_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `logistics_api_logs`
--
ALTER TABLE `logistics_api_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

--
-- AUTO_INCREMENT for table `logistics_audit_log`
--
ALTER TABLE `logistics_audit_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `logistics_issues`
--
ALTER TABLE `logistics_issues`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `logistics_providers`
--
ALTER TABLE `logistics_providers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `logistics_tracking`
--
ALTER TABLE `logistics_tracking`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `logistics_tracking_history`
--
ALTER TABLE `logistics_tracking_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- AUTO_INCREMENT for table `materials`
--
ALTER TABLE `materials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=172;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=112;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=169;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=93;

--
-- AUTO_INCREMENT for table `payroll`
--
ALTER TABLE `payroll`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `payroll_cutoff_periods`
--
ALTER TABLE `payroll_cutoff_periods`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payroll_settings`
--
ALTER TABLE `payroll_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `payslips`
--
ALTER TABLE `payslips`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `performance_reviews`
--
ALTER TABLE `performance_reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=63;

--
-- AUTO_INCREMENT for table `pre_orders`
--
ALTER TABLE `pre_orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- AUTO_INCREMENT for table `pre_order_notifications`
--
ALTER TABLE `pre_order_notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `pre_order_payments`
--
ALTER TABLE `pre_order_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `product_demand_forecasts`
--
ALTER TABLE `product_demand_forecasts`
  MODIFY `forecast_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `product_reviews`
--
ALTER TABLE `product_reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `proof_of_delivery`
--
ALTER TABLE `proof_of_delivery`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `purchase_order_items`
--
ALTER TABLE `purchase_order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `purchase_requisitions`
--
ALTER TABLE `purchase_requisitions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `purchase_requisition_items`
--
ALTER TABLE `purchase_requisition_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `refunds`
--
ALTER TABLE `refunds`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `schedules`
--
ALTER TABLE `schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `store_locations`
--
ALTER TABLE `store_locations`
  MODIFY `store_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `user_permissions`
--
ALTER TABLE `user_permissions`
  MODIFY `permission_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `whatif_scenarios`
--
ALTER TABLE `whatif_scenarios`
  MODIFY `scenario_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `work_centers`
--
ALTER TABLE `work_centers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `bill_of_materials`
--
ALTER TABLE `bill_of_materials`
  ADD CONSTRAINT `bom_material_fk` FOREIGN KEY (`material_id`) REFERENCES `materials` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bom_product_fk` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `candidates`
--
ALTER TABLE `candidates`
  ADD CONSTRAINT `candidates_ibfk_1` FOREIGN KEY (`position_id`) REFERENCES `job_positions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `chat_activity_log`
--
ALTER TABLE `chat_activity_log`
  ADD CONSTRAINT `chat_activity_log_ibfk_1` FOREIGN KEY (`conversation_id`) REFERENCES `chat_conversations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `chat_activity_log_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `chat_attachments`
--
ALTER TABLE `chat_attachments`
  ADD CONSTRAINT `chat_attachments_ibfk_1` FOREIGN KEY (`message_id`) REFERENCES `chat_messages` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `chat_attachments_ibfk_2` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `chat_conversations`
--
ALTER TABLE `chat_conversations`
  ADD CONSTRAINT `chat_conversations_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `chat_conversations_ibfk_2` FOREIGN KEY (`assigned_agent_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `chat_conversations_ibfk_3` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `chat_conversations_ibfk_4` FOREIGN KEY (`refund_id`) REFERENCES `refunds` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `chat_conversation_metrics`
--
ALTER TABLE `chat_conversation_metrics`
  ADD CONSTRAINT `chat_conversation_metrics_ibfk_1` FOREIGN KEY (`conversation_id`) REFERENCES `chat_conversations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD CONSTRAINT `chat_messages_ibfk_1` FOREIGN KEY (`conversation_id`) REFERENCES `chat_conversations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `chat_messages_ibfk_2` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `chat_notifications`
--
ALTER TABLE `chat_notifications`
  ADD CONSTRAINT `chat_notifications_ibfk_1` FOREIGN KEY (`conversation_id`) REFERENCES `chat_conversations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `chat_notifications_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `chat_quick_responses`
--
ALTER TABLE `chat_quick_responses`
  ADD CONSTRAINT `chat_quick_responses_ibfk_1` FOREIGN KEY (`agent_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `chat_read_receipts`
--
ALTER TABLE `chat_read_receipts`
  ADD CONSTRAINT `chat_read_receipts_ibfk_1` FOREIGN KEY (`message_id`) REFERENCES `chat_messages` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `chat_read_receipts_ibfk_2` FOREIGN KEY (`read_by_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `chat_refund_requests`
--
ALTER TABLE `chat_refund_requests`
  ADD CONSTRAINT `chat_refund_requests_ibfk_1` FOREIGN KEY (`conversation_id`) REFERENCES `chat_conversations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `chat_refund_requests_ibfk_2` FOREIGN KEY (`refund_id`) REFERENCES `refunds` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `chat_refund_requests_ibfk_3` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `chat_refund_requests_ibfk_4` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `chat_refund_requests_ibfk_5` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `chat_typing_indicators`
--
ALTER TABLE `chat_typing_indicators`
  ADD CONSTRAINT `chat_typing_indicators_ibfk_1` FOREIGN KEY (`conversation_id`) REFERENCES `chat_conversations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `chat_typing_indicators_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `customer_notifications`
--
ALTER TABLE `customer_notifications`
  ADD CONSTRAINT `customer_notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `customer_notifications_ibfk_2` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`);

--
-- Constraints for table `customer_notification_preferences`
--
ALTER TABLE `customer_notification_preferences`
  ADD CONSTRAINT `customer_notification_preferences_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `decision_history`
--
ALTER TABLE `decision_history`
  ADD CONSTRAINT `decision_history_ibfk_1` FOREIGN KEY (`recommendation_id`) REFERENCES `decisions_recommendations` (`recommendation_id`) ON DELETE CASCADE;

--
-- Constraints for table `decision_implementations`
--
ALTER TABLE `decision_implementations`
  ADD CONSTRAINT `decision_implementations_ibfk_1` FOREIGN KEY (`recommendation_id`) REFERENCES `decisions_recommendations` (`recommendation_id`) ON DELETE CASCADE;

--
-- Constraints for table `decision_scores`
--
ALTER TABLE `decision_scores`
  ADD CONSTRAINT `decision_scores_ibfk_1` FOREIGN KEY (`recommendation_id`) REFERENCES `decisions_recommendations` (`recommendation_id`) ON DELETE CASCADE;

--
-- Constraints for table `delivery_driver_assignments`
--
ALTER TABLE `delivery_driver_assignments`
  ADD CONSTRAINT `delivery_driver_assignments_ibfk_1` FOREIGN KEY (`tracking_id`) REFERENCES `logistics_tracking` (`id`);

--
-- Constraints for table `delivery_methods`
--
ALTER TABLE `delivery_methods`
  ADD CONSTRAINT `delivery_methods_ibfk_1` FOREIGN KEY (`provider_id`) REFERENCES `logistics_providers` (`id`);

--
-- Constraints for table `departments`
--
ALTER TABLE `departments`
  ADD CONSTRAINT `departments_ibfk_1` FOREIGN KEY (`manager_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `driver_assignment_history`
--
ALTER TABLE `driver_assignment_history`
  ADD CONSTRAINT `driver_assignment_history_ibfk_1` FOREIGN KEY (`tracking_id`) REFERENCES `logistics_tracking` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `driver_assignment_history_ibfk_2` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `driver_assignment_history_ibfk_3` FOREIGN KEY (`driver_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `driver_availability`
--
ALTER TABLE `driver_availability`
  ADD CONSTRAINT `driver_availability_ibfk_1` FOREIGN KEY (`driver_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `employees`
--
ALTER TABLE `employees`
  ADD CONSTRAINT `employees_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `employees_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `employees_geo_tracking`
--
ALTER TABLE `employees_geo_tracking`
  ADD CONSTRAINT `employees_geo_tracking_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `employee_deductions`
--
ALTER TABLE `employee_deductions`
  ADD CONSTRAINT `fk_deduction_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `employee_turnover`
--
ALTER TABLE `employee_turnover`
  ADD CONSTRAINT `employee_turnover_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `franchise_applications`
--
ALTER TABLE `franchise_applications`
  ADD CONSTRAINT `franchise_applications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `franchise_applications_ibfk_2` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `franchise_documents`
--
ALTER TABLE `franchise_documents`
  ADD CONSTRAINT `franchise_documents_ibfk_1` FOREIGN KEY (`application_id`) REFERENCES `franchise_applications` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `inventory`
--
ALTER TABLE `inventory`
  ADD CONSTRAINT `inventory_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `inventory_history`
--
ALTER TABLE `inventory_history`
  ADD CONSTRAINT `inventory_history_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `inventory_history_ibfk_2` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `job_positions`
--
ALTER TABLE `job_positions`
  ADD CONSTRAINT `job_positions_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `leave_balance`
--
ALTER TABLE `leave_balance`
  ADD CONSTRAINT `leave_balance_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `leave_requests`
--
ALTER TABLE `leave_requests`
  ADD CONSTRAINT `leave_requests_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `leave_requests_ibfk_2` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `logistics_issues`
--
ALTER TABLE `logistics_issues`
  ADD CONSTRAINT `fk_logistics_issues_tracking` FOREIGN KEY (`tracking_id`) REFERENCES `logistics_tracking` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `logistics_tracking`
--
ALTER TABLE `logistics_tracking`
  ADD CONSTRAINT `logistics_tracking_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  ADD CONSTRAINT `logistics_tracking_ibfk_2` FOREIGN KEY (`logistics_provider_id`) REFERENCES `logistics_providers` (`id`);

--
-- Constraints for table `logistics_tracking_history`
--
ALTER TABLE `logistics_tracking_history`
  ADD CONSTRAINT `logistics_tracking_history_ibfk_1` FOREIGN KEY (`tracking_id`) REFERENCES `logistics_tracking` (`id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_pickup_location` FOREIGN KEY (`pickup_location`) REFERENCES `store_locations` (`store_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payroll`
--
ALTER TABLE `payroll`
  ADD CONSTRAINT `payroll_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payslips`
--
ALTER TABLE `payslips`
  ADD CONSTRAINT `fk_payslips_payroll` FOREIGN KEY (`payroll_id`) REFERENCES `payroll` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `payslips_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `performance_reviews`
--
ALTER TABLE `performance_reviews`
  ADD CONSTRAINT `performance_reviews_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `performance_reviews_ibfk_2` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `pre_orders`
--
ALTER TABLE `pre_orders`
  ADD CONSTRAINT `pre_orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `pre_orders_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Constraints for table `pre_order_notifications`
--
ALTER TABLE `pre_order_notifications`
  ADD CONSTRAINT `pre_order_notifications_ibfk_1` FOREIGN KEY (`pre_order_id`) REFERENCES `pre_orders` (`id`),
  ADD CONSTRAINT `pre_order_notifications_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `pre_order_payments`
--
ALTER TABLE `pre_order_payments`
  ADD CONSTRAINT `pre_order_payments_ibfk_1` FOREIGN KEY (`pre_order_id`) REFERENCES `pre_orders` (`id`);

--
-- Constraints for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  ADD CONSTRAINT `purchase_orders_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `purchase_orders_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `purchase_order_items`
--
ALTER TABLE `purchase_order_items`
  ADD CONSTRAINT `purchase_order_items_ibfk_1` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `purchase_order_items_ibfk_2` FOREIGN KEY (`material_id`) REFERENCES `materials` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `refunds`
--
ALTER TABLE `refunds`
  ADD CONSTRAINT `fk_refund_cancellation` FOREIGN KEY (`cancellation_id`) REFERENCES `cancellations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `roles`
--
ALTER TABLE `roles`
  ADD CONSTRAINT `fk_role_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD CONSTRAINT `role_permissions_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `role_permissions_ibfk_2` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `schedules`
--
ALTER TABLE `schedules`
  ADD CONSTRAINT `schedules_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `schedules_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `whatif_scenarios`
--
ALTER TABLE `whatif_scenarios`
  ADD CONSTRAINT `whatif_scenarios_ibfk_1` FOREIGN KEY (`recommendation_id`) REFERENCES `decisions_recommendations` (`recommendation_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
