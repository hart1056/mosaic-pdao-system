-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 13, 2026 at 04:43 PM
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
-- Database: `mosaic_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `id` int(11) NOT NULL,
  `author_user_id` int(11) DEFAULT NULL,
  `title` varchar(150) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `target_association_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_pinned` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `announcements`
--

INSERT INTO `announcements` (`id`, `author_user_id`, `title`, `content`, `target_association_id`, `created_at`, `is_pinned`) VALUES
(3, 7, 'SECRET', 'MEETING', NULL, '2026-12-08 05:14:32', 0),
(5, 7, 'YOU ARE INVITED!', 'CHRISTMAS PARTY 2026\r\n- prepare your best outfit!!', NULL, '2026-12-09 18:05:24', 0);

-- --------------------------------------------------------

--
-- Table structure for table `announcement_photos`
--

CREATE TABLE `announcement_photos` (
  `id` int(11) NOT NULL,
  `announcement_id` int(11) NOT NULL,
  `file_name` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `announcement_photos`
--

INSERT INTO `announcement_photos` (`id`, `announcement_id`, `file_name`) VALUES
(2, 5, '34c6f0141bc7ee8281e466174993976c.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `assessments`
--

CREATE TABLE `assessments` (
  `id` int(11) NOT NULL,
  `request_id` int(11) DEFAULT NULL,
  `scheduled_date` datetime DEFAULT NULL,
  `result` varchar(50) DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `assessed_by_user_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `assistance_records`
--

CREATE TABLE `assistance_records` (
  `id` int(11) NOT NULL,
  `request_id` int(11) DEFAULT NULL,
  `released_date` datetime DEFAULT NULL,
  `released_by_user_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `associations`
--

CREATE TABLE `associations` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `associations`
--

INSERT INTO `associations` (`id`, `name`) VALUES
(270, 'Acasia'),
(276, 'Asuncion'),
(275, 'Bactul II'),
(248, 'Bagtican'),
(272, 'Bato II'),
(250, 'Baugo'),
(259, 'Bilibol'),
(249, 'Cabadiangan'),
(271, 'Cagnituan'),
(279, 'Cambooc'),
(281, 'Canyuom'),
(262, 'Combado'),
(266, 'Hanginan'),
(267, 'Hantag'),
(261, 'Hinapu Daku'),
(1, 'Lib-og'),
(268, 'Libertad'),
(280, 'Lonoy'),
(263, 'Lunas'),
(269, 'Mambajao'),
(274, 'Manhilo'),
(255, 'Mantahan'),
(264, 'Maria Clara'),
(278, 'Nati'),
(253, 'Pansaan'),
(254, 'Pinascohan'),
(257, 'San Agustin'),
(260, 'San Jose'),
(258, 'Santa Cruz'),
(273, 'Santa Rosa'),
(265, 'Tagnipa'),
(277, 'Tawid'),
(256, 'Tigbawan'),
(251, 'Tomoy-tomoy'),
(252, 'Tunga-tunga');

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) DEFAULT NULL,
  `target_record` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target_record`, `created_at`) VALUES
(1, 7, 'User logged in', NULL, '2026-12-06 06:47:18'),
(2, 7, 'User logged in', NULL, '2026-12-06 06:51:30'),
(3, 7, 'Approved registration for User ID: 8', NULL, '2026-12-06 06:51:35'),
(4, 2, 'User logged in', NULL, '2026-12-06 06:51:38'),
(5, 7, 'User logged in', NULL, '2026-12-06 07:08:55'),
(6, 2, 'User logged in', NULL, '2026-12-06 07:09:23'),
(7, 7, 'Updated Request #2 to For Assessment', NULL, '2026-12-06 07:10:17'),
(8, 7, 'Updated Request #2 to Declined', NULL, '2026-12-06 07:10:46'),
(9, 7, 'Updated Request #3 to For Assessment', NULL, '2026-12-06 07:30:47'),
(10, 7, 'Updated Request #3 to Approved', NULL, '2026-12-06 07:30:48'),
(11, 7, 'Updated Request #3 to Released', NULL, '2026-12-06 07:30:51'),
(12, 7, 'User logged in', NULL, '2026-12-07 05:41:09'),
(13, 4, 'User logged in', NULL, '2026-12-07 05:41:52'),
(14, 7, 'User logged in', NULL, '2026-12-07 05:43:05'),
(15, 7, 'Approved registration for User ID: 9', NULL, '2026-12-07 05:43:08'),
(16, 9, 'User logged in', NULL, '2026-12-07 05:43:20'),
(17, 2, 'User logged in', NULL, '2026-12-07 05:43:37'),
(18, 7, 'User logged in', NULL, '2026-12-07 05:53:00'),
(19, 7, 'Created Assistant account: Rhys', NULL, '2026-12-07 05:53:55'),
(20, 10, 'User logged in', NULL, '2026-12-07 05:54:20'),
(21, 2, 'User logged in', NULL, '2026-12-07 05:54:26'),
(22, 9, 'User logged in', NULL, '2026-12-07 05:54:48'),
(23, 10, 'User logged in', NULL, '2026-12-07 05:57:36'),
(24, 10, 'Approved registration for User ID: 11', NULL, '2026-12-07 06:01:02'),
(25, 7, 'User logged in', NULL, '2026-12-07 06:14:30'),
(26, 7, 'User logged in', NULL, '2026-12-07 07:07:08'),
(27, 2, 'User logged in', NULL, '2026-12-07 07:07:41'),
(28, 9, 'User logged in', NULL, '2026-12-07 07:11:07'),
(29, 2, 'User logged in', NULL, '2026-12-07 07:16:54'),
(30, 7, 'User logged in', NULL, '2026-12-07 07:19:18'),
(31, 9, 'User logged in', NULL, '2026-12-07 07:39:46'),
(32, 2, 'User logged in', NULL, '2026-12-07 07:40:55'),
(33, 2, 'User logged in', NULL, '2026-12-07 17:28:02'),
(34, 7, 'User logged in', NULL, '2026-12-07 17:28:54'),
(35, 2, 'User logged in', NULL, '2026-12-07 17:36:23'),
(36, 2, 'User logged in', NULL, '2026-12-07 17:51:03'),
(37, 2, 'Cancelled Request #4', NULL, '2026-12-07 18:39:28'),
(38, 7, 'User logged in', NULL, '2026-12-07 18:42:03'),
(39, 7, 'Marked Request #2 as Urgent', NULL, '2026-12-07 18:43:52'),
(40, 7, 'Deleted Announcement: MONTHLY MEETING', NULL, '2026-12-07 18:55:27'),
(41, 7, 'Deleted Calendar Event: meeting', NULL, '2026-12-07 19:00:22'),
(42, 9, 'User logged in', NULL, '2026-12-07 19:05:48'),
(43, 7, 'Approved registration for User ID: 13', NULL, '2026-12-07 19:06:46'),
(44, 9, 'User logged in', NULL, '2026-12-07 19:07:32'),
(45, 7, 'Reset password for user: Pres', NULL, '2026-12-07 19:27:35'),
(46, 7, 'User logged in', NULL, '2026-12-07 19:44:53'),
(47, 7, 'Deleted Discussion Post: Orientation for New Members', NULL, '2026-12-07 19:45:03'),
(48, 2, 'User logged in', NULL, '2026-12-07 19:48:33'),
(49, 9, 'Approved registration for User ID: 12', NULL, '2026-12-07 20:48:52'),
(50, 9, 'Rejected and deleted registration for: try', NULL, '2026-12-07 20:50:32'),
(51, 2, 'User logged in', NULL, '2026-12-08 03:11:46'),
(52, 2, 'User logged in', NULL, '2026-12-08 03:13:13'),
(53, 2, 'User logged in', NULL, '2026-12-08 04:34:29'),
(54, 7, 'User logged in', NULL, '2026-12-08 04:59:26'),
(55, 2, 'User logged in', NULL, '2026-12-08 05:02:18'),
(56, 7, 'User logged in', NULL, '2026-12-08 05:07:49'),
(57, 7, 'Posted Announcement: Meeting', NULL, '2026-12-08 05:08:08'),
(58, 7, 'Deleted Announcement: Meeting', NULL, '2026-12-08 05:14:18'),
(59, 7, 'Posted Announcement: SECRET', NULL, '2026-12-08 05:14:32'),
(60, 2, 'User logged in', NULL, '2026-12-08 05:14:49'),
(61, 7, 'User logged in', NULL, '2026-12-08 06:44:39'),
(62, 7, 'Posted Announcement: test', NULL, '2026-12-08 06:45:07'),
(63, 2, 'User logged in', NULL, '2026-12-08 06:45:48'),
(64, 2, 'User logged in', NULL, '2026-12-08 07:17:05'),
(65, 7, 'User logged in', NULL, '2026-12-08 08:21:46'),
(66, 9, 'User logged in', NULL, '2026-12-08 08:28:47'),
(67, 4, 'User logged in', NULL, '2026-12-08 08:47:21'),
(68, 7, 'User logged in', NULL, '2026-12-08 08:47:57'),
(69, 2, 'User logged in', NULL, '2026-12-08 12:50:05'),
(70, 9, 'User logged in', NULL, '2026-12-08 12:57:46'),
(71, 2, 'User logged in', NULL, '2026-12-08 12:58:13'),
(72, 9, 'User logged in', NULL, '2026-12-08 12:58:56'),
(73, 4, 'User logged in', NULL, '2026-12-08 13:02:44'),
(74, 4, 'Deleted Calendar Event: Party', NULL, '2026-12-08 13:05:21'),
(75, 4, 'Updated Request #5 to For Assessment', NULL, '2026-12-08 13:06:39'),
(76, 4, 'Marked Request #5 as Urgent', NULL, '2026-12-08 13:07:16'),
(77, 4, 'Rejected and deleted registration for: ryry', NULL, '2026-12-08 13:09:03'),
(78, 4, 'Approved registration for User ID: 18', NULL, '2026-12-08 13:09:05'),
(79, 7, 'User logged in', NULL, '2026-12-08 13:10:21'),
(80, 4, 'User logged in', NULL, '2026-12-08 13:15:25'),
(81, 2, 'User logged in', NULL, '2026-12-09 08:39:30'),
(82, 2, 'User logged in', NULL, '2026-12-09 09:49:02'),
(83, 7, 'User logged in', NULL, '2026-12-09 09:53:02'),
(84, 2, 'Cancelled Request #6', NULL, '2026-12-09 10:01:16'),
(85, 2, 'User logged in', NULL, '2026-12-09 12:49:11'),
(86, 9, 'User logged in', NULL, '2026-12-09 15:27:35'),
(87, 4, 'User logged in', NULL, '2026-12-09 15:34:55'),
(88, 7, 'User logged in', NULL, '2026-12-09 15:46:37'),
(89, 9, 'User logged in', NULL, '2026-12-09 15:49:16'),
(90, 7, 'User logged in', NULL, '2026-12-09 15:52:14'),
(91, 2, 'User logged in', NULL, '2026-12-09 15:55:23'),
(92, 7, 'Posted Announcement: YOU ARE INVITED!', NULL, '2026-12-09 18:05:24'),
(93, 7, 'Deleted Announcement: test', NULL, '2026-12-09 18:05:49'),
(94, 7, 'Deleted Calendar Event: CHRISTMAS PARTY', NULL, '2026-12-09 18:07:57'),
(95, 9, 'User logged in', NULL, '2026-12-12 15:27:09'),
(96, 9, 'User logged in', NULL, '2026-12-12 15:42:13'),
(97, 2, 'User logged in', NULL, '2026-12-12 16:45:16'),
(98, 9, 'User logged in', NULL, '2026-12-13 02:52:58'),
(99, 9, 'User logged in', NULL, '2026-12-13 03:03:24'),
(100, 9, 'User logged in', NULL, '2026-12-13 03:20:45'),
(101, 4, 'User logged in', NULL, '2026-12-13 03:23:02'),
(102, 9, 'User logged in', NULL, '2026-12-13 03:32:06'),
(103, 7, 'User logged in', NULL, '2026-12-13 03:42:26'),
(104, 4, 'User logged in', NULL, '2026-12-13 03:42:40'),
(105, 7, 'User logged in', NULL, '2026-12-13 03:50:54'),
(106, 7, 'User logged in', NULL, '2026-12-13 03:51:08'),
(107, 4, 'User logged in', NULL, '2026-12-13 03:51:18'),
(108, 9, 'User logged in', NULL, '2026-12-13 03:58:55'),
(109, 4, 'User logged in', NULL, '2026-12-13 05:32:04'),
(110, 2, 'User logged in', NULL, '2026-12-13 05:41:14'),
(111, 9, 'User logged in', NULL, '2026-12-13 05:44:39'),
(112, 2, 'User logged in', NULL, '2026-12-13 05:44:45'),
(113, 7, 'User logged in', NULL, '2026-12-13 05:49:27'),
(114, 7, 'Suspended User ID: 11', NULL, '2026-12-13 05:59:54'),
(115, 7, 'Unsuspended User ID: 11', NULL, '2026-12-13 05:59:56'),
(116, 2, 'User logged in', NULL, '2026-12-13 06:01:01'),
(117, 4, 'User logged in', NULL, '2026-12-13 06:03:04'),
(118, 2, 'User logged in', NULL, '2026-12-13 06:12:40'),
(119, 9, 'User logged in', NULL, '2026-12-13 06:13:07'),
(120, 4, 'User logged in', NULL, '2026-12-13 06:29:18'),
(121, 4, 'Edited Announcement #5', NULL, '2026-12-13 06:36:37'),
(122, 4, 'Toggled pin on Announcement #5', NULL, '2026-12-13 06:36:40'),
(123, 4, 'Toggled pin on Announcement #5', NULL, '2026-12-13 06:36:43'),
(124, 2, 'User logged in', NULL, '2026-12-13 06:55:55'),
(125, 9, 'User logged in', NULL, '2026-12-13 06:56:22'),
(126, 7, 'User logged in', NULL, '2026-12-13 06:56:38'),
(127, 7, 'Toggled pin on Announcement #5', NULL, '2026-12-13 07:03:20'),
(128, 7, 'Toggled pin on Announcement #5', NULL, '2026-12-13 07:03:23'),
(129, 2, 'User logged in', NULL, '2026-12-13 11:45:46'),
(130, 7, 'User logged in', NULL, '2026-12-13 11:49:36'),
(131, 4, 'User logged in', NULL, '2026-12-13 11:50:34'),
(132, 7, 'User logged in', NULL, '2026-12-13 11:54:49'),
(133, 7, 'Suspended User ID: 11', NULL, '2026-12-13 12:00:34'),
(134, 7, 'Unsuspended User ID: 11', NULL, '2026-12-13 12:00:40'),
(135, 7, 'Rejected and deleted registration for: TEST3', NULL, '2026-12-13 12:19:49'),
(136, 2, 'User logged in', NULL, '2026-12-13 12:20:57'),
(137, 7, 'User logged in', NULL, '2026-12-13 12:21:42'),
(138, 7, 'Updated Request #7 to For Assessment', NULL, '2026-12-13 12:22:45'),
(139, 7, 'Updated Request #7 to Approved', NULL, '2026-12-13 12:24:36'),
(140, 7, 'Marked Request #7 as Urgent', NULL, '2026-12-13 12:24:56'),
(141, 7, 'Pinned Discussion Post: Query', NULL, '2026-12-13 12:53:57'),
(142, 7, 'Unpinned Discussion Post: Query', NULL, '2026-12-13 12:53:58'),
(143, 9, 'User logged in', NULL, '2026-12-13 13:13:29'),
(144, 4, 'User logged in', NULL, '2026-12-13 13:13:56'),
(145, 2, 'User logged in', NULL, '2026-12-13 13:14:54'),
(146, 4, 'User logged in', NULL, '2026-12-13 13:15:58'),
(147, 2, 'User logged in', NULL, '2026-12-13 13:23:26'),
(148, 9, 'User logged in', NULL, '2026-12-13 13:24:12'),
(149, 4, 'User logged in', NULL, '2026-12-13 13:24:29'),
(150, 4, 'Updated Request #8 to For Assessment', NULL, '2026-12-13 13:25:50'),
(151, 4, 'Updated Request #8 to Approved', NULL, '2026-12-13 13:30:54'),
(152, 4, 'Updated Request #8 to Released', NULL, '2026-12-13 13:30:56'),
(153, 9, 'User logged in', NULL, '2026-12-13 13:38:42'),
(154, 7, 'User logged in', NULL, '2026-12-13 14:13:08'),
(155, 2, 'User logged in', NULL, '2026-12-13 14:14:07'),
(156, 7, 'Approved registration for User ID: 24', NULL, '2026-12-13 14:16:46'),
(157, 2, 'User logged in', NULL, '2026-12-13 14:17:30'),
(158, 7, 'Approved registration for User ID: 25', NULL, '2026-12-13 14:19:26'),
(159, 25, 'User logged in', NULL, '2026-12-13 14:19:28'),
(160, 25, 'Cancelled Request #10', NULL, '2026-12-13 14:22:27');

-- --------------------------------------------------------

--
-- Table structure for table `calendar_events`
--

CREATE TABLE `calendar_events` (
  `id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `event_date` date NOT NULL,
  `description` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `announcement_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `calendar_events`
--

INSERT INTO `calendar_events` (`id`, `title`, `event_date`, `description`, `created_by`, `created_at`, `announcement_id`) VALUES
(4, 'LAST ASSEMBLY MEETING 2026', '2026-12-14', 'Attendance is a MUST. Thank you for your endless cooperation! See you all there!', 7, '2026-12-09 18:09:05', NULL),
(5, 'CHRISTMAS PARTY', '2026-12-17', 'wear best your outfit \r\n\r\n- 8pm-11pm\r\naddress: Royal Hotel', 7, '2026-12-09 18:10:28', NULL),
(6, 'test', '2026-12-28', 'test', 7, '2026-12-09 18:33:50', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `discussion_posts`
--

CREATE TABLE `discussion_posts` (
  `id` int(11) NOT NULL,
  `author_user_id` int(11) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `is_pinned` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `title` varchar(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `discussion_posts`
--

INSERT INTO `discussion_posts` (`id`, `author_user_id`, `content`, `is_pinned`, `created_at`, `title`) VALUES
(2, 9, 'test', 0, '2026-12-08 13:00:38', 'Query');

-- --------------------------------------------------------

--
-- Table structure for table `discussion_replies`
--

CREATE TABLE `discussion_replies` (
  `id` int(11) NOT NULL,
  `post_id` int(11) DEFAULT NULL,
  `author_user_id` int(11) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `discussion_replies`
--

INSERT INTO `discussion_replies` (`id`, `post_id`, `author_user_id`, `content`, `created_at`) VALUES
(2, 2, 9, 'test1', '2026-12-08 13:00:42');

-- --------------------------------------------------------

--
-- Table structure for table `discussion_ticket_attachments`
--

CREATE TABLE `discussion_ticket_attachments` (
  `id` int(11) NOT NULL,
  `post_id` int(11) DEFAULT NULL,
  `request_id` int(11) DEFAULT NULL,
  `attached_by_user_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `members`
--

CREATE TABLE `members` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `pwd_id_number` varchar(50) DEFAULT NULL,
  `full_name` varchar(100) NOT NULL,
  `contact_info` varchar(50) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `association_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `members`
--

INSERT INTO `members` (`id`, `user_id`, `pwd_id_number`, `full_name`, `contact_info`, `address`, `association_id`) VALUES
(1, 8, '1267', 'Rhys', NULL, 'Lib-og, Maasin City, Southern Leyte', 1),
(2, 9, '1293', 'President Anna', NULL, 'Lib-og, Maasin City, Southern Leyte', 1),
(3, 12, '333', 'sam', NULL, 'Lib-og, Maasin City, Southern Leyte', 1),
(4, 11, '1111', 'Bea', NULL, 'Bagtican, Maasin City, Southern Leyte', 248),
(6, 15, NULL, 'President Anna', NULL, 'Bagtican, Maasin City, Southern Leyte', 248),
(8, 18, '1', 'try', NULL, 'Bagtican, Maasin City, Southern Leyte', 248),
(11, 2, 'PWD-12345', 'Juan Dela Cruz', NULL, 'Lib-og, Maasin City, Southern Leyte', 1),
(12, 20, '11-23-4', 'Kneejell Gaviola', 'Not provided', 'Santa Rosa, Maasin City, Southern Leyte', 273),
(13, 21, '44', 'Jas Gome', 'Not provided', 'Hantag, Maasin City, Southern Leyte', 267),
(14, 22, '1', 'JAS', 'Not provided', 'Lib-og, Maasin City, Southern Leyte', 1),
(15, 23, '111', 'Barbie', 'Not provided', 'Lib-og, Maasin City, Southern Leyte', 1),
(16, 24, '93-23-54', 'Hartley Serante', 'Not provided', 'Lib-og, Maasin City, Southern Leyte', 1),
(17, 25, '12-4-35', 'Maria Lopez', 'Not provided', 'Lib-og, Maasin City, Southern Leyte', 1);

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `message` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `message`, `is_read`, `created_at`) VALUES
(1, 3, 'New request submitted: REQ-2026-4011', 0, '2026-12-06 07:29:35'),
(2, 7, 'New request submitted: REQ-2026-4011', 1, '2026-12-06 07:29:35'),
(3, 4, 'New request submitted: REQ-2026-4011', 1, '2026-12-06 07:29:35'),
(4, 2, 'Your request #3 status is now: For Assessment', 1, '2026-12-06 07:30:47'),
(5, 2, 'Your request #3 status is now: Approved', 1, '2026-12-06 07:30:48'),
(6, 2, 'Your request #3 status is now: Released', 1, '2026-12-06 07:30:51'),
(7, 3, 'New registration pending approval: President Anna', 0, '2026-12-07 05:42:33'),
(8, 7, 'New registration pending approval: President Anna', 1, '2026-12-07 05:42:33'),
(9, 4, 'New registration pending approval: President Anna', 1, '2026-12-07 05:42:33'),
(10, 9, 'Your account has been approved! You can now log in.', 1, '2026-12-07 05:43:08'),
(11, 3, 'New registration pending approval: Bea', 0, '2026-12-07 05:56:57'),
(12, 7, 'New registration pending approval: Bea', 1, '2026-12-07 05:56:57'),
(13, 4, 'New registration pending approval: Bea', 1, '2026-12-07 05:56:57'),
(14, 10, 'New registration pending approval: Bea', 1, '2026-12-07 05:56:57'),
(15, 11, 'Your account has been approved! You can now log in.', 0, '2026-12-07 06:01:02'),
(16, 3, 'New registration pending approval: sam', 0, '2026-12-07 06:02:00'),
(17, 7, 'New registration pending approval: sam', 1, '2026-12-07 06:02:00'),
(18, 4, 'New registration pending approval: sam', 1, '2026-12-07 06:02:00'),
(19, 10, 'New registration pending approval: sam', 1, '2026-12-07 06:02:00'),
(20, 3, 'New request submitted: REQ-2026-2879', 0, '2026-12-07 17:36:45'),
(21, 7, 'New request submitted: REQ-2026-2879', 1, '2026-12-07 17:36:45'),
(22, 4, 'New request submitted: REQ-2026-2879', 1, '2026-12-07 17:36:45'),
(23, 10, 'New request submitted: REQ-2026-2879', 0, '2026-12-07 17:36:45'),
(24, 2, 'Your request #2 has been marked as URGENT.', 1, '2026-12-07 18:43:52'),
(25, 3, 'New registration pending approval: Rhylle', 0, '2026-12-07 19:06:36'),
(26, 7, 'New registration pending approval: Rhylle', 1, '2026-12-07 19:06:36'),
(27, 4, 'New registration pending approval: Rhylle', 1, '2026-12-07 19:06:36'),
(28, 10, 'New registration pending approval: Rhylle', 0, '2026-12-07 19:06:36'),
(30, 3, 'New registration pending approval: Rhylle C', 0, '2026-12-07 19:07:16'),
(31, 7, 'New registration pending approval: Rhylle C', 1, '2026-12-07 19:07:16'),
(32, 4, 'New registration pending approval: Rhylle C', 1, '2026-12-07 19:07:16'),
(33, 10, 'New registration pending approval: Rhylle C', 0, '2026-12-07 19:07:16'),
(34, 12, 'Your account has been approved! You can now log in.', 0, '2026-12-07 20:48:52'),
(35, 3, 'New registration pending approval: try', 0, '2026-12-07 20:50:22'),
(36, 7, 'New registration pending approval: try', 1, '2026-12-07 20:50:22'),
(37, 4, 'New registration pending approval: try', 1, '2026-12-07 20:50:22'),
(38, 10, 'New registration pending approval: try', 0, '2026-12-07 20:50:22'),
(39, 3, 'New registration pending approval: try', 0, '2026-12-07 20:51:30'),
(40, 7, 'New registration pending approval: try', 1, '2026-12-07 20:51:30'),
(41, 4, 'New registration pending approval: try', 1, '2026-12-07 20:51:30'),
(42, 10, 'New registration pending approval: try', 0, '2026-12-07 20:51:30'),
(43, 3, 'New request submitted: REQ-2026-6574', 0, '2026-12-07 20:57:38'),
(44, 7, 'New request submitted: REQ-2026-6574', 1, '2026-12-07 20:57:38'),
(45, 4, 'New request submitted: REQ-2026-6574', 1, '2026-12-07 20:57:38'),
(46, 10, 'New request submitted: REQ-2026-6574', 0, '2026-12-07 20:57:38'),
(47, 2, 'New Announcement: Meeting', 1, '2026-12-08 05:08:08'),
(48, 8, 'New Announcement: Meeting', 0, '2026-12-08 05:08:08'),
(49, 11, 'New Announcement: Meeting', 0, '2026-12-08 05:08:08'),
(50, 12, 'New Announcement: Meeting', 0, '2026-12-08 05:08:08'),
(52, 18, 'New Announcement: Meeting', 0, '2026-12-08 05:08:08'),
(53, 2, 'New Announcement: SECRET', 1, '2026-12-08 05:14:32'),
(54, 8, 'New Announcement: SECRET', 0, '2026-12-08 05:14:32'),
(55, 11, 'New Announcement: SECRET', 0, '2026-12-08 05:14:32'),
(56, 12, 'New Announcement: SECRET', 0, '2026-12-08 05:14:32'),
(58, 18, 'New Announcement: SECRET', 0, '2026-12-08 05:14:32'),
(59, 2, 'New Announcement: test', 1, '2026-12-08 06:45:07'),
(60, 8, 'New Announcement: test', 0, '2026-12-08 06:45:07'),
(61, 11, 'New Announcement: test', 0, '2026-12-08 06:45:07'),
(62, 12, 'New Announcement: test', 0, '2026-12-08 06:45:07'),
(64, 18, 'New Announcement: test', 0, '2026-12-08 06:45:07'),
(65, 3, 'New registration pending approval: Testing', 0, '2026-12-08 13:02:06'),
(66, 7, 'New registration pending approval: Testing', 1, '2026-12-08 13:02:06'),
(67, 4, 'New registration pending approval: Testing', 1, '2026-12-08 13:02:06'),
(68, 10, 'New registration pending approval: Testing', 0, '2026-12-08 13:02:06'),
(69, 12, 'Your request #5 status is now: For Assessment', 0, '2026-12-08 13:06:39'),
(70, 12, 'Your request #5 has been marked as URGENT.', 0, '2026-12-08 13:07:16'),
(71, 18, 'Your account has been approved! You can now log in.', 0, '2026-12-08 13:09:05'),
(72, 3, 'New request submitted: REQ-2026-2381', 0, '2026-12-09 10:01:12'),
(73, 7, 'New request submitted: REQ-2026-2381', 1, '2026-12-09 10:01:12'),
(74, 4, 'New request submitted: REQ-2026-2381', 1, '2026-12-09 10:01:12'),
(75, 10, 'New request submitted: REQ-2026-2381', 0, '2026-12-09 10:01:12'),
(76, 2, 'New Announcement: YOU ARE INVITED!', 1, '2026-12-09 18:05:24'),
(77, 8, 'New Announcement: YOU ARE INVITED!', 0, '2026-12-09 18:05:24'),
(78, 11, 'New Announcement: YOU ARE INVITED!', 0, '2026-12-09 18:05:24'),
(79, 12, 'New Announcement: YOU ARE INVITED!', 0, '2026-12-09 18:05:24'),
(80, 18, 'New Announcement: YOU ARE INVITED!', 0, '2026-12-09 18:05:24'),
(82, 3, 'New request submitted: REQ-2026-5791', 0, '2026-12-13 12:21:15'),
(83, 7, 'New request submitted: REQ-2026-5791', 1, '2026-12-13 12:21:15'),
(84, 4, 'New request submitted: REQ-2026-5791', 1, '2026-12-13 12:21:15'),
(85, 10, 'New request submitted: REQ-2026-5791', 0, '2026-12-13 12:21:15'),
(86, 2, 'Your request #7 status is now: For Assessment', 0, '2026-12-13 12:22:45'),
(87, 2, 'Your request #7 status is now: Approved', 0, '2026-12-13 12:24:36'),
(88, 2, 'Your request #7 has been marked as URGENT.', 0, '2026-12-13 12:24:56'),
(89, 3, 'New registration pending approval: Kneejell Gaviola', 0, '2026-12-13 13:15:35'),
(90, 7, 'New registration pending approval: Kneejell Gaviola', 1, '2026-12-13 13:15:35'),
(91, 4, 'New registration pending approval: Kneejell Gaviola', 1, '2026-12-13 13:15:35'),
(92, 10, 'New registration pending approval: Kneejell Gaviola', 0, '2026-12-13 13:15:35'),
(93, 3, 'New request submitted: REQ-2026-5182', 0, '2026-12-13 13:23:50'),
(94, 7, 'New request submitted: REQ-2026-5182', 1, '2026-12-13 13:23:50'),
(95, 4, 'New request submitted: REQ-2026-5182', 1, '2026-12-13 13:23:50'),
(96, 10, 'New request submitted: REQ-2026-5182', 0, '2026-12-13 13:23:50'),
(97, 2, 'Your request #8 status is now: For Assessment', 0, '2026-12-13 13:25:50'),
(98, 2, 'Your request #8 status is now: Approved', 0, '2026-12-13 13:30:54'),
(99, 2, 'Your request #8 status is now: Released', 0, '2026-12-13 13:30:56'),
(100, 3, 'New registration pending approval: Jas Gome', 0, '2026-12-13 13:48:46'),
(101, 7, 'New registration pending approval: Jas Gome', 1, '2026-12-13 13:48:46'),
(102, 4, 'New registration pending approval: Jas Gome', 0, '2026-12-13 13:48:46'),
(103, 10, 'New registration pending approval: Jas Gome', 0, '2026-12-13 13:48:46'),
(104, 3, 'New registration pending approval: JAS', 0, '2026-12-13 13:49:10'),
(105, 7, 'New registration pending approval: JAS', 1, '2026-12-13 13:49:10'),
(106, 4, 'New registration pending approval: JAS', 0, '2026-12-13 13:49:10'),
(107, 10, 'New registration pending approval: JAS', 0, '2026-12-13 13:49:10'),
(108, 3, 'New registration pending approval: Barbie', 0, '2026-12-13 13:59:53'),
(109, 7, 'New registration pending approval: Barbie', 1, '2026-12-13 13:59:53'),
(110, 4, 'New registration pending approval: Barbie', 0, '2026-12-13 13:59:53'),
(111, 10, 'New registration pending approval: Barbie', 0, '2026-12-13 13:59:53'),
(112, 3, 'New request submitted: REQ-2026-3857', 0, '2026-12-13 14:03:21'),
(113, 7, 'New request submitted: REQ-2026-3857', 1, '2026-12-13 14:03:21'),
(114, 4, 'New request submitted: REQ-2026-3857', 0, '2026-12-13 14:03:21'),
(115, 10, 'New request submitted: REQ-2026-3857', 0, '2026-12-13 14:03:21'),
(116, 3, 'New registration pending approval: Hartley Serante', 0, '2026-12-13 14:15:27'),
(117, 7, 'New registration pending approval: Hartley Serante', 1, '2026-12-13 14:15:27'),
(118, 4, 'New registration pending approval: Hartley Serante', 0, '2026-12-13 14:15:27'),
(119, 10, 'New registration pending approval: Hartley Serante', 0, '2026-12-13 14:15:27'),
(120, 24, 'Your account has been approved! You can now log in.', 0, '2026-12-13 14:16:46'),
(121, 3, 'New registration pending approval: Maria Lopez', 0, '2026-12-13 14:19:06'),
(122, 7, 'New registration pending approval: Maria Lopez', 0, '2026-12-13 14:19:06'),
(123, 4, 'New registration pending approval: Maria Lopez', 0, '2026-12-13 14:19:06'),
(124, 10, 'New registration pending approval: Maria Lopez', 0, '2026-12-13 14:19:06'),
(125, 25, 'Your account has been approved! You can now log in.', 1, '2026-12-13 14:19:26'),
(126, 3, 'New request submitted: REQ-2026-2972', 0, '2026-12-13 14:21:06'),
(127, 7, 'New request submitted: REQ-2026-2972', 0, '2026-12-13 14:21:06'),
(128, 4, 'New request submitted: REQ-2026-2972', 0, '2026-12-13 14:21:06'),
(129, 10, 'New request submitted: REQ-2026-2972', 0, '2026-12-13 14:21:06');

-- --------------------------------------------------------

--
-- Table structure for table `requests`
--

CREATE TABLE `requests` (
  `id` int(11) NOT NULL,
  `reference_number` varchar(50) NOT NULL,
  `member_id` int(11) DEFAULT NULL,
  `submitted_by_user_id` int(11) DEFAULT NULL,
  `category` varchar(50) DEFAULT NULL,
  `sub_type` varchar(50) DEFAULT NULL,
  `subject` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Submitted',
  `urgency` varchar(20) DEFAULT 'Not Urgent',
  `decline_reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `officer_remarks` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `requests`
--

INSERT INTO `requests` (`id`, `reference_number`, `member_id`, `submitted_by_user_id`, `category`, `sub_type`, `subject`, `description`, `status`, `urgency`, `decline_reason`, `created_at`, `officer_remarks`) VALUES
(1, 'REQ-2026-5858', 2, 2, 'Financial', NULL, 'For Eye check up', 'I need this.', 'Released', 'Not Urgent', NULL, '2026-12-05 15:08:20', 'Bring PWD ID'),
(2, 'REQ-2026-3017', 2, 2, 'Medical', NULL, 'for surgery', '...', 'Declined', 'Urgent', 'incomplete req', '2026-12-06 07:09:43', NULL),
(3, 'REQ-2026-4011', 2, 2, 'Educational', NULL, 'tuition', 'college', 'Released', 'Not Urgent', NULL, '2026-12-06 07:29:35', ''),
(4, 'REQ-2026-2879', 2, 2, 'Educational', NULL, 'college', 'tuition', 'Cancelled', 'Not Urgent', NULL, '2026-12-07 17:36:45', NULL),
(5, 'REQ-2026-6574', 12, 9, 'Transportation', NULL, 'transpo', 'transpo allowance', 'For Assessment', 'Urgent', NULL, '2026-12-07 20:57:38', NULL),
(6, 'REQ-2026-2381', 2, 2, 'Financial', NULL, 'test', 'test', 'Cancelled', 'Not Urgent', NULL, '2026-12-09 10:01:12', NULL),
(7, 'REQ-2026-5791', 2, 2, 'Medical', NULL, 'For heart check up', 'my heart', 'Approved', 'Urgent', NULL, '2026-12-13 12:21:15', '-go to the office on Monday'),
(8, 'REQ-2026-5182', 2, 2, 'Transportation', NULL, 'for transpo allowance', 'Thank you', 'Released', 'Not Urgent', NULL, '2026-12-13 13:23:50', NULL),
(9, 'REQ-2026-3857', 9, 9, 'Educational', NULL, 'For our member', 'Named: Ana Marquez', 'Submitted', 'Not Urgent', NULL, '2026-12-13 14:03:21', NULL),
(10, 'REQ-2026-2972', 25, 25, 'Medical', NULL, 'for surgery', 'For my eye surgery', 'Cancelled', 'Not Urgent', NULL, '2026-12-13 14:21:06', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `request_documents`
--

CREATE TABLE `request_documents` (
  `id` int(11) NOT NULL,
  `request_id` int(11) DEFAULT NULL,
  `document_name` varchar(100) DEFAULT NULL,
  `is_submitted` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `request_replies`
--

CREATE TABLE `request_replies` (
  `id` int(11) NOT NULL,
  `request_id` int(11) DEFAULT NULL,
  `sender_user_id` int(11) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `request_status_history`
--

CREATE TABLE `request_status_history` (
  `id` int(11) NOT NULL,
  `request_id` int(11) DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `changed_by_user_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `request_status_history`
--

INSERT INTO `request_status_history` (`id`, `request_id`, `status`, `changed_by_user_id`, `created_at`) VALUES
(1, 1, 'Submitted', 2, '2026-12-05 15:08:20'),
(2, 1, 'For Assessment', 3, '2026-12-05 15:18:53'),
(3, 1, 'Approved', 3, '2026-12-05 15:19:26'),
(4, 1, 'Released', 3, '2026-12-05 15:19:35'),
(5, 2, 'Submitted', 2, '2026-12-06 07:09:43'),
(6, 2, 'For Assessment', 7, '2026-12-06 07:10:17'),
(7, 2, 'Declined', 7, '2026-12-06 07:10:46'),
(8, 3, 'Submitted', 2, '2026-12-06 07:29:35'),
(9, 3, 'For Assessment', 7, '2026-12-06 07:30:47'),
(10, 3, 'Approved', 7, '2026-12-06 07:30:48'),
(11, 3, 'Released', 7, '2026-12-06 07:30:51'),
(12, 4, 'Submitted', 2, '2026-12-07 17:36:45'),
(13, 4, 'Cancelled', 2, '2026-12-07 18:39:28'),
(14, 5, 'Submitted', 9, '2026-12-07 20:57:38'),
(15, 5, 'For Assessment', 4, '2026-12-08 13:06:39'),
(16, 6, 'Submitted', 2, '2026-12-09 10:01:12'),
(17, 6, 'Cancelled', 2, '2026-12-09 10:01:16'),
(18, 7, 'Submitted', 2, '2026-12-13 12:21:15'),
(19, 7, 'For Assessment', 7, '2026-12-13 12:22:45'),
(20, 7, 'Approved', 7, '2026-12-13 12:24:36'),
(21, 8, 'Submitted', 2, '2026-12-13 13:23:50'),
(22, 8, 'For Assessment', 4, '2026-12-13 13:25:50'),
(23, 8, 'Approved', 4, '2026-12-13 13:30:54'),
(24, 8, 'Released', 4, '2026-12-13 13:30:56'),
(25, 9, 'Submitted', 9, '2026-12-13 14:03:21'),
(26, 10, 'Submitted', 25, '2026-12-13 14:21:06'),
(27, 10, 'Cancelled', 25, '2026-12-13 14:22:27');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`) VALUES
(1, 'PDAO Officer'),
(2, 'PDAO Assistant Officer'),
(3, 'Association President'),
(4, 'Member');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `role_id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `pwd_id_number` varchar(50) DEFAULT NULL,
  `account_status` varchar(20) DEFAULT 'Pending',
  `is_suspended` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `role_id`, `username`, `password`, `full_name`, `pwd_id_number`, `account_status`, `is_suspended`, `created_at`) VALUES
(2, 4, 'juan123', '1234', 'Juan Dela Cruz', 'PWD-12345', 'Active', 0, '2026-12-05 14:43:23'),
(3, 1, 'superadmin', 'admin123', 'PDAO Officer', NULL, 'Active', 0, '2026-12-05 14:47:44'),
(4, 2, 'assistant1', '1234', 'Ariane Rosagaso', NULL, 'Active', 0, '2026-12-05 14:58:08'),
(7, 1, 'admin', 'admin123', 'PDAO Officer', NULL, 'Active', 0, '2026-12-06 06:46:47'),
(8, 4, 'testuser', '$2y$10$xSg1nZwWHlObsHzbiPOtB.SbeHY7N8yEvchtQ0h4yZ0ERrY3xgO1K', 'Rhys', '1267', 'Active', 0, '2026-12-06 06:50:03'),
(9, 3, 'Pres', '$2y$10$iFPL90XhofkiS8KpcpCs7eMB5uGUBIC6eUxuLW89mpu4O0L7k/sRa', 'President Anna', '1293', 'Active', 0, '2026-12-07 05:42:33'),
(10, 2, 'Rhys', '$2y$10$oM6gWWAR2X8PPdFzEqnw8.gNKZPliC8/GHLmcwqu.G2cjdXly83F.', 'Hartley', NULL, 'Active', 0, '2026-12-07 05:53:55'),
(11, 4, 'bea', '$2y$10$AgLwUmv3yQq1aINQEy99euSoVJGYdZEJvYUlvbQLyXXelx06xM1..', 'Bea', '1111', 'Active', 0, '2026-12-07 05:56:57'),
(12, 4, 'sam', '$2y$10$dJWfanoDIwM/hUxEa2XzGOduKdN5eWv9iE/lHbeL.xVVz24Lmqoa6', 'sam', '333', 'Active', 0, '2026-12-07 06:02:00'),
(15, 3, 'pres_anna', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'President Anna', NULL, 'Active', 0, '2026-12-07 19:09:54'),
(18, 4, 'try', '$2y$10$f2uB/g1T1uTmorbgiV0EzOSc/EEKLqH03BDOSxivSzF/2bfGzjK/a', 'try', '1', 'Active', 0, '2026-12-07 20:51:30'),
(20, 4, 'glai', '$2y$10$DCeDuJwluVScjO0IA.BUIeh2WaMppIXnYGwFYuCVlCT0kgIlBqEXa', 'Kneejell Gaviola', '11-23-4', 'Pending', 0, '2026-12-13 13:15:35'),
(21, 4, 'jaja', '$2y$10$adWqGom040zdveD5Hgbz.ekHHwqLannetsuHhigTXoMmWyoGaz2yK', 'Jas Gome', '44', 'Pending', 0, '2026-12-13 13:48:46'),
(22, 4, 'ja', '$2y$10$PvsTS5gZf5pjPxltwqp6X.Yv0tT5hl0Mj5owgxpL.uQLbLWII16Qa', 'JAS', '1', 'Pending', 0, '2026-12-13 13:49:10'),
(23, 4, 'B', '$2y$10$yRmivN1dLhjXn9kb1YJJO.qFAKQ9rUSgGAC01oyqsUzx0NAHaovZ.', 'Barbie', '111', 'Pending', 0, '2026-12-13 13:59:53'),
(24, 4, 'Rhyss', '$2y$10$8qcsAE8jkbrndTYG8FGo0OMg12UjIKtaDcwTCPTGqsN0W424YF2XC', 'Hartley Serante', '93-23-54', 'Active', 0, '2026-12-13 14:15:27'),
(25, 4, 'ria', '$2y$10$wvlRZGAboQYaLCn/7iGGlOciCdlhk34MfbwaBPbuJmd1miHjnFzyS', 'Maria Lopez', '12-4-35', 'Active', 0, '2026-12-13 14:19:06');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `author_user_id` (`author_user_id`),
  ADD KEY `target_association_id` (`target_association_id`);

--
-- Indexes for table `announcement_photos`
--
ALTER TABLE `announcement_photos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `announcement_id` (`announcement_id`);

--
-- Indexes for table `assessments`
--
ALTER TABLE `assessments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `request_id` (`request_id`),
  ADD KEY `assessed_by_user_id` (`assessed_by_user_id`);

--
-- Indexes for table `assistance_records`
--
ALTER TABLE `assistance_records`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `request_id` (`request_id`),
  ADD KEY `released_by_user_id` (`released_by_user_id`);

--
-- Indexes for table `associations`
--
ALTER TABLE `associations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `calendar_events`
--
ALTER TABLE `calendar_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `fk_announcement` (`announcement_id`);

--
-- Indexes for table `discussion_posts`
--
ALTER TABLE `discussion_posts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `author_user_id` (`author_user_id`);

--
-- Indexes for table `discussion_replies`
--
ALTER TABLE `discussion_replies`
  ADD PRIMARY KEY (`id`),
  ADD KEY `post_id` (`post_id`),
  ADD KEY `author_user_id` (`author_user_id`);

--
-- Indexes for table `discussion_ticket_attachments`
--
ALTER TABLE `discussion_ticket_attachments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `post_id` (`post_id`),
  ADD KEY `request_id` (`request_id`),
  ADD KEY `attached_by_user_id` (`attached_by_user_id`);

--
-- Indexes for table `members`
--
ALTER TABLE `members`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD KEY `association_id` (`association_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `requests`
--
ALTER TABLE `requests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reference_number` (`reference_number`),
  ADD KEY `member_id` (`member_id`),
  ADD KEY `submitted_by_user_id` (`submitted_by_user_id`);

--
-- Indexes for table `request_documents`
--
ALTER TABLE `request_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `request_id` (`request_id`);

--
-- Indexes for table `request_replies`
--
ALTER TABLE `request_replies`
  ADD PRIMARY KEY (`id`),
  ADD KEY `request_id` (`request_id`),
  ADD KEY `sender_user_id` (`sender_user_id`);

--
-- Indexes for table `request_status_history`
--
ALTER TABLE `request_status_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `request_id` (`request_id`),
  ADD KEY `changed_by_user_id` (`changed_by_user_id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `role_id` (`role_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `announcement_photos`
--
ALTER TABLE `announcement_photos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `assessments`
--
ALTER TABLE `assessments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `assistance_records`
--
ALTER TABLE `assistance_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `associations`
--
ALTER TABLE `associations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=317;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=161;

--
-- AUTO_INCREMENT for table `calendar_events`
--
ALTER TABLE `calendar_events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `discussion_posts`
--
ALTER TABLE `discussion_posts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `discussion_replies`
--
ALTER TABLE `discussion_replies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `discussion_ticket_attachments`
--
ALTER TABLE `discussion_ticket_attachments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `members`
--
ALTER TABLE `members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=130;

--
-- AUTO_INCREMENT for table `requests`
--
ALTER TABLE `requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `request_documents`
--
ALTER TABLE `request_documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `request_replies`
--
ALTER TABLE `request_replies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `request_status_history`
--
ALTER TABLE `request_status_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `announcements`
--
ALTER TABLE `announcements`
  ADD CONSTRAINT `announcements_ibfk_1` FOREIGN KEY (`author_user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `announcements_ibfk_2` FOREIGN KEY (`target_association_id`) REFERENCES `associations` (`id`);

--
-- Constraints for table `announcement_photos`
--
ALTER TABLE `announcement_photos`
  ADD CONSTRAINT `announcement_photos_ibfk_1` FOREIGN KEY (`announcement_id`) REFERENCES `announcements` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `assessments`
--
ALTER TABLE `assessments`
  ADD CONSTRAINT `assessments_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `assessments_ibfk_2` FOREIGN KEY (`assessed_by_user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `assistance_records`
--
ALTER TABLE `assistance_records`
  ADD CONSTRAINT `assistance_records_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `assistance_records_ibfk_2` FOREIGN KEY (`released_by_user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `calendar_events`
--
ALTER TABLE `calendar_events`
  ADD CONSTRAINT `calendar_events_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_announcement` FOREIGN KEY (`announcement_id`) REFERENCES `announcements` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `discussion_posts`
--
ALTER TABLE `discussion_posts`
  ADD CONSTRAINT `discussion_posts_ibfk_1` FOREIGN KEY (`author_user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `discussion_replies`
--
ALTER TABLE `discussion_replies`
  ADD CONSTRAINT `discussion_replies_ibfk_1` FOREIGN KEY (`post_id`) REFERENCES `discussion_posts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `discussion_replies_ibfk_2` FOREIGN KEY (`author_user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `discussion_ticket_attachments`
--
ALTER TABLE `discussion_ticket_attachments`
  ADD CONSTRAINT `discussion_ticket_attachments_ibfk_1` FOREIGN KEY (`post_id`) REFERENCES `discussion_posts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `discussion_ticket_attachments_ibfk_2` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`),
  ADD CONSTRAINT `discussion_ticket_attachments_ibfk_3` FOREIGN KEY (`attached_by_user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `members`
--
ALTER TABLE `members`
  ADD CONSTRAINT `members_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `members_ibfk_2` FOREIGN KEY (`association_id`) REFERENCES `associations` (`id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `requests`
--
ALTER TABLE `requests`
  ADD CONSTRAINT `requests_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `requests_ibfk_2` FOREIGN KEY (`submitted_by_user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `request_documents`
--
ALTER TABLE `request_documents`
  ADD CONSTRAINT `request_documents_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `request_replies`
--
ALTER TABLE `request_replies`
  ADD CONSTRAINT `request_replies_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `request_replies_ibfk_2` FOREIGN KEY (`sender_user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `request_status_history`
--
ALTER TABLE `request_status_history`
  ADD CONSTRAINT `request_status_history_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `request_status_history_ibfk_2` FOREIGN KEY (`changed_by_user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
