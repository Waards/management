-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 06, 2026 at 09:25 AM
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
-- Database: `cianan_hr`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_log`
--

CREATE TABLE `activity_log` (
  `id` int(11) NOT NULL,
  `user` varchar(100) NOT NULL,
  `action` varchar(255) NOT NULL,
  `details` text DEFAULT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activity_log`
--

INSERT INTO `activity_log` (`id`, `user`, `action`, `details`, `created_at`) VALUES
(1, 'hrtest', 'Add applicant', 'Added applicant: test, position: test', '2026-03-11 16:46:36'),
(2, 'hrtest', 'Update status', 'Updated screening to Done for applicant ID 1: test', '2026-03-11 16:46:42'),
(3, 'hrtest', 'Update status', 'Updated initial to Done for applicant ID 1: test', '2026-03-11 16:46:43'),
(4, 'hrtest', 'Update status', 'Updated final to Done for applicant ID 1: test', '2026-03-11 16:46:44'),
(5, 'hrtest', 'Update requirements', 'Updated requirements for applicant ID 1: 8/8 required items completed, status set to Done', '2026-03-11 16:46:46'),
(6, 'hrtest', 'Update status', 'Updated orientation to Done for applicant ID 1: test', '2026-03-11 16:46:48'),
(7, 'hrtest', 'Update status', 'Updated screening to Not Started for applicant ID 1: test', '2026-03-11 17:27:27'),
(8, 'hrtest', 'Update status', 'Updated initial to Not Started for applicant ID 1: test', '2026-03-11 17:27:27'),
(9, 'hrtest', 'Update status', 'Updated final to Not Started for applicant ID 1: test', '2026-03-11 17:27:27'),
(10, 'hrtest', 'Update requirements', 'Updated requirements for applicant ID 1: 0/8 required items completed, status set to Not Started', '2026-03-11 17:27:27'),
(11, 'hrtest', 'Update status', 'Updated orientation to Not Started for applicant ID 1: test', '2026-03-11 17:27:27'),
(12, 'hrtest', 'Update status', 'Updated screening to Done for applicant ID 1: test', '2026-03-11 17:27:31'),
(13, 'hrtest', 'Update status', 'Updated initial to Done for applicant ID 1: test', '2026-03-11 17:27:32'),
(14, 'hrtest', 'Update status', 'Updated screening to Not Started for applicant ID 1: test', '2026-03-11 17:38:32'),
(15, 'hrtest', 'Update status', 'Updated initial to Not Started for applicant ID 1: test', '2026-03-11 17:38:32'),
(16, 'hrtest', 'Update status', 'Updated final to Not Started for applicant ID 1: test', '2026-03-11 17:38:32'),
(17, 'hrtest', 'Update status', 'Updated orientation to Not Started for applicant ID 1: test', '2026-03-11 17:38:32'),
(18, 'testadmin', 'registered', 'New user account created (dept: Admin)', '2026-03-12 08:11:35'),
(19, 'testadmin', 'logged in', 'IP: ::1', '2026-03-12 08:11:44'),
(20, 'testadmin', 'Add item', 'Added item: SUP-001 - test', '2026-03-12 08:12:06'),
(21, 'hr', 'registered', 'New user account created (dept: HR)', '2026-03-12 08:12:48'),
(22, 'hr', 'logged in', 'IP: ::1', '2026-03-12 08:13:00'),
(23, 'testadmin', 'logged in', 'IP: ::1', '2026-03-12 08:57:49'),
(24, 'testadmin', 'Add employee', 'Added employee: test - test', '2026-03-12 10:07:29'),
(25, 'testadmin', 'Delete employee', 'Deleted employee ID 1: test - test', '2026-03-12 10:07:38'),
(26, 'hr', 'logged in', 'IP: ::1', '2026-03-12 10:13:44'),
(27, 'hr', 'Add applicant', 'Added applicant: kenaz, position: test', '2026-03-12 10:15:39'),
(28, 'hr', 'Update status', 'Updated screening to In Progress for applicant ID 2: kenaz', '2026-03-12 10:16:32'),
(29, 'hr', 'Update status', 'Updated initial to Not Started for applicant ID 2: kenaz', '2026-03-12 10:16:32'),
(30, 'hr', 'Update requirements', 'Updated requirements for applicant ID 2: 0/8 required items completed, status set to Not Started', '2026-03-12 10:16:32'),
(31, 'hr', 'Update status', 'Updated final to Not Started for applicant ID 2: kenaz', '2026-03-12 10:16:32'),
(32, 'hr', 'Update status', 'Updated orientation to Not Started for applicant ID 2: kenaz', '2026-03-12 10:16:32'),
(33, 'hr', 'Update status', 'Updated screening to Done for applicant ID 2: kenaz', '2026-03-12 10:16:42'),
(34, 'hr', 'Update status', 'Updated initial to Done for applicant ID 2: kenaz', '2026-03-12 10:16:49'),
(35, 'hr', 'Update status', 'Updated final to Done for applicant ID 2: kenaz', '2026-03-12 10:16:52'),
(36, 'hr', 'Update status', 'Updated initial to Failed for applicant ID 2: kenaz', '2026-03-12 10:17:52'),
(37, 'hr', 'Update status', 'Updated final to Not Started for applicant ID 2: kenaz', '2026-03-12 10:17:52'),
(38, 'hr', 'Update status', 'Updated orientation to Not Started for applicant ID 2: kenaz', '2026-03-12 10:17:52'),
(39, 'hr', 'Update status', 'Updated initial to Done for applicant ID 2: kenaz', '2026-03-12 10:18:28'),
(40, 'hr', 'Update status', 'Updated final to Done for applicant ID 2: kenaz', '2026-03-12 10:18:44'),
(41, 'hr', 'Update requirements', 'Updated requirements for applicant ID 2: 8/8 required items completed, status set to Done', '2026-03-12 10:18:59'),
(42, 'hr', 'Update requirements', 'Updated requirements for applicant ID 2: 0/8 required items completed, status set to Not Started', '2026-03-12 10:19:09'),
(43, 'hr', 'Update status', 'Updated orientation to Not Started for applicant ID 2: kenaz', '2026-03-12 10:19:09'),
(44, 'hr', 'Update requirements', 'Updated requirements for applicant ID 2: 2/8 required items completed, status set to In Progress', '2026-03-12 10:19:28'),
(45, 'hr', 'Update status', 'Updated orientation to Not Started for applicant ID 2: kenaz', '2026-03-12 10:19:28'),
(46, 'hr', 'Update status', 'Updated orientation to Not Started for applicant ID 2: kenaz', '2026-03-12 10:19:38'),
(47, 'hr', 'Update requirements', 'Updated requirements for applicant ID 2: 8/8 required items completed, status set to Done', '2026-03-12 10:21:23'),
(48, 'hr', 'Update status', 'Updated orientation to Done for applicant ID 2: kenaz', '2026-03-12 10:21:50'),
(49, 'hr', 'Update status', 'Updated screening to Failed for applicant ID 2: kenaz', '2026-03-12 10:24:48'),
(50, 'hr', 'Update status', 'Updated initial to Not Started for applicant ID 2: kenaz', '2026-03-12 10:24:48'),
(51, 'hr', 'Update requirements', 'Updated requirements for applicant ID 2: 0/8 required items completed, status set to Not Started', '2026-03-12 10:24:48'),
(52, 'hr', 'Update status', 'Updated orientation to Not Started for applicant ID 2: kenaz', '2026-03-12 10:24:48'),
(53, 'hr', 'Update status', 'Updated final to Not Started for applicant ID 2: kenaz', '2026-03-12 10:24:48'),
(54, 'testadmin', 'logged in', 'IP: ::1', '2026-03-12 10:26:25'),
(55, 'testadmin', 'logged in', 'IP: ::1', '2026-03-12 10:42:34'),
(56, 'testadmin', 'Add employee', 'Added employee: 7520301 - Acosta , Marvin', '2026-03-12 14:43:08'),
(57, 'testadmin', 'Edit attendance', 'Updated attendance for employee ID 1 on 2026-03-01', '2026-03-12 14:43:23'),
(58, 'superadmin', 'logged in', 'IP: ::1', '2026-03-12 14:46:36'),
(59, 'superadmin', 'Edit attendance', 'Updated attendance for employee ID 1 on 2026-03-02', '2026-03-12 15:09:10'),
(60, 'superadmin', 'Edit attendance', 'Updated attendance for employee ID 1 on 2026-03-03', '2026-03-12 15:09:56'),
(61, 'superadmin', 'Edit attendance', 'Updated attendance for employee ID 1 on 2026-03-04', '2026-03-12 15:10:02'),
(62, 'superadmin', 'Stock IN', 'Item: SUP-001 - test, Qty: 13, Ref: , Handled by: ', '2026-03-12 15:39:47'),
(63, 'superadmin', 'Add item', 'Added item: SUP-002 - test', '2026-03-12 15:39:58'),
(64, 'superadmin', 'Stock IN', 'Item: SUP-001 - test, Qty: 1, Ref: IN-SUPPLY-2026-0002, Handled by: superadmin', '2026-03-12 15:42:17'),
(65, 'superadmin', 'Add item', 'Added item: SUP-011 - ballpen', '2026-03-12 15:51:47'),
(66, 'superadmin', 'Delete item', 'Deleted item: SUP-011 - ballpen and all its transactions', '2026-03-12 15:56:33'),
(67, 'superadmin', 'Delete item', 'Deleted item: SUP-011 - ballpen and all its transactions', '2026-03-12 15:56:39'),
(68, 'superadmin', 'Delete item', 'Deleted item: SUP-011 - ballpen and all its transactions', '2026-03-12 15:56:44'),
(69, 'superadmin', 'Delete item', 'Deleted item: SUP-011 - ballpen and all its transactions', '2026-03-12 16:01:10'),
(70, 'superadmin', 'Delete item', 'Deleted item: SUP-011 - ballpen and all its transactions', '2026-03-12 16:01:48'),
(71, 'superadmin', 'Delete item', 'Deleted item: SUP-011 - ballpen and all its transactions', '2026-03-12 16:02:42'),
(72, 'superadmin', 'Delete item', 'Deleted item: SUP-011 - ballpen and all its transactions', '2026-03-12 16:05:09'),
(73, 'superadmin', 'Delete item', 'Deleted item: SUP-002 - test and all its transactions', '2026-03-12 16:05:18'),
(74, 'superadmin', 'Delete item', 'Deleted item: SUP-011 - ballpen and all its transactions', '2026-03-12 16:30:15'),
(75, 'superadmin', 'Delete item', 'Deleted item: SUP-011 - ballpen and all its transactions', '2026-03-12 16:30:29'),
(76, 'superadmin', 'Delete item', 'Deleted item: SUP-001 - test and all its transactions', '2026-03-12 16:33:12'),
(77, 'superadmin', 'Delete item', 'Deleted item: SUP-011 - ballpen and all its transactions', '2026-03-12 16:33:17'),
(78, 'superadmin', 'Delete item', 'Deleted item: SUP-011 - ballpen and all its transactions', '2026-03-12 16:33:21'),
(79, 'superadmin', 'Delete item', 'Deleted item: SUP-011 - ballpen and all its transactions', '2026-03-12 16:33:26'),
(80, 'superadmin', 'Delete item', 'Deleted item: SUP-001 - test and all its transactions', '2026-03-12 16:33:36'),
(81, 'superadmin', 'Stock IN', 'Item: SUP-011 - ballpen, Qty: 1, Ref: , Handled by: ', '2026-03-12 16:33:40'),
(82, 'superadmin', 'Stock IN', 'Item: SUP-001 - test, Qty: 1, Ref: , Handled by: ', '2026-03-12 16:33:51'),
(83, 'superadmin', 'Delete item', 'Deleted item: SUP-011 - ballpen and all its transactions', '2026-03-12 16:33:58'),
(84, 'superadmin', 'Delete item', 'Deleted item: SUP-011 - ballpen and all its transactions', '2026-03-12 16:34:17'),
(85, 'superadmin', 'Delete item', 'Deleted item: SUP-011 - ballpen and all its transactions', '2026-03-12 16:34:30'),
(86, 'superadmin', 'Delete item', 'Deleted item: SUP-011 - ballpen and all its transactions', '2026-03-12 16:34:54'),
(87, 'superadmin', 'Delete item', 'Deleted item: SUP-001 - test and all its transactions', '2026-03-12 16:35:25'),
(88, 'superadmin', 'Delete item', 'Deleted item: SUP-011 - ballpen and all its transactions', '2026-03-12 16:44:07'),
(89, 'superadmin', 'Add item', 'Added item: SUP-012 - ballpen', '2026-03-12 16:47:33'),
(90, 'superadmin', 'Delete item', 'Deleted item: SUP-012 - ballpen and all its transactions', '2026-03-12 16:47:36'),
(91, 'superadmin', 'Delete item', 'Deleted item: SUP-011 - ballpen and all its transactions', '2026-03-12 16:48:21'),
(92, 'superadmin', 'Delete item', 'Deleted item: SUP-011 - ballpen and all its transactions', '2026-03-12 16:59:25'),
(93, 'superadmin', 'Add item', 'Added item: SUP-013 - ballpen', '2026-03-12 16:59:52'),
(94, 'superadmin', 'Stock OUT', 'Item: SUP-013 - ballpen, Qty: 3, Ref: OUT-SUPPLY-2026-0002, Handled by: superadmin', '2026-03-12 17:00:01'),
(95, 'superadmin', 'Delete item', 'Deleted item: SUP-013 - ballpen and all its transactions', '2026-03-12 17:00:08'),
(96, 'superadmin', 'Add item', 'Added item: SUP-014 - ballpen', '2026-03-12 17:01:01'),
(97, 'superadmin', 'Stock IN', 'Item: SUP-014 - ballpen, Qty: 3, Ref: , Handled by: ', '2026-03-12 17:01:06'),
(98, 'superadmin', 'Stock IN', 'Item: SUP-014 - ballpen, Qty: 190909090909090, Ref: , Handled by: ', '2026-03-12 17:01:11'),
(99, 'superadmin', 'Update item', 'Updated item: SUP-014 -> SUP-014, ballpen -> ballpen', '2026-03-12 17:04:32'),
(100, 'superadmin', 'Update item', 'Updated item: SUP-014 -> SUP-014, ballpen -> ballpen', '2026-03-12 17:12:05'),
(101, 'superadmin', 'Update item', 'Updated item: SUP-014 -> SUP-014, ballpen -> ballpen', '2026-03-12 17:12:13'),
(102, 'superadmin', 'Delete item', 'Deleted item: SUP-014 - ballpen and all its transactions', '2026-03-12 17:12:17'),
(103, 'superadmin', 'Add item', 'Added item: SUP-015 - test', '2026-03-12 17:12:29'),
(104, 'superadmin', 'Add item', 'Added item: SUP-016 - test', '2026-03-12 17:13:17'),
(105, 'superadmin', 'Delete item', 'Deleted item: SUP-016 - test and all its transactions', '2026-03-12 17:21:36'),
(106, 'superadmin', 'Add item', 'Added item: SUP-017 - test', '2026-03-12 17:21:45'),
(107, 'superadmin', 'Stock IN', 'Item: SUP-017 - test, Qty: 3, Ref: IN-SUPPLY-2026-0004, Handled by: superadmin', '2026-03-12 17:21:53'),
(108, 'superadmin', 'Stock IN', 'Item: SUP-017 - test, Qty: 6, Ref: IN-SUPPLY-2026-0006, Handled by: superadmin', '2026-03-12 17:21:57'),
(109, 'superadmin', 'Update item', 'Updated item: SUP-017 -> SUP-017, test -> test', '2026-03-12 17:22:05'),
(110, 'superadmin', 'Stock OUT', 'Item: SUP-017 - test, Qty: 3, Ref: , Handled by: ', '2026-03-12 17:26:44'),
(111, 'superadmin', 'Stock OUT', 'Item: SUP-017 - test, Qty: 4, Ref: , Handled by: ', '2026-03-12 17:26:54'),
(112, 'superadmin', 'Add employee', 'Added employee: 7520225 - Algaba , Thalia', '2026-03-12 18:03:38'),
(113, 'superadmin', 'Edit attendance', 'Updated attendance for employee ID 2 on 2026-03-01', '2026-03-12 18:03:44'),
(114, 'superadmin', 'Edit attendance', 'Updated attendance for employee ID 2 on 2026-03-01', '2026-03-12 18:03:54'),
(115, 'testadmin', 'logged in', 'IP: ::1', '2026-03-13 07:48:10'),
(116, 'testadmin', 'Edit attendance', 'Updated attendance for employee ID 2 on 2026-03-01', '2026-03-13 07:50:27'),
(117, 'testadmin', 'Edit attendance', 'Updated attendance for employee ID 2 on 2026-03-01', '2026-03-13 07:50:44'),
(118, 'testadmin', 'Edit attendance', 'Updated attendance for employee ID 2 on 2026-03-01', '2026-03-13 07:50:48'),
(119, 'testadmin', 'Edit attendance', 'Updated attendance for employee ID 2 on 2026-03-02', '2026-03-13 07:51:12'),
(120, 'testadmin', 'Delete employee', 'Deleted employee ID 2: 7520225 - Algaba , Thalia', '2026-03-13 07:53:48'),
(121, 'testadmin', 'Delete employee', 'Deleted employee ID 1: 7520301 - Acosta , Marvin', '2026-03-13 07:53:50'),
(122, 'testadmin', 'Add employee', 'Added employee: test - test', '2026-03-13 08:01:08'),
(123, 'testadmin', 'Delete employee', 'Deleted employee ID 3: test - test', '2026-03-13 08:08:23'),
(124, 'testadmin', 'Add employee', 'Added employee: 123 - test', '2026-03-13 08:08:35'),
(125, 'testadmin', 'Delete employee', 'Deleted employee ID 4: 123 - test', '2026-03-13 08:10:41'),
(126, 'testadmin', 'Add employee', 'Added employee: testt - test', '2026-03-13 08:10:56'),
(127, 'testadmin', 'Add employee', 'Added employee: 213 - test', '2026-03-13 08:13:38'),
(128, 'testadmin', 'Add employee', 'Added employee: 23 - we', '2026-03-13 08:13:55'),
(129, 'testadmin', 'Add employee', 'Added employee: 2d - ed', '2026-03-13 08:14:27'),
(130, 'testadmin', 'Delete employee', 'Deleted employee ID 8: 2d - ed', '2026-03-13 08:22:43'),
(131, 'testadmin', 'Delete employee', 'Deleted employee ID 7: 23 - we', '2026-03-13 08:22:44'),
(132, 'testadmin', 'Delete employee', 'Deleted employee ID 6: 213 - test', '2026-03-13 08:22:46'),
(133, 'testadmin', 'Delete employee', 'Deleted employee ID 5: testt - test', '2026-03-13 08:22:47'),
(134, 'testadmin', 'Add employee', 'Added employee: 7520253 - Arcenas , Renerose', '2026-03-13 08:23:35'),
(135, 'testadmin', 'Add employee', 'Added employee: 89 - ken', '2026-03-13 08:48:44'),
(136, 'testadmin', 'Delete employee', 'Soft deleted employee: 89 - ken', '2026-03-13 08:58:21'),
(137, 'testadmin', 'Add employee', 'Added employee: 90 - tes', '2026-03-13 08:59:16'),
(138, 'testadmin', 'Add employee', 'Added employee: 8 - O1', '2026-03-13 09:04:06'),
(139, 'superadmin', 'logged in', 'IP: ::1', '2026-03-13 09:11:31'),
(140, 'testadmin', 'logged in', 'IP: ::1', '2026-03-13 09:33:32'),
(141, 'hr', 'logged in', 'IP: ::1', '2026-03-13 09:36:47'),
(142, 'hr', 'Update status', 'Updated screening to Done for applicant ID 1: test', '2026-03-13 09:36:57'),
(143, 'hr', 'Update status', 'Updated initial to Done for applicant ID 1: test', '2026-03-13 09:36:58'),
(144, 'hr', 'Update status', 'Updated final to Done for applicant ID 1: test', '2026-03-13 09:36:59'),
(145, 'hr', 'Update requirements', 'Updated requirements for applicant ID 1: 8/8 required items completed, status set to Done', '2026-03-13 09:37:03'),
(146, 'hr', 'Update status', 'Updated orientation to Done for applicant ID 1: test', '2026-03-13 09:37:04'),
(147, 'testadmin', 'logged in', 'IP: ::1', '2026-03-13 09:37:33'),
(148, 'testadmin', 'logged in', 'IP: ::1', '2026-03-13 09:41:54'),
(149, 'testadmin', 'Add item', 'Added item: SUP-018 - ballpen', '2026-03-13 10:16:04'),
(150, 'testadmin', 'Stock IN', 'Item: SUP-018 - ballpen, Qty: 7, Ref: IN-SUPPLY-2026-0008, Handled by: testadmin', '2026-03-13 10:16:07'),
(151, 'testadmin', 'Add item', 'Added item: SUP-019 - bond paper a4', '2026-03-13 10:26:21'),
(152, 'testadmin', 'Update item', 'Updated item: SUP-018 -> SUP-018, ballpen -> ballpen', '2026-03-13 10:26:34'),
(153, 'testadmin', 'Add item', 'Added item: SUP-020 - bond paper a4', '2026-03-13 10:27:26'),
(154, 'testadmin', 'Stock IN', 'Item: SUP-020 - bond paper a4, Qty: 2, Ref: IN-SUPPLY-2026-0012, Handled by: testadmin', '2026-03-13 10:27:34'),
(155, 'testadmin', 'Add item', 'Added item: SUP-021 - Clip', '2026-03-13 10:35:32'),
(156, 'testadmin', 'Stock IN', 'Item: SUP-021 - Clip, Qty: 10, Ref: IN-SUPPLY-2026-0014, Handled by: testadmin', '2026-03-13 10:36:34'),
(157, 'testadmin', 'Stock OUT', 'Item: SUP-021 - Clip, Qty: 5, Ref: OUT-SUPPLY-2026-0004, Handled by: testadmin', '2026-03-13 10:40:31'),
(158, 'testadmin', 'Delete item', 'Deleted item: SUP-018 - ballpen and all its transactions', '2026-03-13 11:22:40'),
(159, 'testadmin', 'Delete item', 'Deleted item: SUP-019 - bond paper a4 and all its transactions', '2026-03-13 11:22:42'),
(160, 'testadmin', 'Delete item', 'Deleted item: SUP-020 - bond paper a4 and all its transactions', '2026-03-13 11:22:43'),
(161, 'testadmin', 'Delete item', 'Deleted item: SUP-021 - Clip and all its transactions', '2026-03-13 11:22:44'),
(162, 'testadmin', 'Delete item', 'Deleted item: SUP-017 - test and all its transactions', '2026-03-13 11:22:44'),
(163, 'testadmin', 'Add item', 'Added item: SUP-022 - bond paper a4 (Beginning Balance: 6)', '2026-03-13 11:24:11'),
(164, 'testadmin', 'Stock IN', 'Item: SUP-022 - bond paper a4, Qty: 10, Price: 200.00, Previous: 6, Actual: 16, Ref: IN-SUPPLY-2026-0018, Handled by: testadmin', '2026-03-13 11:24:16'),
(165, 'testadmin', 'Stock OUT', 'Item: SUP-022 - bond paper a4, Qty: 9, Price: 200.00, Previous: 16, Actual: 7, Ref: OUT-SUPPLY-2026-0005, Handled by: testadmin', '2026-03-13 11:26:20'),
(166, 'testadmin', 'Stock IN', 'Item: SUP-022 - bond paper a4, Qty: 190, Price: 200.00, Previous: 7, Actual: 197, Ref: IN-SUPPLY-2026-0019, Handled by: testadmin', '2026-03-13 11:33:22'),
(167, 'testadmin', 'Stock OUT', 'Item: SUP-022 - bond paper a4, Qty: 120, Price: 200.00, Previous: 197, Actual: 77, Ref: OUT-SUPPLY-2026-0006, Handled by: testadmin', '2026-03-13 11:33:39'),
(168, 'testadmin', 'Add item', 'Added item: SUP-023 - ballpen (Beginning Balance: 5)', '2026-03-13 11:39:32'),
(169, 'testadmin', 'Stock OUT', 'Item: SUP-023 - ballpen, Qty: 2, Price: 80.00, Previous: 5, Actual: 3, Ref: OUT-SUPPLY-2026-0008, Handled by: testadmin', '2026-03-13 11:39:42'),
(170, 'testadmin', 'Add item', 'Added item: SUP-024 - Clip (Beginning Balance: 5)', '2026-03-13 11:40:12'),
(171, 'testadmin', 'Stock OUT', 'Item: SUP-024 - Clip, Qty: 5, Price: 90.00, Previous: 5, Actual: 0, Ref: OUT-SUPPLY-2026-0010, Handled by: testadmin', '2026-03-13 11:40:26'),
(172, 'testadmin', 'Add item', 'Added item: SUP-025 - laminating sheets (Beginning Balance: 5000)', '2026-03-13 11:50:12'),
(173, 'testadmin', 'Stock IN', 'Item: SUP-025 - laminating sheets, Qty: 5000, Price: 5.00, Previous: 0, Actual: 5000, Ref: IN-SUPPLY-2026-0025, Handled by: testadmin', '2026-03-13 11:51:33'),
(174, 'testadmin', 'Stock OUT', 'Item: SUP-025 - laminating sheets, Qty: 399, Price: 5.00, Previous: 5000, Actual: 4601, Ref: OUT-SUPPLY-2026-0014, Handled by: testadmin', '2026-03-13 11:51:51'),
(175, 'testadmin', 'Stock IN', 'Item: SUP-025 - laminating sheets, Qty: 500, Price: 5.00, Previous: 4601, Actual: 5101, Ref: IN-SUPPLY-2026-0027, Handled by: testadmin', '2026-03-13 11:54:32'),
(176, 'testadmin', 'logged in', 'IP: ::1', '2026-03-17 08:03:44'),
(177, 'testadmin', 'Stock IN', 'Item: SUP-023 - ballpen, Qty: 3, Price: 80.00, Previous: 3, Actual: 6, Ref: IN-SUPPLY-2026-0029, Handled by: testadmin', '2026-03-17 08:06:36'),
(178, 'testadmin', 'Stock IN', 'Item: SUP-023 - ballpen, Qty: 190, Price: 80.00, Previous: 6, Actual: 196, Ref: IN-SUPPLY-2026-0030, Handled by: testadmin', '2026-03-17 08:46:48'),
(179, 'superadmin', 'logged in', 'IP: ::1', '2026-03-17 08:49:21'),
(180, 'superadmin', 'Lock applicant', 'Toggled lock for applicant ID 2: kenaz', '2026-03-17 09:14:51'),
(181, 'superadmin', 'Unlock applicant', 'Toggled lock for applicant ID 2: kenaz', '2026-03-17 09:14:52'),
(182, 'superadmin', 'Delete employee', 'Soft deleted employee: 8 - O1', '2026-03-17 09:28:49'),
(183, 'testadmin', 'logged in', 'IP: ::1', '2026-03-17 09:30:58'),
(184, 'testadmin', 'Add employee', 'Added employee: 7520534 - Marata, Argie Pahos', '2026-03-17 09:38:53'),
(185, 'testadmin', 'Add employee', 'Added employee: 7520258 - Micosa, Alvin Magsino', '2026-03-17 09:39:36'),
(186, 'testadmin', 'Add employee', 'Added employee: 7520402 - Mondia, Arnel Tamayo', '2026-03-17 09:40:58'),
(187, 'testadmin', 'Add employee', 'Added employee: 7520684 - Acebo, Roldan Borinaga', '2026-03-17 09:41:29'),
(188, 'testadmin', 'Add employee', 'Added employee: 7520301 - Acosta, Marvin Lontoc', '2026-03-17 09:42:23'),
(189, 'testadmin', 'Add employee', 'Added employee: 7520265 - Arciaga, Reymond Novelo', '2026-03-17 09:42:37'),
(190, 'testadmin', 'Add employee', 'Added employee: 7520440 - Arenas Jr., Marlon Delos Reyes', '2026-03-17 09:43:05'),
(191, 'testadmin', 'Add employee', 'Added employee: 7520576 - Balcorza, Christian Dave Daguimol', '2026-03-17 09:43:37'),
(192, 'testadmin', 'Add employee', 'Added employee: 7520515 - Bautista, Mary Grace Olfato', '2026-03-17 09:44:14'),
(193, 'testadmin', 'Add employee', 'Added employee: 7520605 - Bersabal, Shaira Mae Cecilio', '2026-03-17 09:44:32'),
(194, 'testadmin', 'Add employee', 'Added employee: 7520622 - Bordeos, May', '2026-03-17 09:44:49'),
(195, 'testadmin', 'Add employee', 'Added employee: 7520693 - Caaran, Ferdinand Pilos', '2026-03-17 09:45:11'),
(196, 'testadmin', 'Add employee', 'Added employee: 7520678 - Cabaltera, Romel Mingo', '2026-03-17 09:45:47'),
(197, 'testadmin', 'Add employee', 'Added employee: 7520387 - Ceneta, Dennis Perez', '2026-03-17 09:48:01'),
(198, 'testadmin', 'Add employee', 'Added employee: 7520673 - Cordero, Jesiel May Erosa', '2026-03-17 09:48:19'),
(199, 'testadmin', 'Add employee', 'Added employee: 7520353 - Corong, Rina Mae Jalbuena', '2026-03-17 09:48:39'),
(200, 'testadmin', 'Add employee', 'Added employee: 7520615 - Delos Santos, Jaymar', '2026-03-17 09:49:04'),
(201, 'testadmin', 'Add employee', 'Added employee: 7520566 - Deputo, Irene Pagacpac', '2026-03-17 09:49:20'),
(202, 'testadmin', 'Add employee', 'Added employee: 7520564 - Estrel, John Kenneth Cabrigas', '2026-03-17 09:50:16'),
(203, 'testadmin', 'Add employee', 'Added employee: 7520247 - Facundo, Jhon Aris Felix', '2026-03-17 09:50:37'),
(204, 'testadmin', 'Add employee', 'Added employee: 7520660 - Fajardo, Adrian Leonico', '2026-03-17 09:52:11'),
(205, 'testadmin', 'Add employee', 'Added employee: 7520491 - Gerodiaz, Jhon Mark Martinez', '2026-03-17 09:52:28'),
(206, 'testadmin', 'Add employee', 'Added employee: 7520298 - Landicho, Dolores Pagkaligawan', '2026-03-17 09:54:43'),
(207, 'testadmin', 'Add employee', 'Added employee: 7520374 - Libres, Merie Anne Cathlyn Sia', '2026-03-17 09:55:06'),
(208, 'testadmin', 'Update employee', 'Updated employee ID 35', '2026-03-17 09:56:12'),
(209, 'testadmin', 'Update employee', 'Updated employee ID 36', '2026-03-17 09:56:25'),
(210, 'testadmin', 'Add employee', 'Added employee: 7520590 - Lojoya, Gina Banico', '2026-03-17 09:58:11'),
(211, 'testadmin', 'Add employee', 'Added employee: 7520694 - Lonceras, Alfredo', '2026-03-17 09:58:26'),
(212, 'testadmin', 'Add employee', 'Added employee: 7520408 - Lumogdang, Jaylu Rico', '2026-03-17 10:00:50'),
(213, 'testadmin', 'Add employee', 'Added employee: 7520319 - Manceras, Ariel Escobido', '2026-03-17 10:01:47'),
(214, 'testadmin', 'Add employee', 'Added employee: 7520677 - Matunog, Wigie', '2026-03-17 10:02:01'),
(215, 'testadmin', 'Add employee', 'Added employee: 7520638 - Melgar, Charlie R', '2026-03-17 10:02:20'),
(216, 'testadmin', 'Add employee', 'Added employee: 7520266 - Melgar, Charlotte Rocero', '2026-03-17 10:02:30'),
(217, 'testadmin', 'Add employee', 'Added employee: 7520492 - Milano, Aldrin Los Anes', '2026-03-17 10:02:41'),
(218, 'testadmin', 'Add employee', 'Added employee: 7520531 - Morales, Emelita Sariego', '2026-03-17 10:02:55'),
(219, 'testadmin', 'Add employee', 'Added employee: 7520386 - Nazarrea, Angelo Millares', '2026-03-17 10:04:02'),
(220, 'testadmin', 'Add employee', 'Added employee: 7520695 - Opena, John Clark Llantos', '2026-03-17 10:04:23'),
(221, 'testadmin', 'Add employee', 'Added employee: 7520414 - Pablo, Gicel Tumbaga', '2026-03-17 10:04:34'),
(222, 'testadmin', 'Update employee', 'Updated employee ID 13', '2026-03-17 10:06:01'),
(223, 'testadmin', 'Update employee', 'Updated employee ID 14', '2026-03-17 10:06:34'),
(224, 'testadmin', 'Update employee', 'Updated employee ID 15', '2026-03-17 10:06:41'),
(225, 'testadmin', 'Add employee', 'Added employee: 7520309 - Pacheco, Maricar Cabigan', '2026-03-17 10:07:30'),
(226, 'testadmin', 'Add employee', 'Added employee: 7520646 - Patalinghog, Joe Ohina', '2026-03-17 10:07:42'),
(227, 'testadmin', 'Add employee', 'Added employee: 7520570 - Poblete, Emerson Luistro', '2026-03-17 10:07:56'),
(228, 'testadmin', 'Add employee', 'Added employee: Pulgo, Jonathan - Compounding', '2026-03-17 10:08:10'),
(229, 'testadmin', 'Add employee', 'Added employee: 7520526 - Rabe, Realyn Dique', '2026-03-17 10:08:28'),
(230, 'testadmin', 'Add employee', 'Added employee: 7520653 - Rebamba, Fernan Dayta', '2026-03-17 10:08:42'),
(231, 'testadmin', 'Add employee', 'Added employee: 7520488 - Recto, Marilyn Brondo', '2026-03-17 10:09:31'),
(232, 'testadmin', 'Add employee', 'Added employee: 7520626 - Sambrano, Anthony Valenzona', '2026-03-17 10:09:47'),
(233, 'testadmin', 'Add employee', 'Added employee: 7520327 - Sejera, Analou Dalumpines', '2026-03-17 10:10:01'),
(234, 'testadmin', 'Add employee', 'Added employee: 7520592 - Tapia, Alice Bawe', '2026-03-17 10:10:18'),
(235, 'testadmin', 'Add employee', 'Added employee: 7520418 - Tocmo, Johanna Matutino', '2026-03-17 10:10:32'),
(236, 'testadmin', 'Add employee', 'Added employee: 7520351 - Villa, Emelita Panaguiton', '2026-03-17 10:10:43'),
(237, 'testadmin', 'Add employee', 'Added employee: 7520433 - Villaluz, Ereneo Erjas', '2026-03-17 10:10:57'),
(238, 'testadmin', 'Add employee', 'Added employee: 7520594 - Alinsoot, Angelyn Monacillo', '2026-03-17 10:11:40'),
(239, 'testadmin', 'Add employee', 'Added employee: 7520681 - Alvarado, Emily Onrubia', '2026-03-17 10:12:04'),
(240, 'testadmin', 'Add employee', 'Added employee: 7520253 - Arcenas, Renerose Haudar', '2026-03-17 10:12:44'),
(241, 'testadmin', 'Add employee', 'Added employee: 7520389 - Baclao, Arlyn Abueg', '2026-03-17 10:12:53'),
(242, 'testadmin', 'Add employee', 'Added employee: 7520538 - Bantillo, Jessel Torrepalma', '2026-03-17 10:13:26'),
(243, 'testadmin', 'Add employee', 'Added employee: 7520434 - Biescas, Milky Abainza', '2026-03-17 10:14:04'),
(244, 'testadmin', 'Add employee', 'Added employee: 7520697 - Binlayo, Angelica Mila', '2026-03-17 10:14:19'),
(245, 'testadmin', 'Add employee', 'Added employee: 7520529 - Calixtro, Lioniza Gutierrez', '2026-03-17 10:14:29'),
(246, 'testadmin', 'Add employee', 'Added employee: 7520540 - Casaul, Christine Mae Almonte', '2026-03-17 10:14:45'),
(247, 'testadmin', 'Add employee', 'Added employee: 7520537 - De Roxas, Arine De Roxas', '2026-03-17 10:14:55'),
(248, 'testadmin', 'Add employee', 'Added employee: 7520232 - Dimaranan, Luvy Limosinero', '2026-03-17 10:15:10'),
(249, 'testadmin', 'Add employee', 'Added employee: 7520407 - Galera, Joshua Cerbito', '2026-03-17 10:15:26'),
(250, 'testadmin', 'Add employee', 'Added employee: 7520629 - Lagarto, Wilmar Pahila', '2026-03-17 10:15:41'),
(251, 'testadmin', 'Add employee', 'Added employee: 7520682 - Lajato, Maribel Oyzon', '2026-03-17 10:15:53'),
(252, 'testadmin', 'Add employee', 'Added employee: 7520228 - Nudo, Lucy Tadios', '2026-03-17 10:17:21'),
(253, 'testadmin', 'Add employee', 'Added employee: 7520624 - Papio, Geraldine Santos', '2026-03-17 10:17:31'),
(254, 'testadmin', 'Add employee', 'Added employee: 7520329 - Pundavela Jr., Medardo Tuonan', '2026-03-17 10:18:20'),
(255, 'testadmin', 'Add employee', 'Added employee: 7520630 - Remoticado, Robert John Rivera', '2026-03-17 10:22:43'),
(256, 'testadmin', 'Add employee', 'Added employee: 7520649 - Sebastian, Jemaico Napigkit', '2026-03-17 10:23:10'),
(257, 'testadmin', 'Add employee', 'Added employee: 7520321 - Telimban, Jaime Jr Rustia', '2026-03-17 10:23:24'),
(258, 'testadmin', 'Add employee', 'Added employee: 7520606 - Ronquez, Fibby Atienza', '2026-03-17 10:23:46'),
(259, 'testadmin', 'Add employee', 'Added employee: 7520533 - Saromines, Evelin Rilabo', '2026-03-17 10:24:04'),
(260, 'superadmin', 'logged in', 'IP: ::1', '2026-03-17 11:37:42'),
(261, 'hr', 'logged in', 'IP: ::1', '2026-03-17 13:54:35'),
(262, 'hr', 'Lock applicant', 'Toggled lock for applicant ID 2: kenaz', '2026-03-17 13:55:46'),
(263, 'hr', 'Unlock applicant', 'Toggled lock for applicant ID 2: kenaz', '2026-03-17 13:55:47'),
(264, 'hr', 'logged in', 'IP: ::1', '2026-03-17 14:35:14'),
(265, 'hr', 'logged in', 'IP: ::1', '2026-03-18 07:51:01'),
(266, 'superadmin', 'logged in', 'IP: ::1', '2026-03-18 08:10:57'),
(267, 'superadmin', 'Add applicant', 'Added applicant: Of Alyssa, position: test', '2026-03-18 08:33:03'),
(268, 'superadmin', 'Update status', 'Updated screening to Done for applicant ID 3: Of Alyssa', '2026-03-18 08:33:11'),
(269, 'superadmin', 'Update status', 'Updated initial to Failed for applicant ID 3: Of Alyssa', '2026-03-18 08:33:13'),
(270, 'superadmin', 'Update status', 'Updated final to Not Started for applicant ID 3: Of Alyssa', '2026-03-18 08:33:13'),
(271, 'superadmin', 'Update status', 'Updated orientation to Not Started for applicant ID 3: Of Alyssa', '2026-03-18 08:33:13'),
(272, 'superadmin', 'Update requirements', 'Updated requirements for applicant ID 3: 0/8 required items completed, status set to Not Started', '2026-03-18 08:33:13'),
(273, 'superadmin', 'Update applicant', 'Updated applicant ID 3: Of Alyssa -> Appliying job please, test -> test', '2026-03-18 08:35:35'),
(274, 'hr', 'logged in', 'IP: ::1', '2026-03-18 08:58:12'),
(275, 'testadmin', 'logged in', 'IP: ::1', '2026-03-18 09:00:20'),
(276, 'hr', 'logged in', 'IP: ::1', '2026-03-18 09:04:50'),
(277, 'testadmin', 'logged in', 'IP: ::1', '2026-03-18 09:31:31'),
(278, 'hr', 'logged in', 'IP: ::1', '2026-03-18 10:17:05'),
(279, 'testadmin', 'logged in', 'IP: ::1', '2026-03-18 10:46:05'),
(280, 'hr', 'logged in', 'IP: ::1', '2026-03-18 10:49:03'),
(281, 'hr', 'Update status', 'Updated initial to Not Started for applicant ID 1: test', '2026-03-18 11:14:48'),
(282, 'hr', 'Update status', 'Updated final to Not Started for applicant ID 1: test', '2026-03-18 11:14:49'),
(283, 'hr', 'Update requirements', 'Updated requirements for applicant ID 1: 0/8 required items completed, status set to Not Started', '2026-03-18 11:14:49'),
(284, 'hr', 'Update status', 'Updated screening to Not Started for applicant ID 1: test', '2026-03-18 11:14:50'),
(285, 'hr', 'Update status', 'Updated initial to Not Started for applicant ID 1: test', '2026-03-18 11:14:50'),
(286, 'hr', 'Update status', 'Updated final to Not Started for applicant ID 1: test', '2026-03-18 11:14:50'),
(287, 'hr', 'Update status', 'Updated screening to In Progress for applicant ID 1: test', '2026-03-18 11:24:33'),
(288, 'hr', 'Update status', 'Updated initial to Not Started for applicant ID 1: test', '2026-03-18 11:24:33'),
(289, 'hr', 'Update status', 'Updated final to Not Started for applicant ID 1: test', '2026-03-18 11:24:33'),
(290, 'hr', 'Update status', 'Updated screening to Done for applicant ID 1: test', '2026-03-18 11:24:34'),
(291, 'hr', 'Update status', 'Updated initial to Done for applicant ID 1: test', '2026-03-18 11:24:36'),
(292, 'hr', 'Update status', 'Updated final to Done for applicant ID 1: test', '2026-03-18 11:24:37'),
(293, 'hr', 'Update requirements', 'Updated requirements for applicant ID 1: 8/8 required items completed, status set to Done', '2026-03-18 11:24:40'),
(294, 'hr', 'Update requirements', 'Updated requirements for applicant ID 1: 0/8 required items completed, status set to Not Started', '2026-03-18 11:36:21'),
(295, 'hr', 'Update requirements', 'Updated requirements for applicant ID 1: 8/8 required items completed, status set to Done', '2026-03-18 11:36:24'),
(296, 'hr', 'logged in', 'IP: ::1', '2026-03-19 08:21:04'),
(297, 'hr', 'Update requirements', 'Updated requirements for applicant ID 1: 0/8 required items completed, status set to Not Started', '2026-03-19 09:30:17'),
(298, 'hr', 'Update requirements', 'Updated requirements for applicant ID 1: 8/8 required items completed, status set to Done', '2026-03-19 09:30:34'),
(299, 'hr', 'Update requirements', 'Updated requirements for applicant ID 1: 0/8 required items completed, status set to Not Started', '2026-03-19 09:34:04'),
(300, 'hr', 'Update requirements', 'Updated requirements for applicant ID 1: 8/8 required items completed, status set to Done', '2026-03-19 09:37:14'),
(301, 'hr', 'Update requirements', 'Updated requirements for applicant ID 1: 0/8 required items completed, status set to Not Started', '2026-03-19 09:37:48'),
(302, 'hr', 'Update requirements', 'Updated requirements for applicant ID 1: 8/8 required items completed, status set to Done', '2026-03-19 09:38:03'),
(303, 'hr', 'Update requirements', 'Updated requirements for applicant ID 1: 0/8 required items completed, status set to Not Started', '2026-03-19 09:38:49'),
(304, 'hr', 'Update requirements', 'Updated requirements for applicant ID 1: 8/8 required items completed, status set to Done', '2026-03-19 09:39:31'),
(305, 'hr', 'Update requirements', 'Updated requirements for applicant ID 1: 7/8 required items completed, status set to In Progress', '2026-03-19 09:46:55'),
(306, 'hr', 'Update requirements', 'Updated requirements for applicant ID 1: 6/8 required items completed, status set to In Progress', '2026-03-19 09:47:00'),
(307, 'hr', 'Update requirements', 'Updated requirements for applicant ID 1: 8/8 required items completed, status set to Done', '2026-03-19 09:47:06'),
(308, 'hr', 'Update requirements', 'Updated requirements for applicant ID 1: 8/8 required items completed, status set to Done', '2026-03-19 09:47:08'),
(309, 'hr', 'Update orientation', 'Updated orientation for applicant ID 1: test - Good Manufacturing Practices', '2026-03-19 09:52:30'),
(310, 'hr', 'Update orientation', 'Updated orientation for applicant ID 1: test - Company Policy Orientation', '2026-03-19 09:52:33'),
(311, 'hr', 'Update requirements', 'Updated requirements for applicant ID 1: 8/8 required items completed, status set to Done', '2026-03-19 09:58:24'),
(312, 'hr', 'Update requirements', 'Updated requirements for applicant ID 1: 8/8 required items completed, status set to Done', '2026-03-19 09:58:45'),
(313, 'hr', 'Update orientation', 'Updated orientation for applicant ID 1: test - None', '2026-03-19 09:58:54'),
(314, 'hr', 'Update orientation', 'Updated orientation for applicant ID 1: test - Process Orientation', '2026-03-19 09:58:57'),
(315, 'hr', 'Update orientation', 'Updated orientation for applicant ID 1: test - Bypro/Stellar Orientation', '2026-03-19 09:59:00'),
(316, 'hr', 'Update requirements', 'Updated requirements for applicant ID 1: 8/8 required items completed, status set to Done', '2026-03-19 09:59:52'),
(317, 'hr', 'Update requirements', 'Updated requirements for applicant ID 1: 0/8 required items completed, status set to Not Started', '2026-03-19 10:00:31'),
(318, 'hr', 'Update requirements', 'Updated requirements for applicant ID 1: 0/8 required items completed, status set to Not Started', '2026-03-19 10:00:44'),
(319, 'hr', 'Update requirements', 'Updated requirements for applicant ID 1: 8/8 required items completed, status set to Done', '2026-03-19 10:00:46'),
(320, 'hr', 'Update orientation', 'Updated orientation for applicant ID 1: test - Bypro/Stellar Orientation, Company Policy Orientation', '2026-03-19 10:19:20'),
(321, 'hr', 'Update orientation', 'Updated orientation for applicant ID 1: test - Bypro/Stellar Orientation, Company Policy Orientation, Good Manufacturing Practices, LMR Orientation, Quality Checkpoints, Process Orientation', '2026-03-19 10:19:26'),
(322, 'hr', 'Update orientation', 'Updated orientation for applicant ID 1: test - Process Orientation', '2026-03-19 10:19:33'),
(323, 'hr', 'Update orientation', 'Updated orientation for applicant ID 1: test - Bypro/Stellar Orientation, Company Policy Orientation, Good Manufacturing Practices, LMR Orientation, Quality Checkpoints, Process Orientation', '2026-03-19 10:19:35'),
(324, 'hr', 'Update orientation', 'Updated orientation for applicant ID 1: test - Bypro/Stellar Orientation, Company Policy Orientation, Good Manufacturing Practices, LMR Orientation, Quality Checkpoints, Process Orientation', '2026-03-19 10:50:46'),
(325, 'hr', 'Update orientation', 'Updated orientation for applicant ID 1: test - Bypro/Stellar Orientation, Company Policy Orientation, Good Manufacturing Practices, LMR Orientation, Quality Checkpoints, Process Orientation', '2026-03-19 10:51:14'),
(326, 'hr', 'Update orientation', 'Updated orientation for applicant ID 1: test - Bypro/Stellar Orientation, Company Policy Orientation, Good Manufacturing Practices, LMR Orientation, Quality Checkpoints, Process Orientation', '2026-03-19 10:53:23'),
(327, 'hr', 'Update orientation', 'Updated orientation for applicant ID 1: test - Bypro/Stellar Orientation, Company Policy Orientation, Good Manufacturing Practices, LMR Orientation, Quality Checkpoints, Process Orientation', '2026-03-19 11:16:44'),
(328, 'hr', 'Update orientation', 'Updated orientation for applicant ID 1: test - None', '2026-03-19 11:18:02'),
(329, 'hr', 'Update requirements', 'Updated requirements for applicant ID 1: 0/8 required items completed, status set to Not Started', '2026-03-19 11:18:05'),
(330, 'hr', 'Update status', 'Updated initial to Failed for applicant ID 1: test', '2026-03-19 11:18:08'),
(331, 'hr', 'Update status', 'Updated initial to Failed for applicant ID 1: test', '2026-03-19 11:18:15'),
(332, 'hr', 'Update status', 'Updated screening to Failed for applicant ID 1: test', '2026-03-19 11:18:26'),
(333, 'testadmin', 'logged in', 'IP: ::1', '2026-03-19 14:10:48'),
(334, 'testadmin', 'Update employee', 'Updated employee ID 16', '2026-03-19 14:16:10'),
(335, 'testadmin', 'Update attendance', 'Updated attendance for employee ID 16 on 2026-03-01', '2026-03-19 15:42:02'),
(336, 'testadmin', 'Update attendance', 'Updated attendance for employee ID 16 on 2026-03-01', '2026-03-19 15:42:06'),
(337, 'testadmin', 'Update attendance', 'Updated attendance for employee ID 16 on 2026-03-02', '2026-03-19 15:42:13'),
(338, 'testadmin', 'Update attendance', 'Updated attendance for employee ID 16 on 2026-03-01', '2026-03-19 15:45:24'),
(339, 'testadmin', 'Update attendance', 'Updated attendance for employee ID 16 on 2026-03-02', '2026-03-19 15:45:41'),
(340, 'testadmin', 'logged in', 'IP: ::1', '2026-03-23 07:45:15'),
(341, 'hr', 'logged in', 'IP: ::1', '2026-03-24 13:17:55'),
(342, 'hr', 'Restore applicant', 'Restored applicant ID 3: Appliying job please', '2026-03-24 13:20:45'),
(343, 'hr', 'Update status', 'Updated screening to In Progress for applicant ID 3: Appliying job please', '2026-03-24 13:20:51'),
(344, 'hr', 'Update status', 'Updated screening to Done for applicant ID 3: Appliying job please', '2026-03-24 13:21:00'),
(345, 'hr', 'Update status', 'Updated initial to Done for applicant ID 3: Appliying job please', '2026-03-24 13:21:08'),
(346, 'hr', 'Update status', 'Updated screening to Failed for applicant ID 3: Appliying job please', '2026-03-24 13:21:10'),
(347, 'hr', 'Restore applicant', 'Restored applicant ID 3: Appliying job please', '2026-03-24 13:25:42'),
(348, 'hr', 'Update status', 'Updated screening to In Progress for applicant ID 3: Appliying job please', '2026-03-24 13:25:46'),
(349, 'hr', 'Update requirements', 'Updated requirements for applicant 3: 8/8 required items completed, status set to Done', '2026-03-24 13:30:13'),
(350, 'hr', 'Toggle deploy', 'Applicant ID 1 deployed status changed to Deployed', '2026-03-24 13:40:56'),
(351, 'hr', 'Toggle deploy', 'Applicant ID 1 deployed status changed to Not Deployed', '2026-03-24 13:40:57'),
(352, 'hr', 'Update employee_id', 'Applicant ID 1 employee_id set to \'565\'', '2026-03-24 15:02:12'),
(353, 'hr', 'Update biometric_id', 'Applicant ID 1 biometric_id set to \'85\'', '2026-03-24 15:02:17'),
(354, 'hr', 'Toggle deploy', 'Applicant ID 1 deployed status changed to deployed', '2026-03-24 15:02:19'),
(355, 'hr', 'Toggle deploy', 'Applicant ID 1 deployed status changed to undeployed', '2026-03-24 15:02:22'),
(356, 'hr', 'Update employee_id', 'Applicant ID 1 employee_id set to \'5653\'', '2026-03-24 15:09:10'),
(357, 'hr', 'Toggle deploy', 'Applicant ID 1 deployed status changed to deployed', '2026-03-24 15:20:56'),
(358, 'hr', 'Toggle deploy', 'Applicant ID 1 deployed status changed to undeployed', '2026-03-24 15:20:59'),
(359, 'hr', 'Update requirements', 'Updated requirements for applicant 3: 0/8 required items completed, status set to Not Started', '2026-03-24 15:22:02'),
(360, 'hr', 'Update requirements', 'Updated requirements for applicant 3: 8/8 required items completed, status set to Done', '2026-03-24 15:33:36'),
(361, 'hr', 'Update screening', 'Applicant \"Appliying job please\" (ID 3) screening status set to Proceed', '2026-03-24 15:40:54'),
(362, 'hr', 'Update screening', 'Applicant \"Appliying job please\" (ID 3) screening status set to Proceed', '2026-03-24 15:40:54'),
(363, 'hr', 'Update initial', 'Applicant \"Appliying job please\" (ID 3) initial status set to Proceed', '2026-03-24 15:40:59'),
(364, 'hr', 'Update final', 'Applicant \"Appliying job please\" (ID 3) final status set to Proceed', '2026-03-24 15:41:01'),
(365, 'hr', 'Update final', 'Applicant \"Appliying job please\" (ID 3) final status set to Reject with reason: Attitude during interview', '2026-03-24 15:41:14'),
(366, 'hr', 'Update requirements', 'Updated requirements for applicant 3: 0/8 required items completed, status set to Not Started', '2026-03-24 15:41:14'),
(367, 'hr', 'Update orientation', 'Applicant \"Appliying job please\" (ID 3) orientation set to None', '2026-03-24 15:41:14'),
(368, 'hr', 'Update screening', 'Applicant \"kenaz\" (ID 2) screening status set to Reject', '2026-03-24 15:43:54'),
(369, 'hr', 'Update initial', 'Applicant \"kenaz\" (ID 2) initial status set to Not Started', '2026-03-24 15:43:54'),
(370, 'hr', 'Update requirements', 'Updated requirements for applicant 2: 0/8 required items completed, status set to Not Started', '2026-03-24 15:43:54'),
(371, 'hr', 'Update final', 'Applicant \"kenaz\" (ID 2) final status set to Not Started', '2026-03-24 15:43:54'),
(372, 'hr', 'Update orientation', 'Applicant \"kenaz\" (ID 2) orientation set to None', '2026-03-24 15:43:54'),
(373, 'hr', 'Update screening', 'Applicant \"test\" (ID 1) screening status set to Reject', '2026-03-24 15:43:56'),
(374, 'hr', 'Update initial', 'Applicant \"test\" (ID 1) initial status set to Not Started', '2026-03-24 15:43:56'),
(375, 'hr', 'Update final', 'Applicant \"test\" (ID 1) final status set to Not Started', '2026-03-24 15:43:56'),
(376, 'hr', 'Update requirements', 'Updated requirements for applicant 1: 0/8 required items completed, status set to Not Started', '2026-03-24 15:43:56'),
(377, 'hr', 'Update orientation', 'Applicant \"test\" (ID 1) orientation set to None', '2026-03-24 15:43:56'),
(378, 'hr', 'Update applicant', 'Updated applicant ID 3: Appliying job please -> Appliying job please, test -> test', '2026-03-24 16:40:58'),
(379, 'hr', 'Add applicant', 'Added applicant: Stock Items, position: test', '2026-03-24 16:41:15'),
(380, 'hr', 'Update screening', 'Applicant \"Stock Items\" (ID 4) screening status set to Proceed', '2026-03-24 16:41:23'),
(381, 'hr', 'Update initial', 'Applicant \"Stock Items\" (ID 4) initial status set to Reject with reason: Attitude during interview', '2026-03-24 16:41:27'),
(382, 'hr', 'Update final', 'Applicant \"Stock Items\" (ID 4) final status set to Not Started', '2026-03-24 16:41:27'),
(383, 'hr', 'Update requirements', 'Updated requirements for applicant 4: 0/8 required items completed, status set to Not Started', '2026-03-24 16:41:27'),
(384, 'hr', 'Update orientation', 'Applicant \"Stock Items\" (ID 4) orientation set to None (status: Not Started)', '2026-03-24 16:41:27'),
(385, 'hr', 'Restore applicant', 'Restored applicant ID 4: Stock Items', '2026-03-24 16:48:52'),
(386, 'hr', 'Delete applicant', 'Soft deleted applicant ID 3: Appliying job please', '2026-03-24 16:48:54'),
(387, 'hr', 'Lock applicant', 'Toggled lock for applicant ID 2: kenaz', '2026-03-24 16:56:18'),
(388, 'hr', 'Unlock applicant', 'Toggled lock for applicant ID 2: kenaz', '2026-03-24 16:56:20'),
(389, 'hr', 'Update screening', 'Applicant \"Stock Items\" (ID 4) screening status set to Reject with reason: test', '2026-03-24 16:56:46'),
(390, 'hr', 'Update initial', 'Applicant \"Stock Items\" (ID 4) initial status set to Not Started', '2026-03-24 16:56:46'),
(391, 'hr', 'Update final', 'Applicant \"Stock Items\" (ID 4) final status set to Not Started', '2026-03-24 16:56:46'),
(392, 'hr', 'Update requirements', 'Updated requirements for applicant 4: 0/8 required items completed, status set to Not Started', '2026-03-24 16:56:46'),
(393, 'hr', 'Update orientation', 'Applicant \"Stock Items\" (ID 4) orientation set to None (status: Not Started)', '2026-03-24 16:56:46'),
(394, 'hr', 'Restore applicant', 'Restored applicant ID 4: Stock Items', '2026-03-24 16:56:58'),
(395, 'hr', 'Restore applicant', 'Restored applicant ID 2: kenaz', '2026-03-24 16:57:00'),
(396, 'hr', 'Lock applicant', 'Toggled lock for applicant ID 1: test', '2026-03-24 16:57:00'),
(397, 'hr', 'Unlock applicant', 'Toggled lock for applicant ID 1: test', '2026-03-24 16:57:02'),
(398, 'hr', 'Update checklist', 'Updated checklist for applicant \"test\" (ID 1)', '2026-03-24 17:07:21'),
(399, 'hr', 'Update checklist', 'Updated checklist for applicant \"test\" (ID 1)', '2026-03-24 17:09:49'),
(400, 'hr', 'Update checklist', 'Updated checklist for applicant \"test\" (ID 1)', '2026-03-24 17:09:52'),
(401, 'testadmin', 'logged in', 'IP: ::1', '2026-03-24 17:14:45'),
(402, 'superadmin', 'logged in', 'IP: ::1', '2026-03-24 17:14:59'),
(403, 'hr', 'logged in', 'IP: ::1', '2026-03-24 17:18:09'),
(404, 'hr', 'Lock applicant', 'Toggled lock for applicant ID 1: test', '2026-03-24 17:49:07'),
(405, 'hr', 'Update screening', 'Applicant \"Stock Items\" (ID 4) screening status set to Reject with reason: idk', '2026-03-24 17:49:15'),
(406, 'hr', 'Update initial', 'Applicant \"Stock Items\" (ID 4) initial status set to Not Started', '2026-03-24 17:49:15'),
(407, 'hr', 'Update requirements', 'Updated requirements for applicant 4: 0/8 required items completed, status set to Not Started', '2026-03-24 17:49:15'),
(408, 'hr', 'Update final', 'Applicant \"Stock Items\" (ID 4) final status set to Not Started', '2026-03-24 17:49:15'),
(409, 'hr', 'Update orientation', 'Applicant \"Stock Items\" (ID 4) orientation set to None (status: Not Started)', '2026-03-24 17:49:15'),
(410, 'hr', 'Update screening', 'Applicant \"kenaz\" (ID 2) screening status set to Proceed', '2026-03-24 17:49:24'),
(411, 'hr', 'Update initial', 'Applicant \"kenaz\" (ID 2) initial status set to Proceed', '2026-03-24 17:49:28'),
(412, 'hr', 'logged in', 'IP: ::1', '2026-03-24 17:49:58'),
(413, 'hr', 'Update starting date', 'Applicant \"test\" (ID 1) starting date set to 2026-03-24', '2026-03-24 17:57:22'),
(414, 'hr', 'logged in', 'IP: ::1', '2026-03-25 08:04:07'),
(415, 'hr', 'Restore applicant', 'Restored applicant ID 4: Stock Items', '2026-03-25 08:54:49'),
(416, 'hr', 'Update screening', 'Applicant \"Stock Items\" (ID 4) screening status set to Reject with reason: sal', '2026-03-25 08:54:55'),
(417, 'hr', 'Update initial', 'Applicant \"Stock Items\" (ID 4) initial status set to Not Started', '2026-03-25 08:54:55'),
(418, 'hr', 'Update orientation', 'Applicant \"Stock Items\" (ID 4) orientation set to None (status: Not Started)', '2026-03-25 08:54:55'),
(419, 'hr', 'Update final', 'Applicant \"Stock Items\" (ID 4) final status set to Not Started', '2026-03-25 08:54:55'),
(420, 'hr', 'Update requirements', 'Updated requirements for applicant 4: 0/8 required items completed, status set to Not Started', '2026-03-25 08:54:55'),
(421, 'hr', 'Update final', 'Applicant \"kenaz\" (ID 2) final status set to Proceed', '2026-03-25 08:55:28'),
(422, 'hr', 'Update final', 'Applicant \"kenaz\" (ID 2) final status set to Reject with reason: Attitude during interview', '2026-03-25 08:55:31'),
(423, 'hr', 'Update requirements', 'Updated requirements for applicant 2: 0/8 required items completed, status set to Not Started', '2026-03-25 08:55:31'),
(424, 'hr', 'Update orientation', 'Applicant \"kenaz\" (ID 2) orientation set to None (status: Not Started)', '2026-03-25 08:55:31'),
(425, 'hr', 'Lock applicant', 'Toggled lock for applicant ID 4: Stock Items', '2026-03-25 09:30:27'),
(426, 'hr', 'Unlock applicant', 'Toggled lock for applicant ID 4: Stock Items', '2026-03-25 09:30:28'),
(427, 'hr', 'Restore applicant', 'Restored applicant ID 4: Stock Items', '2026-03-25 09:30:29'),
(428, 'hr', 'Update screening', 'Applicant \"Stock Items\" (ID 4) screening status set to Proceed', '2026-03-25 09:30:33'),
(429, 'hr', 'Update initial', 'Applicant \"Stock Items\" (ID 4) initial status set to Reject with reason: Lack of related experience', '2026-03-25 09:30:36'),
(430, 'hr', 'Update final', 'Applicant \"Stock Items\" (ID 4) final status set to Not Started', '2026-03-25 09:30:36'),
(431, 'hr', 'Update requirements', 'Updated requirements for applicant 4: 0/8 required items completed, status set to Not Started', '2026-03-25 09:30:36'),
(432, 'hr', 'Update orientation', 'Applicant \"Stock Items\" (ID 4) orientation set to None (status: Not Started)', '2026-03-25 09:30:36'),
(433, 'hr', 'Restore applicant', 'Restored applicant ID 4: Stock Items', '2026-03-25 09:50:12'),
(434, 'hr', 'Update screening', 'Applicant \"Stock Items\" (ID 4) screening status set to Proceed', '2026-03-25 09:50:18'),
(435, 'hr', 'Update initial', 'Applicant \"Stock Items\" (ID 4) initial status set to Proceed', '2026-03-25 09:50:21');
INSERT INTO `activity_log` (`id`, `user`, `action`, `details`, `created_at`) VALUES
(436, 'hr', 'Update final', 'Applicant \"Stock Items\" (ID 4) final status set to Proceed', '2026-03-25 09:50:22'),
(437, 'hr', 'Update requirements', 'Updated requirements for applicant 4: 8/8 required items completed, status set to Done', '2026-03-25 09:50:26'),
(438, 'hr', 'Update orientation', 'Applicant \"Stock Items\" (ID 4) orientation set to Process Orientation (status: Done)', '2026-03-25 09:50:29'),
(439, 'hr', 'Update Employee ID', 'Applicant \"Stock Items\" (ID 4) Employee ID set to \'69\'', '2026-03-25 09:50:49'),
(440, 'hr', 'Update Biometric ID', 'Applicant \"Stock Items\" (ID 4) Biometric ID set to \'69\'', '2026-03-25 09:50:58'),
(441, 'hr', 'Update starting date', 'Applicant \"Stock Items\" (ID 4) starting date set to 2026-03-26', '2026-03-25 09:51:03'),
(442, 'hr', 'Update checklist', 'Updated checklist for applicant \"Stock Items\" (ID 4)', '2026-03-25 09:51:06'),
(443, 'hr', 'Toggle deploy', 'Applicant \"Stock Items\" (ID 4) marked as deployed', '2026-03-25 09:51:07'),
(444, 'hr', 'Toggle deploy', 'Applicant \"Stock Items\" (ID 4) marked as undeployed', '2026-03-25 09:58:30'),
(445, 'hr', 'logged in', 'IP: ::1', '2026-03-25 13:32:01'),
(446, 'superadmin', 'logged in', 'IP: ::1', '2026-03-25 14:18:15'),
(447, 'hr', 'logged in', 'IP: ::1', '2026-03-25 14:19:13'),
(448, 'hr', 'logged in', 'IP: ::1', '2026-03-25 15:27:09'),
(449, 'testadmin', 'logged in', 'IP: ::1', '2026-03-25 16:05:31'),
(450, 'testadmin', 'logged in', 'IP: ::1', '2026-03-26 07:54:02'),
(451, 'testadmin', 'Update employee', 'Updated employee ID 16', '2026-03-26 09:17:52'),
(452, 'testadmin', 'Update employee', 'Updated employee ID 16', '2026-03-26 09:18:24'),
(453, 'testadmin', 'Update employee', 'Updated employee ID 16', '2026-03-26 09:51:50'),
(454, 'testadmin', 'Update employee', 'Updated employee ID 16', '2026-03-26 09:52:12'),
(455, 'testadmin', 'Update employee', 'Updated employee ID 16', '2026-03-26 10:01:54'),
(456, 'testadmin', 'Update employee', 'Updated employee ID 16', '2026-03-26 10:02:05'),
(457, 'testadmin', 'Update employee', 'Updated employee ID 16', '2026-03-26 10:02:10'),
(458, 'testadmin', 'Update employee', 'Updated employee ID 16', '2026-03-26 10:08:44'),
(459, 'testadmin', 'Update employee', 'Updated employee ID 16', '2026-03-26 10:10:11'),
(460, 'testadmin', 'Update employee', 'Updated employee ID 16', '2026-03-26 10:11:38'),
(461, 'testadmin', 'Add employee', 'Added employee: 7520671 - Ramoso, Jannie Ina Hedda Raza', '2026-03-26 12:01:21'),
(462, 'testadmin', 'Add employee', 'Added employee: 7520451 - De Jesus, Ma. Alma Guinto', '2026-03-26 12:02:02'),
(463, 'testadmin', 'Add employee', 'Added employee: 7520419 - Divinagracia, Timothy Ginete', '2026-03-26 12:02:29'),
(464, 'testadmin', 'Add employee', 'Added employee: 7520098 - Escultura, Shyrene Galit', '2026-03-26 12:02:59'),
(465, 'testadmin', 'Add employee', 'Added employee: 7520470 - Rubio, Maria Francia Albano', '2026-03-26 12:03:22'),
(466, 'testadmin', 'Add employee', 'Added employee: 7520637 - Años, Roxan Sagmon', '2026-03-26 12:03:49'),
(467, 'testadmin', 'Add employee', 'Added employee: 7520523 - Años, Sanrose Sagmon', '2026-03-26 12:04:14'),
(468, 'testadmin', 'Add employee', 'Added employee: 7520243 - Arsaga, Daniel Ignacio', '2026-03-26 12:04:31'),
(469, 'testadmin', 'Add employee', 'Added employee: 7520398 - Dinero, Anabelle Corbe', '2026-03-26 12:04:59'),
(470, 'testadmin', 'Add employee', 'Added employee: 7520532 - Gan, Jay Lord Miguel', '2026-03-26 12:05:17'),
(471, 'testadmin', 'Add employee', 'Added employee: 7520485 - Mantilla, Jenny Bael', '2026-03-26 12:05:34'),
(472, 'testadmin', 'Add employee', 'Added employee: 7520400 - Mission, Ben Diaz', '2026-03-26 12:05:59'),
(473, 'testadmin', 'Add employee', 'Added employee: 7520401 - Mondia, Richie Balista', '2026-03-26 12:06:15'),
(474, 'testadmin', 'Add employee', 'Added employee: 7520399 - Navarte, Ma. Gissele Ventura', '2026-03-26 12:06:49'),
(475, 'testadmin', 'Add employee', 'Added employee: 752016 - Sarcino, Jennifer Supida', '2026-03-26 12:07:07'),
(476, 'testadmin', 'Add employee', 'Added employee: 7520524 - Segovia, Francisca Aguirre', '2026-03-26 12:07:20'),
(477, 'testadmin', 'Add employee', 'Added employee: 7520139 - Bautista, Jenus Rae Laus', '2026-03-26 12:07:45'),
(478, 'testadmin', 'Add employee', 'Added employee: 7520539 - Baybay, Joanne Karen Ilagan', '2026-03-26 12:08:06'),
(479, 'testadmin', 'Add employee', 'Added employee: 7520182 - Divino, Ricardo Pajo', '2026-03-26 12:08:22'),
(480, 'testadmin', 'Add employee', 'Added employee: 7520439 - Lee, John Rafael Castro', '2026-03-26 12:08:40'),
(481, 'testadmin', 'Add employee', 'Added employee: 7520342 - Sidiangco, Arnold Aquino', '2026-03-26 12:08:55'),
(482, 'testadmin', 'Add employee', 'Added employee: 7520394 - Abad, Jesus Austine Sumaya', '2026-03-26 12:09:18'),
(483, 'testadmin', 'Add employee', 'Added employee: 7520571 - Binalla, Ronel Hamor', '2026-03-26 12:09:36'),
(484, 'testadmin', 'Add employee', 'Added employee: 7520495 - Cerezo, Wendel Jan Evangelista', '2026-03-26 13:11:56'),
(485, 'testadmin', 'Add employee', 'Added employee: 7520324 - Garol, Joeben Ladia', '2026-03-26 13:12:10'),
(486, 'testadmin', 'Add employee', 'Added employee: 7520657 - Lagera, Roderick Catbagan', '2026-03-26 13:12:27'),
(487, 'testadmin', 'Add employee', 'Added employee: 7520518 - Lazaro, Jhon Rhazzel Dela Cruz', '2026-03-26 13:13:49'),
(488, 'testadmin', 'Add employee', 'Added employee: 7520527 - Legaspi, Melito Ermita', '2026-03-26 13:14:03'),
(489, 'testadmin', 'Add employee', 'Added employee: 7520403 - Nepomucino Jr., Elesio Anjao', '2026-03-26 13:14:18'),
(490, 'testadmin', 'Add employee', 'Added employee: 7520572 - Quilantang, Alvin Bercero', '2026-03-26 13:14:31'),
(491, 'testadmin', 'Add employee', 'Added employee: 7520404 - Villaluz, Rey Jhon Anjao', '2026-03-26 13:14:42'),
(492, 'testadmin', 'Add employee', 'Added employee: Marketing & Sales - De Leon, Jan Rhey Mission', '2026-03-26 13:15:06'),
(493, 'testadmin', 'Add employee', 'Added employee: 7520627 - De Leon, Jason Mission', '2026-03-26 13:15:28'),
(494, 'testadmin', 'Add employee', 'Added employee: 7520661 - Don, Leanne Airish Torre', '2026-03-26 13:17:14'),
(495, 'testadmin', 'Add employee', 'Added employee: 7520551 - Gigantana, Jonilyn Francisco', '2026-03-26 13:18:44'),
(496, 'testadmin', 'Add employee', 'Added employee: 7520346 - Saladino, Ma Angela Talento', '2026-03-26 13:18:58'),
(497, 'testadmin', 'Add employee', 'Added employee: 7520525 - Tubianosa, Jason Ollero', '2026-03-26 13:19:12'),
(498, 'testadmin', 'Add employee', 'Added employee: 7520479 - Valiente, Joshua Obamos', '2026-03-26 13:19:28'),
(499, 'testadmin', 'Add employee', 'Added employee: 7520647 - Bathan, Jian Hanniel Eusebio', '2026-03-26 13:21:03'),
(500, 'testadmin', 'Add employee', 'Added employee: 7520463 - De Venecia, Mikka Bianca Abata', '2026-03-26 13:21:23'),
(501, 'testadmin', 'Add employee', 'Added employee: 7520427 - Hagos, Elmei Joy Dino', '2026-03-26 13:21:37'),
(502, 'testadmin', 'Add employee', 'Added employee: 7520313 - Onella, Kenneth Ryan Camania', '2026-03-26 13:21:52'),
(503, 'testadmin', 'Add employee', 'Added employee: 7520151 - Prieto, Reymar Retardo', '2026-03-26 13:22:09'),
(504, 'testadmin', 'Add employee', 'Added employee: 7520138 - Agreda, Christian Jade Esmani', '2026-03-26 13:22:36'),
(505, 'testadmin', 'Add employee', 'Added employee: 7520335 - Anos, Andy Endunela', '2026-03-26 13:23:39'),
(506, 'testadmin', 'Add employee', 'Added employee: 7520023 - Arcenal, Rommel Javier', '2026-03-26 13:23:54'),
(507, 'testadmin', 'Add employee', 'Added employee: 7520484 - Layba, Terence Lorico', '2026-03-26 13:24:13'),
(508, 'testadmin', 'Add employee', 'Added employee: 7502213 - Sico, Gian Carl Mendoza', '2026-03-26 13:25:21'),
(509, 'testadmin', 'Add employee', 'Added employee: 7520072 - Yabut, Joel Perez', '2026-03-26 13:25:42'),
(510, 'testadmin', 'Add employee', 'Added employee: 7520025 - Yuen, Johnny Añora', '2026-03-26 13:26:04'),
(511, 'testadmin', 'Add employee', 'Added employee: 7520211 - Castillo, Joel Ray Gonzales', '2026-03-26 13:26:29'),
(512, 'testadmin', 'Add employee', 'Added employee: 7520136 - Adan, Clio Manuel Salvador', '2026-03-26 13:40:20'),
(513, 'testadmin', 'Add employee', 'Added employee: 7520639 - Babac, Janefren Estiamba', '2026-03-26 13:40:38'),
(514, 'testadmin', 'Add employee', 'Added employee: 7520696 - Boton, Maricris Perez', '2026-03-26 13:40:54'),
(515, 'testadmin', 'Add employee', 'Added employee: 7520157 - Dizon, Zara Jane Nablo', '2026-03-26 13:41:29'),
(516, 'testadmin', 'Add employee', 'Added employee: 7520347 - Flora, Leonardo Gamueda', '2026-03-26 13:42:24'),
(517, 'testadmin', 'Add employee', 'Added employee: 7520581 - Maglente, Kervin Altarejos', '2026-03-26 13:42:38'),
(518, 'testadmin', 'Add employee', 'Added employee: 7520349 - Manaig, Jennifer Rosales', '2026-03-26 13:42:57'),
(519, 'testadmin', 'Add employee', 'Added employee: 7520442 - Marata, Charlotte Kate Nazol', '2026-03-26 13:43:09'),
(520, 'testadmin', 'Add employee', 'Added employee: 7520255 - Martinez, Maribeth Honor', '2026-03-26 13:43:23'),
(521, 'testadmin', 'Add employee', 'Added employee: 7520658 - Nacua, Jamyle Dominisac', '2026-03-26 13:43:37'),
(522, 'testadmin', 'Add employee', 'Added employee: 7520385 - Rosales, Ginalyn Laurenciano', '2026-03-26 13:43:50'),
(523, 'testadmin', 'Add employee', 'Added employee: 7520092 - Vargas, Jade Adan', '2026-03-26 13:44:09'),
(524, 'testadmin', 'Add employee', 'Added employee: 7520016 - Arcenal, Charish Melgar', '2026-03-26 13:44:45'),
(525, 'testadmin', 'Add employee', 'Added employee: 7520154 - Melgar, Cheenee Rocero', '2026-03-26 13:45:00'),
(526, 'testadmin', 'Add employee', 'Added employee: 7520197 - Abuganda, Jose Maria Diaz', '2026-03-26 13:45:29'),
(527, 'testadmin', 'Add employee', 'Added employee: 7520652 - Baldelovar, Jastine Tesorero', '2026-03-26 13:45:45'),
(528, 'testadmin', 'Add employee', 'Added employee: 7520528 - Camania, John Wendell Saylon', '2026-03-26 13:46:04'),
(529, 'testadmin', 'Add employee', 'Added employee: 7520585 - Dagatan, Daryll Macabenta', '2026-03-26 13:46:18'),
(530, 'testadmin', 'Add employee', 'Added employee: 7520281 - Dela Cruz, John Arnold Erasga', '2026-03-26 13:46:36'),
(531, 'testadmin', 'Add employee', 'Added employee: 7502215 - Gamboa, Roger Bayos', '2026-03-26 13:46:50'),
(532, 'testadmin', 'Add employee', 'Added employee: 7520268 - Navarez, Queensee Ting', '2026-03-26 13:47:04'),
(533, 'testadmin', 'Add employee', 'Added employee: 7520302 - Recodig, Gemelyn Reamucio', '2026-03-26 13:47:19'),
(534, 'testadmin', 'Add employee', 'Added employee: 7520161 - Sebastian, Jeman Napigkit', '2026-03-26 13:47:34'),
(535, 'testadmin', 'logged in', 'IP: ::1', '2026-03-26 13:50:33'),
(536, 'testadmin', 'Update employee', 'Updated employee ID 84', '2026-03-26 13:54:38'),
(537, 'testadmin', 'Update employee', 'Updated employee ID 84', '2026-03-26 13:54:44'),
(538, 'hr', 'logged in', 'IP: ::1', '2026-03-26 13:57:57'),
(539, 'hr', 'Lock applicant', 'Toggled lock for applicant ID 2: kenaz', '2026-03-26 13:58:14'),
(540, 'hr', 'Unlock applicant', 'Toggled lock for applicant ID 2: kenaz', '2026-03-26 13:58:14'),
(541, 'hr', 'Lock applicant', 'Toggled lock for applicant ID 2: kenaz', '2026-03-26 13:58:14'),
(542, 'hr', 'Unlock applicant', 'Toggled lock for applicant ID 2: kenaz', '2026-03-26 13:58:15'),
(543, 'superadmin', 'logged in', 'IP: ::1', '2026-03-26 13:59:35'),
(544, 'testadmin', 'logged in', 'IP: ::1', '2026-03-26 14:09:23'),
(545, 'testadmin', 'logged in', 'IP: ::1', '2026-03-26 17:36:50'),
(546, 'hr', 'logged in', 'IP: ::1', '2026-03-27 08:12:07'),
(547, 'testadmin', 'logged in', 'IP: ::1', '2026-03-27 08:20:11'),
(548, 'testadmin', 'logged in', 'IP: ::1', '2026-03-27 08:58:25'),
(549, 'hr', 'logged in', 'IP: ::1', '2026-03-27 09:38:57'),
(550, 'superadmin', 'logged in', 'IP: ::1', '2026-03-27 09:49:18'),
(551, 'testadmin', 'logged in', 'IP: ::1', '2026-03-27 10:01:35'),
(552, 'superadmin', 'logged in', 'IP: ::1', '2026-03-27 10:09:18'),
(553, 'superadmin', 'logged in', 'IP: ::1', '2026-03-27 10:40:14'),
(554, 'superadmin', 'logged in', 'IP: ::1', '2026-03-27 10:48:33'),
(555, 'superadmin', 'Stock OUT', 'Item: SUP-025 - laminating sheets, Qty: 545, Price: 5.00, Previous: 5101, Actual: 4556, Ref: OUT-SUPPLY-2026-0016, Handled by: superadmin', '2026-03-27 10:54:24'),
(556, 'testadmin', 'logged in', 'IP: ::1', '2026-03-27 11:06:52'),
(557, 'hr', 'logged in', 'IP: ::1', '2026-03-27 11:07:27'),
(558, 'hr', 'logged in', 'IP: ::1', '2026-03-27 11:08:08'),
(559, 'hr', 'logged in', 'IP: ::1', '2026-03-27 11:08:19'),
(560, 'hr', 'logged in', 'IP: ::1', '2026-03-27 11:19:30'),
(561, 'testadmin', 'logged in', 'IP: ::1', '2026-03-27 11:20:10'),
(562, 'superadmin', 'logged in', 'IP: ::1', '2026-03-27 11:21:56'),
(563, 'hr', 'logged in', 'IP: ::1', '2026-03-27 11:22:25'),
(564, 'hr', 'Add applicant', 'Added applicant: Stock Items, position: test', '2026-03-27 12:07:20'),
(565, 'hr', 'Update screening', 'Applicant \"Stock Items\" (ID 5) screening status set to Proceed', '2026-03-27 12:07:28'),
(566, 'hr', 'Update initial', 'Applicant \"Stock Items\" (ID 5) initial status set to Proceed', '2026-03-27 12:07:30'),
(567, 'hr', 'Update final', 'Applicant \"Stock Items\" (ID 5) final status set to Proceed', '2026-03-27 12:07:36'),
(568, 'hr', 'Update requirements', 'Updated requirements for applicant 5: 0/8 required items completed, status set to Not Started', '2026-03-27 12:07:39'),
(569, 'hr', 'Update requirements', 'Updated requirements for applicant 5: 1/8 required items completed, status set to In Progress', '2026-03-27 12:07:45'),
(570, 'hr', 'Update requirements', 'Updated requirements for applicant 5: 1/8 required items completed, status set to In Progress', '2026-03-27 13:19:39'),
(571, 'hr', 'Update requirements', 'Updated requirements for applicant 5: 8/8 required items completed, status set to Done', '2026-03-27 13:19:42'),
(572, 'hr', 'Update orientation', 'Applicant \"Stock Items\" (ID 5) orientation set to Bypro/Stellar Orientation, Company Policy Orientation, Good Manufacturing Practices, LMR Orientation, Quality Checkpoints, Process Orientation (status: Done)', '2026-03-27 13:19:45'),
(573, 'hr', 'Update requirements', 'Updated requirements for applicant 5: 8/8 required items completed, status set to Done', '2026-03-27 13:20:47'),
(574, 'hr', 'Update requirements', 'Updated requirements for applicant 5: 8/8 required items completed, status set to Done', '2026-03-27 13:21:01'),
(575, 'hr', 'Update requirements', 'Updated requirements for applicant 5: 8/8 required items completed, status set to Done', '2026-03-27 13:21:37'),
(576, 'hr', 'Update requirements', 'Updated requirements for applicant 5: 8/8 required items completed, status set to Done', '2026-03-27 13:24:54'),
(577, 'hr', 'Update requirements', 'Updated requirements for applicant 5: 0/8 required items completed, status set to Not Started', '2026-03-27 13:25:40'),
(578, 'hr', 'Update requirements', 'Updated requirements for applicant 5: 0/8 required items completed, status set to Not Started', '2026-03-27 13:25:44'),
(579, 'hr', 'Update requirements', 'Updated requirements for applicant 5: 0/8 required items completed, status set to Not Started', '2026-03-27 13:25:44'),
(580, 'hr', 'Update requirements', 'Updated requirements for applicant 5: 8/8 required items completed, status set to Done', '2026-03-27 13:30:03'),
(581, 'hr', 'Reject requirement', 'Applicant \"Stock Items\" (ID 5) rejected at requirement stage. Reason: test', '2026-03-27 13:34:20'),
(582, 'testadmin', 'logged in', 'IP: ::1', '2026-03-27 13:59:53'),
(583, 'testadmin', 'Record Offense', 'Recorded level1 offense \'Unauthorized use of company property or equipment\' for employee: Abad, Jesus Austine Sumaya', '2026-03-27 14:13:55'),
(584, 'superadmin', 'logged in', 'IP: ::1', '2026-03-27 14:17:33'),
(585, 'superadmin', 'Delete Offense', 'Deleted offense record ID 1', '2026-03-27 14:17:54'),
(586, 'superadmin', 'Record Offense', 'Recorded level1 offense \'Unauthorized use of company property or equipment\' for employee: Abad, Jesus Austine Sumaya', '2026-03-27 14:18:19'),
(587, 'superadmin', 'Delete Offense', 'Deleted offense record ID 2', '2026-03-27 14:18:33'),
(588, 'testadmin', 'logged in', 'IP: ::1', '2026-03-27 14:18:40'),
(589, 'testadmin', 'Add item', 'Added item: SUP-026 - bond paper a4 (Beginning Balance: 1)', '2026-03-27 14:35:18'),
(590, 'testadmin', 'Record Offense', 'Recorded nct offense \'Unauthorized absence — 5 or more consecutive days (AWOL)\' for employee: Abad, Jesus Austine Sumaya', '2026-03-27 14:36:20'),
(591, 'testadmin', 'Record Offense', 'Recorded level2 offense \'Dishonesty, fraud, or misrepresentation in any company transaction\' for employee: Abad, Jesus Austine Sumaya', '2026-03-27 14:36:33'),
(592, 'testadmin', 'Add item', 'Added item: SUP-027 - ballpen (Beginning Balance: 2)', '2026-03-27 15:06:45'),
(593, 'testadmin', 'Stock OUT', 'Item: SUP-027 - ballpen, Qty: 1, Price: 9.00, Previous: 2, Actual: 1, Ref: OUT-SUPPLY-2026-0018, Handled by: testadmin', '2026-03-27 15:06:59'),
(594, 'testadmin', 'Stock IN', 'Item: SUP-027 - ballpen, Qty: 7, Price: 9.00, Previous: 1, Actual: 8, Ref: IN-SUPPLY-2026-0037, Handled by: testadmin', '2026-03-27 15:07:22'),
(595, 'hr', 'logged in', 'IP: ::1', '2026-03-27 15:07:52'),
(596, 'testadmin', 'logged in', 'IP: ::1', '2026-03-27 15:14:46'),
(597, 'testadmin', 'Delete Offense', 'Deleted offense record ID 4', '2026-03-27 16:06:43'),
(598, 'testadmin', 'Delete Offense', 'Deleted offense record ID 3', '2026-03-27 16:06:45'),
(599, 'hr', 'logged in', 'IP: ::1', '2026-03-27 16:18:12'),
(600, 'superadmin', 'logged in', 'IP: ::1', '2026-03-27 16:20:22'),
(601, 'testadmin', 'logged in', 'IP: ::1', '2026-03-27 16:43:20'),
(602, 'testadmin', 'Record Offense', 'Recorded level1 offense \'Unauthorized use of company property or equipment\' for employee: Abad, Jesus Austine Sumaya', '2026-03-27 17:06:47'),
(603, 'testadmin', 'Record Offense', 'Recorded level2 offense \'Threatening, intimidating, or coercing a fellow employee or supervisor\' for employee: Gan, Jay Lord Miguel', '2026-03-27 17:30:19'),
(604, 'hr', 'logged in', 'IP: ::1', '2026-04-06 08:04:31'),
(605, 'testadmin', 'logged in', 'IP: ::1', '2026-04-06 08:39:06'),
(606, 'testadmin', 'logged in', 'IP: ::1', '2026-04-06 08:39:50'),
(607, 'testadmin', 'Add item', 'Added item: SUP-028 - ballpen (Beginning Balance: 5)', '2026-04-06 09:02:25'),
(608, 'superadmin', 'logged in', 'IP: ::1', '2026-04-06 11:07:08'),
(609, 'testadmin', 'logged in', 'IP: ::1', '2026-04-06 11:24:23'),
(610, 'testadmin', 'logged in', 'IP: ::1', '2026-04-06 17:26:20'),
(611, 'hr', 'logged in', 'IP: ::1', '2026-04-06 17:26:32'),
(612, 'superadmin', 'logged in', 'IP: ::1', '2026-04-06 17:26:57'),
(613, 'superadmin', 'logged in', 'IP: ::1', '2026-04-06 17:38:52'),
(614, 'superadmin', 'Stock OUT', 'Item: SUP-028 - ballpen, Qty: 1, Price: 9.00, Previous: 5, Actual: 4, Ref: OUT-SUPPLY-2026-0019, Handled by: superadmin', '2026-04-06 17:47:05'),
(615, 'hr', 'logged in', 'IP: ::1', '2026-04-06 17:56:08'),
(616, 'testadmin', 'logged in', 'IP: ::1', '2026-04-06 17:56:36'),
(617, 'testadmin', 'logged in', 'IP: ::1', '2026-04-06 17:57:19'),
(618, 'superadmin', 'logged in', 'IP: ::1', '2026-04-06 17:58:21'),
(619, 'hr', 'logged in', 'IP: ::1', '2026-04-06 17:58:59'),
(620, 'testadmin', 'logged in', 'IP: ::1', '2026-04-06 18:00:51'),
(621, 'testadmin', 'Delete Offense', 'Deleted offense record ID 5', '2026-04-06 18:01:07'),
(622, 'testadmin', 'Delete Offense', 'Deleted offense record ID 6', '2026-04-06 18:01:17'),
(623, 'testadmin', 'logged in', 'IP: ::1', '2026-04-07 09:15:36'),
(624, 'testadmin', 'Update employee', 'Updated employee ID 105', '2026-04-07 09:16:06'),
(625, 'testadmin', 'Update employee', 'Updated employee ID 105', '2026-04-07 09:16:12'),
(626, 'hr', 'logged in', 'IP: ::1', '2026-04-07 15:17:41'),
(627, 'testadmin', 'logged in', 'IP: ::1', '2026-04-07 15:19:43'),
(628, 'testadmin', 'logged in', 'IP: ::1', '2026-04-14 08:16:37'),
(629, 'testadmin', 'logged in', 'IP: ::1', '2026-04-14 08:31:34'),
(630, 'testadmin', 'logged in', 'IP: ::1', '2026-04-14 10:25:00'),
(631, 'testadmin', 'logged in', 'IP: ::1', '2026-04-17 16:41:28'),
(632, 'hr', 'logged in', 'IP: ::1', '2026-04-17 16:51:54'),
(633, 'testadmin', 'logged in', 'IP: ::1', '2026-05-06 13:30:29'),
(634, 'testadmin', 'logged in', 'IP: ::1', '2026-05-06 13:32:12'),
(635, 'hr', 'logged in', 'IP: ::1', '2026-05-06 13:32:30'),
(636, 'testadmin', 'logged in', 'IP: ::1', '2026-05-06 13:33:57'),
(637, 'testadmin', 'logged in', 'IP: ::1', '2026-05-06 13:55:15'),
(638, 'testadmin', 'logged in', 'IP: ::1', '2026-05-06 15:19:42');

-- --------------------------------------------------------

--
-- Table structure for table `applicants`
--

CREATE TABLE `applicants` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `position` varchar(255) NOT NULL,
  `job_id` int(11) DEFAULT NULL,
  `resume_path` varchar(500) DEFAULT NULL,
  `status_screening` varchar(50) DEFAULT 'Not Started',
  `status_initial_interview` varchar(50) DEFAULT 'Not Started',
  `status_final_interview` varchar(50) DEFAULT 'Not Started',
  `status_requirement` varchar(50) DEFAULT 'Not Started',
  `status_orientation` varchar(50) DEFAULT 'Not Started',
  `requirements_completed` text DEFAULT NULL,
  `starting_date` date DEFAULT NULL,
  `deployed` tinyint(4) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `created_by` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `locked` tinyint(4) DEFAULT 0,
  `orientation_type` text DEFAULT NULL,
  `employee_id` varchar(50) DEFAULT NULL,
  `biometric_id` varchar(50) DEFAULT NULL,
  `screening_reject_reason` text DEFAULT NULL,
  `initial_reject_reason` text DEFAULT NULL,
  `final_reject_reason` text DEFAULT NULL,
  `checklist` text DEFAULT NULL,
  `requirement_reject_reason` text DEFAULT NULL,
  `orientation_reject_reason` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `applicants`
--

INSERT INTO `applicants` (`id`, `name`, `position`, `job_id`, `resume_path`, `status_screening`, `status_initial_interview`, `status_final_interview`, `status_requirement`, `status_orientation`, `requirements_completed`, `starting_date`, `deployed`, `created_at`, `updated_at`, `created_by`, `updated_by`, `deleted_at`, `locked`, `orientation_type`, `employee_id`, `biometric_id`, `screening_reject_reason`, `initial_reject_reason`, `final_reject_reason`, `checklist`, `requirement_reject_reason`, `orientation_reject_reason`) VALUES
(1, 'test', 'test', 1, 'uploads/cvs/cv_69b12bec1591e.pdf', 'Reject', 'Not Started', 'Not Started', 'Not Started', 'Done', '[]', '2026-03-24', 0, '2026-03-11 08:46:36', '2026-03-24 09:57:22', NULL, NULL, NULL, 1, '[]', '5653', '85', NULL, NULL, NULL, '{\"Identification Details\":true,\"Uniform\":true,\"Safety shoes\":true,\"Biometrics\":true}', NULL, NULL),
(2, 'kenaz', 'test', 1, 'uploads/cvs/cv_69b221cbdb4ff.pdf', 'Proceed', 'Proceed', 'Reject', 'Not Started', 'Not Started', '[]', NULL, 0, '2026-03-12 02:15:39', '2026-03-26 05:58:15', NULL, NULL, NULL, 0, '[]', NULL, NULL, NULL, NULL, 'Attitude during interview', NULL, NULL, NULL),
(3, 'Appliying job please', 'test', 2, 'uploads/cvs/cv_69b9f2bfd6ade.pdf', 'Proceed', 'Proceed', 'Reject', 'Not Started', 'Not Started', '[]', NULL, 0, '2026-03-18 00:33:03', '2026-03-24 08:48:54', NULL, NULL, '2026-03-24 08:48:54', 0, '[]', NULL, NULL, NULL, NULL, 'Attitude during interview', NULL, NULL, NULL),
(4, 'Stock Items', 'test', 2, 'uploads/cvs/cv_69c24e2bad5c9.pdf', 'Proceed', 'Proceed', 'Proceed', 'Done', 'Done', '[\"A. NBI Clearance\",\"B. 2 Pcs 1x1 Picture White Background\",\"C. 2 Pcs 2x2 Picture White Background\",\"A. SSS ID E1 Form Personal Record\",\"B. Philhealth ID Or Form\",\"C. HDMF ID Or Form\",\"D. TIN ID\",\"E. PRC ID\\/Certificate\",\"F. Transcript Of Record & Diploma\",\"G. PSA Birth Certificate\",\"H. Baranggay Clearance\",\"I. Cedula\",\"J. Certificate Of Employment\",\"L. Government Loan Voucher\"]', '2026-03-26', 0, '2026-03-24 08:41:15', '2026-03-25 01:58:30', NULL, NULL, NULL, 0, '[\"Process Orientation\"]', '69', '69', NULL, NULL, NULL, '{\"Identification Details\":true,\"Uniform\":true,\"Safety shoes\":true,\"Biometrics\":true}', NULL, NULL),
(5, 'Stock Items', 'test', 2, 'uploads/cvs/cv_69c60278776d5.pdf', 'Proceed', 'Proceed', 'Proceed', 'Failed', 'Not Started', NULL, NULL, 0, '2026-03-27 04:07:20', '2026-03-27 05:34:20', NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'test', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `applicant_requirement_progress`
--

CREATE TABLE `applicant_requirement_progress` (
  `id` int(11) NOT NULL,
  `applicant_id` int(11) NOT NULL,
  `requirement_item_id` int(11) NOT NULL,
  `completed` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `status` enum('P','A','L','U','RD','HD','OL','HL') DEFAULT NULL,
  `time_in` time DEFAULT NULL,
  `time_out` time DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  `emp_code` varchar(20) DEFAULT NULL,
  `emp_name` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `employee_id`, `date`, `status`, `time_in`, `time_out`, `remarks`, `created_at`, `updated_at`, `deleted_at`, `emp_code`, `emp_name`) VALUES
(45, 16, '2026-03-01', 'P', '08:00:00', '17:00:00', '', '2026-03-18 01:01:23', '2026-03-26 02:12:34', NULL, NULL, NULL),
(46, 16, '2026-03-02', 'P', '08:00:00', '17:00:00', 'r', '2026-03-19 06:11:54', '2026-03-23 00:25:12', NULL, NULL, NULL),
(47, 16, '2026-03-03', 'P', '08:00:00', '17:00:00', '', '2026-03-19 06:11:57', '2026-03-26 02:10:24', NULL, NULL, NULL),
(48, 16, '2026-03-04', 'P', '08:00:00', '17:00:00', '', '2026-03-19 06:12:00', '2026-03-23 00:25:12', NULL, NULL, NULL),
(49, 16, '2026-03-05', 'L', '08:00:00', '17:00:00', '', '2026-03-19 06:12:04', '2026-03-26 01:52:30', NULL, NULL, NULL),
(50, 16, '2026-03-06', 'A', '08:00:00', '17:00:00', '', '2026-03-19 06:12:08', '2026-03-26 00:53:51', NULL, NULL, NULL),
(51, 16, '2026-03-07', 'A', '08:00:00', '17:00:00', '', '2026-03-19 06:12:14', '2026-03-26 01:52:01', NULL, NULL, NULL),
(52, 16, '2026-03-08', 'P', '08:00:00', '17:00:00', '', '2026-03-19 06:12:17', '2026-03-23 00:25:12', NULL, NULL, NULL),
(53, 16, '2026-03-09', 'A', '08:00:00', '17:00:00', '', '2026-03-19 06:12:21', '2026-03-26 01:52:24', NULL, NULL, NULL),
(54, 16, '2026-03-10', 'U', '08:00:00', '17:00:00', '', '2026-03-19 06:12:25', '2026-03-26 00:51:56', NULL, NULL, NULL),
(55, 16, '2026-03-11', 'P', '08:00:00', '17:00:00', '', '2026-03-19 06:12:29', '2026-03-23 00:25:12', NULL, NULL, NULL),
(56, 16, '2026-03-12', 'P', '08:00:00', '17:00:00', '', '2026-03-19 06:12:32', '2026-03-23 00:25:12', NULL, NULL, NULL),
(57, 16, '2026-03-13', 'P', '08:00:00', '17:00:00', '', '2026-03-19 06:12:35', '2026-03-23 00:25:12', NULL, NULL, NULL),
(58, 16, '2026-03-14', 'P', '08:00:00', '17:00:00', '', '2026-03-19 06:12:38', '2026-03-26 02:10:15', NULL, NULL, NULL),
(59, 16, '2026-03-15', 'P', '08:00:00', '17:00:00', '', '2026-03-19 06:12:41', '2026-03-26 02:10:19', NULL, NULL, NULL),
(76, 16, '2026-03-16', 'P', '08:00:00', '17:00:00', '', '2026-03-23 00:23:55', '2026-03-23 00:25:12', NULL, NULL, NULL),
(77, 16, '2026-03-17', 'P', '08:00:00', '17:00:00', '', '2026-03-23 00:24:00', '2026-03-23 00:25:12', NULL, NULL, NULL),
(78, 16, '2026-03-18', 'P', '08:00:00', '17:00:00', '', '2026-03-23 00:24:02', '2026-03-23 00:25:12', NULL, NULL, NULL),
(79, 16, '2026-03-19', 'P', '08:00:00', '17:00:00', '', '2026-03-23 00:24:05', '2026-03-23 00:25:12', NULL, NULL, NULL),
(80, 16, '2026-03-20', 'P', '08:00:00', '17:00:00', '', '2026-03-23 00:24:07', '2026-03-23 00:25:12', NULL, NULL, NULL),
(81, 16, '2026-03-21', 'P', '08:00:00', '17:00:00', '', '2026-03-23 00:24:12', '2026-03-23 00:25:12', NULL, NULL, NULL),
(82, 16, '2026-03-22', 'P', '08:00:00', '17:00:00', '', '2026-03-23 00:24:14', '2026-03-23 00:25:12', NULL, NULL, NULL),
(83, 16, '2026-03-23', 'P', '08:00:00', '17:00:00', '', '2026-03-23 00:24:21', '2026-03-23 00:25:12', NULL, NULL, NULL),
(84, 16, '2026-03-24', 'P', '08:00:00', '17:00:00', '', '2026-03-23 00:24:26', '2026-03-23 00:25:12', NULL, NULL, NULL),
(85, 16, '2026-03-25', 'A', '08:00:00', '17:00:00', '', '2026-03-23 00:24:28', '2026-03-26 01:17:35', NULL, NULL, NULL),
(86, 16, '2026-03-26', 'L', '08:00:00', '17:00:00', '', '2026-03-23 00:24:30', '2026-03-26 01:17:29', NULL, NULL, NULL),
(87, 16, '2026-03-27', 'U', '08:00:00', '17:00:00', '', '2026-03-23 00:24:33', '2026-03-26 01:17:26', NULL, NULL, NULL),
(88, 16, '2026-03-28', 'A', '08:00:00', '17:00:00', '', '2026-03-23 00:24:35', '2026-03-26 01:17:32', NULL, NULL, NULL),
(89, 16, '2026-03-29', 'L', '08:00:00', '17:00:00', '', '2026-03-23 00:24:37', '2026-03-26 01:17:23', NULL, NULL, NULL),
(90, 16, '2026-03-30', 'P', '08:00:00', '17:00:00', '', '2026-03-23 00:24:40', '2026-03-23 00:25:12', NULL, NULL, NULL),
(91, 16, '2026-03-31', 'L', '08:00:00', '00:00:00', '', '2026-03-23 00:24:42', '2026-03-23 00:25:35', NULL, NULL, NULL),
(114, 149, '2026-03-01', 'A', '08:00:00', '00:00:00', '', '2026-03-26 05:52:04', '2026-03-26 05:52:04', NULL, NULL, NULL),
(115, 149, '2026-03-02', 'P', '08:00:00', '00:00:00', '', '2026-03-26 05:52:10', '2026-03-26 05:52:10', NULL, NULL, NULL),
(116, 149, '2026-03-03', 'A', '08:00:00', '00:00:00', '', '2026-03-26 05:53:43', '2026-03-26 05:53:43', NULL, NULL, NULL),
(117, 149, '2026-03-04', 'L', '08:00:00', '00:00:00', '', '2026-03-26 05:53:48', '2026-03-26 05:53:48', NULL, NULL, NULL),
(118, 149, '2026-03-05', 'P', '08:00:00', '00:00:00', '', '2026-03-26 05:53:51', '2026-03-26 05:53:51', NULL, NULL, NULL),
(119, 149, '2026-03-15', 'P', '08:00:00', '00:00:00', '', '2026-03-26 05:53:57', '2026-03-26 05:53:57', NULL, NULL, NULL),
(121, 149, '2026-03-07', 'P', '08:00:00', '00:00:00', '', '2026-03-26 05:54:02', '2026-03-26 05:54:02', NULL, NULL, NULL),
(122, 105, '2026-03-16', 'P', '08:00:00', '00:00:00', '', '2026-03-27 08:49:49', '2026-03-27 08:49:49', NULL, NULL, NULL),
(123, 105, '2026-03-17', 'P', '08:00:00', '00:00:00', '', '2026-03-27 08:49:51', '2026-03-27 08:49:51', NULL, NULL, NULL),
(124, 105, '2026-03-19', 'P', '08:00:00', '00:00:00', '', '2026-03-27 08:49:53', '2026-03-27 08:49:53', NULL, NULL, NULL),
(125, 105, '2026-03-18', 'P', '08:00:00', '00:00:00', '', '2026-03-27 08:49:56', '2026-03-27 08:49:56', NULL, NULL, NULL),
(126, 105, '2026-03-20', 'P', '08:00:00', '00:00:00', '', '2026-03-27 08:49:58', '2026-03-27 08:49:58', NULL, NULL, NULL),
(127, 105, '2026-03-21', 'A', '08:00:00', '00:00:00', '', '2026-03-27 08:50:03', '2026-03-27 08:50:03', NULL, NULL, NULL),
(128, 105, '2026-03-22', 'A', '08:00:00', '00:00:00', '', '2026-03-27 08:50:06', '2026-03-27 08:50:06', NULL, NULL, NULL),
(129, 105, '2026-03-23', 'P', '08:00:00', '00:00:00', '', '2026-03-27 08:50:17', '2026-03-27 08:50:17', NULL, NULL, NULL),
(130, 105, '2026-03-24', 'P', '08:00:00', '00:00:00', '', '2026-03-27 08:50:20', '2026-03-27 08:50:20', NULL, NULL, NULL),
(131, 105, '2026-03-25', 'P', '08:00:00', '00:00:00', '', '2026-03-27 08:50:22', '2026-03-27 08:50:22', NULL, NULL, NULL),
(132, 105, '2026-03-26', 'P', '08:00:00', '00:00:00', '', '2026-03-27 08:50:25', '2026-03-27 08:50:25', NULL, NULL, NULL),
(133, 105, '2026-03-27', 'P', '08:00:00', '00:00:00', '', '2026-03-27 08:50:27', '2026-03-27 08:50:27', NULL, NULL, NULL),
(134, 105, '2026-03-28', 'A', '08:00:00', '00:00:00', '', '2026-03-27 08:50:30', '2026-03-27 08:50:30', NULL, NULL, NULL),
(135, 105, '2026-03-30', 'P', '08:00:00', '00:00:00', '', '2026-03-27 08:50:34', '2026-03-27 08:50:44', NULL, NULL, NULL),
(136, 105, '2026-03-29', 'A', '08:00:00', '00:00:00', '', '2026-03-27 08:50:39', '2026-03-27 08:50:42', NULL, NULL, NULL),
(139, 105, '2026-03-31', 'P', '08:00:00', '00:00:00', '', '2026-03-27 08:50:46', '2026-03-27 08:50:46', NULL, NULL, NULL),
(140, 105, '2026-03-01', 'A', '08:00:00', '00:00:00', '', '2026-03-27 08:51:01', '2026-03-27 08:51:06', NULL, NULL, NULL),
(141, 105, '2026-03-02', 'P', '08:00:00', '00:00:00', '', '2026-03-27 08:51:04', '2026-03-27 08:51:04', NULL, NULL, NULL),
(143, 105, '2026-03-03', 'P', '08:00:00', '00:00:00', '', '2026-03-27 08:51:08', '2026-03-27 08:51:08', NULL, NULL, NULL),
(144, 105, '2026-03-04', 'P', '08:00:00', '00:00:00', '', '2026-03-27 08:51:10', '2026-03-27 08:51:10', NULL, NULL, NULL),
(145, 105, '2026-03-05', 'P', '08:00:00', '00:00:00', '', '2026-03-27 08:51:13', '2026-03-27 08:51:13', NULL, NULL, NULL),
(146, 105, '2026-03-06', 'P', '08:00:00', '00:00:00', '', '2026-03-27 08:51:15', '2026-03-27 08:51:15', NULL, NULL, NULL),
(147, 105, '2026-03-07', 'A', '08:00:00', '00:00:00', '', '2026-03-27 08:51:17', '2026-03-27 08:51:25', NULL, NULL, NULL),
(148, 105, '2026-03-08', 'A', '08:00:00', '00:00:00', '', '2026-03-27 08:51:19', '2026-03-27 08:51:27', NULL, NULL, NULL),
(151, 105, '2026-03-09', 'L', '08:00:00', '00:00:00', '', '2026-03-27 08:51:32', '2026-04-06 04:02:10', NULL, NULL, NULL),
(152, 105, '2026-03-10', 'P', '08:00:00', '00:00:00', '', '2026-03-27 08:51:34', '2026-03-27 08:51:34', NULL, NULL, NULL),
(153, 105, '2026-03-11', 'P', '08:00:00', '00:00:00', '', '2026-03-27 08:51:36', '2026-03-27 08:51:36', NULL, NULL, NULL),
(154, 105, '2026-03-12', 'P', '08:00:00', '00:00:00', '', '2026-03-27 08:51:38', '2026-03-27 08:51:38', NULL, NULL, NULL),
(155, 105, '2026-03-13', 'A', '08:00:00', '00:00:00', '', '2026-03-27 08:51:40', '2026-04-06 03:49:20', NULL, NULL, NULL),
(156, 105, '2026-03-14', 'A', '08:00:00', '00:00:00', '', '2026-03-27 08:51:43', '2026-03-27 08:51:43', NULL, NULL, NULL),
(157, 105, '2026-03-15', 'A', '08:00:00', '00:00:00', '', '2026-03-27 08:51:45', '2026-03-27 08:51:45', NULL, NULL, NULL),
(158, 105, '2026-04-06', 'P', '06:30:00', '06:00:00', '', '2026-04-06 05:52:10', '2026-04-06 05:52:10', NULL, NULL, NULL),
(159, 105, '2026-04-07', 'A', '00:00:00', '00:00:00', '', '2026-04-06 05:52:24', '2026-04-06 05:52:24', NULL, NULL, NULL),
(160, 105, '2026-04-08', 'L', '00:00:00', '00:00:00', '', '2026-04-06 07:19:51', '2026-04-06 07:19:51', NULL, NULL, NULL),
(161, 105, '2026-04-09', 'U', '00:00:00', '00:00:00', '', '2026-04-06 07:20:04', '2026-04-06 07:20:04', NULL, NULL, NULL),
(162, 105, '2026-04-10', 'P', '00:00:00', '00:00:00', '', '2026-04-06 07:20:10', '2026-04-06 07:21:56', NULL, NULL, NULL),
(163, 105, '2026-04-11', 'HL', '00:00:00', '00:00:00', '', '2026-04-06 07:20:17', '2026-04-06 07:20:17', NULL, NULL, NULL),
(164, 105, '2026-04-13', 'HL', '00:00:00', '00:00:00', '', '2026-04-06 07:20:24', '2026-04-06 07:20:24', NULL, NULL, NULL),
(165, 105, '2026-04-14', 'HD', '00:00:00', '00:00:00', '', '2026-04-06 07:20:29', '2026-04-06 07:20:29', NULL, NULL, NULL),
(166, 105, '2026-04-15', 'OL', '00:00:00', '00:00:00', '', '2026-04-06 07:20:35', '2026-04-06 07:20:35', NULL, NULL, NULL),
(167, 149, '2026-04-01', 'P', '00:00:00', '00:00:00', '', '2026-04-14 00:31:59', '2026-04-14 00:31:59', NULL, NULL, NULL),
(168, 149, '2026-04-02', 'P', '00:00:00', '00:00:00', '', '2026-04-14 00:32:05', '2026-04-14 00:32:05', NULL, NULL, NULL),
(169, 149, '2026-04-03', 'P', '00:00:00', '00:00:00', '', '2026-04-14 00:32:08', '2026-04-14 00:32:08', NULL, NULL, NULL),
(170, 149, '2026-04-06', 'OL', '00:00:00', '00:00:00', '', '2026-04-14 00:32:14', '2026-04-14 00:32:14', NULL, NULL, NULL),
(171, 149, '2026-04-07', 'A', '00:00:00', '00:00:00', '', '2026-04-14 00:32:27', '2026-04-14 02:25:08', NULL, NULL, NULL),
(172, 149, '2026-04-08', 'P', '00:00:00', '00:00:00', '', '2026-04-14 00:32:31', '2026-04-14 00:32:31', NULL, NULL, NULL),
(173, 149, '2026-04-09', 'P', '00:00:00', '00:00:00', '', '2026-04-14 00:32:35', '2026-04-14 00:32:35', NULL, NULL, NULL),
(174, 149, '2026-04-10', 'OL', '00:00:00', '00:00:00', '', '2026-04-14 00:32:41', '2026-04-14 00:32:41', NULL, NULL, NULL),
(175, 149, '2026-04-13', 'P', '00:00:00', '00:00:00', '', '2026-04-14 00:32:46', '2026-04-14 00:32:46', NULL, NULL, NULL),
(176, 149, '2026-04-14', 'P', '00:00:00', '00:00:00', '', '2026-04-14 00:32:50', '2026-04-14 00:32:50', NULL, NULL, NULL),
(177, 149, '2026-04-15', 'P', '00:00:00', '00:00:00', '', '2026-04-14 00:32:57', '2026-04-14 00:32:57', NULL, NULL, NULL),
(178, 149, '2026-04-11', 'P', '00:00:00', '00:00:00', '', '2026-04-14 00:33:05', '2026-04-14 00:33:05', NULL, NULL, NULL),
(179, 149, '2026-04-04', 'OL', '00:00:00', '00:00:00', '', '2026-04-14 00:33:10', '2026-04-14 00:33:10', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Stand-in structure for view `attendance_view`
-- (See below for the actual view)
--
CREATE TABLE `attendance_view` (
`id` int(11)
,`internal_emp_id` int(11)
,`emp_code` varchar(50)
,`full_name` varchar(255)
,`date` date
,`status` enum('P','A','L','U','RD','HD','OL','HL')
,`time_in` time
,`time_out` time
,`remarks` text
,`created_at` timestamp
,`updated_at` timestamp
);

-- --------------------------------------------------------

--
-- Table structure for table `employees`
--

CREATE TABLE `employees` (
  `id` int(11) NOT NULL,
  `employee_id` varchar(50) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `department` varchar(100) NOT NULL,
  `position` varchar(100) DEFAULT NULL,
  `hired` date DEFAULT NULL,
  `status` enum('Active','Inactive','On Leave','Resign','Maternity Leave','Paternity Leave','Suspended') DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`id`, `employee_id`, `full_name`, `department`, `position`, `hired`, `status`, `created_at`, `updated_at`, `deleted_at`) VALUES
(13, '7520534', 'Marata, Argie Pahos', 'Dispensing', 'Dispensing', '0000-00-00', 'Active', '2026-03-17 01:38:53', '2026-03-19 07:35:40', NULL),
(14, '7520258', 'Micosa, Alvin Magsino', 'Dispensing', 'Dispensing', '0000-00-00', 'Active', '2026-03-17 01:39:36', '2026-03-19 07:08:16', NULL),
(15, '7520402', 'Mondia, Arnel Tamayo', 'Dispensing', 'Dispensing', '0000-00-00', 'Active', '2026-03-17 01:40:58', '2026-03-19 07:08:16', NULL),
(16, '7520684', 'Acebo, Roldan Borinaga', 'Production - DP SB', 'Filling', '0000-00-00', 'Maternity Leave', '2026-03-17 01:41:29', '2026-03-26 02:11:38', NULL),
(17, '7520301', 'Acosta, Marvin Lontoc', 'Production - DP SB', 'Compounding', '0000-00-00', 'Active', '2026-03-17 01:42:23', '2026-03-19 07:08:16', NULL),
(18, '7520265', 'Arciaga, Reymond Novelo', 'Production - DP SB', 'Compounding', '0000-00-00', 'Active', '2026-03-17 01:42:37', '2026-03-19 07:08:16', NULL),
(19, '7520440', 'Arenas Jr., Marlon Delos Reyes', 'Production - DP SB', 'Filling', '0000-00-00', 'Active', '2026-03-17 01:43:05', '2026-03-19 07:08:16', NULL),
(20, '7520576', 'Balcorza, Christian Dave Daguimol', 'Production - DP SB', 'Filling', '0000-00-00', 'Active', '2026-03-17 01:43:37', '2026-03-19 07:08:16', NULL),
(21, '7520515', 'Bautista, Mary Grace Olfato', 'Production - DP SB', 'Filling', '0000-00-00', 'Active', '2026-03-17 01:44:14', '2026-03-19 07:08:16', NULL),
(22, '7520605', 'Bersabal, Shaira Mae Cecilio', 'Production - DP SB', 'Filling', '0000-00-00', 'Active', '2026-03-17 01:44:32', '2026-03-19 07:08:16', NULL),
(23, '7520622', 'Bordeos, May', 'Production - DP SB', 'Filling', '0000-00-00', 'Active', '2026-03-17 01:44:49', '2026-03-19 07:08:16', NULL),
(24, '7520693', 'Caaran, Ferdinand Pilos', 'Production - DP SB', 'Filling', '0000-00-00', 'Active', '2026-03-17 01:45:11', '2026-03-19 07:08:16', NULL),
(25, '7520678', 'Cabaltera, Romel Mingo', 'Production - DP SB', 'Filling', '0000-00-00', 'Active', '2026-03-17 01:45:47', '2026-03-19 07:08:16', NULL),
(26, '7520387', 'Ceneta, Dennis Perez', 'Production - DP SB', 'Filling', '0000-00-00', 'Active', '2026-03-17 01:48:01', '2026-03-19 07:08:16', NULL),
(27, '7520673', 'Cordero, Jesiel May Erosa', 'Production - DP SB', 'Filling', '0000-00-00', 'Active', '2026-03-17 01:48:19', '2026-03-19 07:08:16', NULL),
(28, '7520353', 'Corong, Rina Mae Jalbuena', 'Production - DP SB', 'Filling', '0000-00-00', 'Active', '2026-03-17 01:48:39', '2026-03-19 07:08:16', NULL),
(29, '7520615', 'Delos Santos, Jaymar', 'Production - DP SB', 'Filling', '0000-00-00', 'Active', '2026-03-17 01:49:04', '2026-03-19 07:08:16', NULL),
(30, '7520566', 'Deputo, Irene Pagacpac', 'Production - DP SB', 'Filling', '0000-00-00', 'Active', '2026-03-17 01:49:20', '2026-03-19 07:08:16', NULL),
(31, '7520564', 'Estrel, John Kenneth Cabrigas', 'Production - DP SB', 'Filling', '0000-00-00', 'Active', '2026-03-17 01:50:16', '2026-03-19 07:08:16', NULL),
(32, '7520247', 'Facundo, Jhon Aris Felix', 'Production - DP SB', 'Compounding', '0000-00-00', 'Active', '2026-03-17 01:50:37', '2026-03-19 07:08:16', NULL),
(33, '7520660', 'Fajardo, Adrian Leonico', 'Production - DP SB', 'Compounding', '0000-00-00', 'Active', '2026-03-17 01:52:11', '2026-03-19 07:08:16', NULL),
(34, '7520491', 'Gerodiaz, Jhon Mark Martinez', 'Production - DP SB', 'Dispensing', '0000-00-00', 'Active', '2026-03-17 01:52:28', '2026-03-19 07:08:16', NULL),
(35, '7520298', 'Landicho, Dolores Pagkaligawan', 'Production - DP SB', 'Line Leader-Filling', '0000-00-00', 'Active', '2026-03-17 01:54:43', '2026-03-19 07:08:16', NULL),
(36, '7520374', 'Libres, Merie Anne Cathlyn Sia', 'Production - DP SB', 'Line Leader- Compounding', '0000-00-00', 'Active', '2026-03-17 01:55:06', '2026-03-19 07:08:16', NULL),
(37, '7520590', 'Lojoya, Gina Banico', 'Production - DP SB', 'Filling', '0000-00-00', 'Active', '2026-03-17 01:58:11', '2026-03-19 07:08:16', NULL),
(38, '7520694', 'Lonceras, Alfredo', 'Production - DP SB', 'Filling', '0000-00-00', 'Active', '2026-03-17 01:58:26', '2026-03-19 07:08:16', NULL),
(39, '7520408', 'Lumogdang, Jaylu Rico', 'Production - DP SB', 'Compounding', '0000-00-00', 'Active', '2026-03-17 02:00:49', '2026-03-19 07:08:16', NULL),
(40, '7520319', 'Manceras, Ariel Escobido', 'Production - DP SB', 'Compounding', '0000-00-00', 'Active', '2026-03-17 02:01:47', '2026-03-19 07:08:16', NULL),
(41, '7520677', 'Matunog, Wigie', 'Production - DP SB', 'Filling', '0000-00-00', 'Active', '2026-03-17 02:02:01', '2026-03-19 07:08:16', NULL),
(42, '7520638', 'Melgar, Charlie R', 'Production - DP SB', 'Filling', '0000-00-00', 'Active', '2026-03-17 02:02:20', '2026-03-19 07:08:16', NULL),
(43, '7520266', 'Melgar, Charlotte Rocero', 'Production - DP SB', 'Line Leader', '0000-00-00', 'Active', '2026-03-17 02:02:30', '2026-03-19 07:08:16', NULL),
(44, '7520492', 'Milano, Aldrin Los Anes', 'Production - DP SB', 'Compounding', '0000-00-00', 'Active', '2026-03-17 02:02:41', '2026-03-19 07:08:16', NULL),
(45, '7520531', 'Morales, Emelita Sariego', 'Production - DP SB', 'Filling', '0000-00-00', 'Active', '2026-03-17 02:02:55', '2026-03-19 07:08:16', NULL),
(46, '7520386', 'Nazarrea, Angelo Millares', 'Production - DP SB', 'Filling', '0000-00-00', 'Active', '2026-03-17 02:04:02', '2026-03-19 07:08:16', NULL),
(47, '7520695', 'Opena, John Clark Llantos', 'Production - DP SB', 'Filling', '0000-00-00', 'Active', '2026-03-17 02:04:23', '2026-03-19 07:08:16', NULL),
(48, '7520414', 'Pablo, Gicel Tumbaga', 'Production - DP SB', 'Filling', '0000-00-00', 'Active', '2026-03-17 02:04:34', '2026-03-19 07:08:16', NULL),
(49, '7520309', 'Pacheco, Maricar Cabigan', 'Production - DP SB', 'Filling', '0000-00-00', 'Active', '2026-03-17 02:07:30', '2026-03-19 07:08:16', NULL),
(50, '7520646', 'Patalinghog, Joe Ohina', 'Production - DP SB', 'Filling', '0000-00-00', 'Active', '2026-03-17 02:07:42', '2026-03-19 07:08:16', NULL),
(51, '7520570', 'Poblete, Emerson Luistro', 'Production - DP SB', 'Filling', '0000-00-00', 'Active', '2026-03-17 02:07:56', '2026-03-19 07:08:16', NULL),
(52, 'Pulgo, Jonathan', 'Compounding', 'Production - DP SB', 'Compounding', '0000-00-00', 'Active', '2026-03-17 02:08:10', '2026-03-19 07:08:16', NULL),
(53, '7520526', 'Rabe, Realyn Dique', 'Production - DP SB', 'Filling', '0000-00-00', 'Active', '2026-03-17 02:08:28', '2026-03-19 07:08:16', NULL),
(54, '7520653', 'Rebamba, Fernan Dayta', 'Production - DP SB', 'Filling', '0000-00-00', 'Active', '2026-03-17 02:08:42', '2026-03-19 07:08:16', NULL),
(55, '7520488', 'Recto, Marilyn Brondo', 'Production - DP SB', 'Filling', '0000-00-00', 'Active', '2026-03-17 02:09:31', '2026-03-19 07:08:16', NULL),
(56, '7520626', 'Sambrano, Anthony Valenzona', 'Production - DP SB', 'Filling', '0000-00-00', 'Active', '2026-03-17 02:09:47', '2026-03-19 07:08:16', NULL),
(57, '7520327', 'Sejera, Analou Dalumpines', 'Production - DP SB', 'Filling', '0000-00-00', 'Active', '2026-03-17 02:10:01', '2026-03-19 07:08:16', NULL),
(58, '7520592', 'Tapia, Alice Bawe', 'Production - DP SB', 'Filling', '0000-00-00', 'Active', '2026-03-17 02:10:18', '2026-03-19 07:08:16', NULL),
(59, '7520418', 'Tocmo, Johanna Matutino', 'Production - DP SB', 'Filling', '0000-00-00', 'Active', '2026-03-17 02:10:32', '2026-03-19 07:08:16', NULL),
(60, '7520351', 'Villa, Emelita Panaguiton', 'Production - DP SB', 'Line Leader', '0000-00-00', 'Active', '2026-03-17 02:10:43', '2026-03-19 07:08:16', NULL),
(61, '7520433', 'Villaluz, Ereneo Erjas', 'Production - DP SB', 'Filling', '0000-00-00', 'Active', '2026-03-17 02:10:57', '2026-03-19 07:08:16', NULL),
(62, '7520594', 'Alinsoot, Angelyn Monacillo', 'Production - DP WD', 'Production Personnel', '0000-00-00', 'Active', '2026-03-17 02:11:40', '2026-03-19 07:08:16', NULL),
(63, '7520681', 'Alvarado, Emily Onrubia', 'Production - DP WD', 'Production Personnel', '0000-00-00', 'Active', '2026-03-17 02:12:04', '2026-03-19 07:08:16', NULL),
(64, '7520253', 'Arcenas, Renerose Haudar', 'Production - DP WD', 'Production Personnel', '0000-00-00', 'Active', '2026-03-17 02:12:44', '2026-03-19 07:08:16', NULL),
(65, '7520389', 'Baclao, Arlyn Abueg', 'Production - DP WD', 'Production Personnel', '0000-00-00', 'Active', '2026-03-17 02:12:53', '2026-03-19 07:08:16', NULL),
(66, '7520538', 'Bantillo, Jessel Torrepalma', 'Production - DP WD', 'Production Personnel', '0000-00-00', 'Active', '2026-03-17 02:13:26', '2026-03-19 07:08:16', NULL),
(67, '7520434', 'Biescas, Milky Abainza', 'Production - DP WD', 'Production Personnel', '0000-00-00', 'Active', '2026-03-17 02:14:04', '2026-03-19 07:08:16', NULL),
(68, '7520697', 'Binlayo, Angelica Mila', 'Production - DP WD', 'Production Personnel', '0000-00-00', 'Active', '2026-03-17 02:14:19', '2026-03-19 07:08:16', NULL),
(69, '7520529', 'Calixtro, Lioniza Gutierrez', 'Production - DP WD', 'Production Personnel', '0000-00-00', 'Active', '2026-03-17 02:14:29', '2026-03-19 07:08:16', NULL),
(70, '7520540', 'Casaul, Christine Mae Almonte', 'Production - DP WD', 'Production Personnel', '0000-00-00', 'Active', '2026-03-17 02:14:45', '2026-03-19 07:08:16', NULL),
(71, '7520537', 'De Roxas, Arine De Roxas', 'Production - DP WD', 'Production Material Handler', '0000-00-00', 'Active', '2026-03-17 02:14:55', '2026-03-19 07:08:16', NULL),
(72, '7520232', 'Dimaranan, Luvy Limosinero', 'Production - DP WD', 'Production Personnel', '0000-00-00', 'Active', '2026-03-17 02:15:10', '2026-03-19 07:08:16', NULL),
(73, '7520407', 'Galera, Joshua Cerbito', 'Production - DP WD', 'Production Personnel', '0000-00-00', 'Active', '2026-03-17 02:15:26', '2026-03-19 07:08:16', NULL),
(74, '7520629', 'Lagarto, Wilmar Pahila', 'Production - DP WD', 'Production Personnel', '0000-00-00', 'Active', '2026-03-17 02:15:41', '2026-03-19 07:08:16', NULL),
(75, '7520682', 'Lajato, Maribel Oyzon', 'Production - DP WD', 'Production Personnel', '0000-00-00', 'Active', '2026-03-17 02:15:53', '2026-03-19 07:08:16', NULL),
(76, '7520228', 'Nudo, Lucy Tadios', 'Production - DP WD', 'Production Personnel', '0000-00-00', 'Active', '2026-03-17 02:17:21', '2026-03-19 07:08:16', NULL),
(77, '7520624', 'Papio, Geraldine Santos', 'Production - DP WD', 'Production Personnel', '0000-00-00', 'Active', '2026-03-17 02:17:31', '2026-03-19 07:08:16', NULL),
(78, '7520329', 'Pundavela Jr., Medardo Tuonan', 'Production - DP WD', 'Production Personnel', '0000-00-00', 'Active', '2026-03-17 02:18:20', '2026-03-19 07:08:16', NULL),
(79, '7520630', 'Remoticado, Robert John Rivera', 'Production - DP WD', 'Production Personnel', '0000-00-00', 'Active', '2026-03-17 02:22:43', '2026-03-19 07:08:16', NULL),
(80, '7520649', 'Sebastian, Jemaico Napigkit', 'Production - DP WD', 'Production Personnel', '0000-00-00', 'Active', '2026-03-17 02:23:10', '2026-03-19 07:08:16', NULL),
(81, '7520321', 'Telimban, Jaime Jr Rustia', 'Production - DP WD', 'Production Personnel', '0000-00-00', 'Active', '2026-03-17 02:23:24', '2026-03-19 07:08:16', NULL),
(82, '7520606', 'Ronquez, Fibby Atienza', 'Utility - DP SB', 'Utility Personnel', '0000-00-00', 'Active', '2026-03-17 02:23:46', '2026-03-19 07:08:16', NULL),
(83, '7520533', 'Saromines, Evelin Rilabo', 'Utility - DP SB', 'Utility Personnel', '0000-00-00', 'Active', '2026-03-17 02:24:04', '2026-03-19 07:08:16', NULL),
(84, '7520671', 'Ramoso, Jannie Ina Hedda Raza', 'Executive', 'Executive Assistant', '0000-00-00', 'Active', '2026-03-26 04:01:21', '2026-03-26 05:54:44', NULL),
(85, '7520451', 'De Jesus, Ma. Alma Guinto', 'Finance', 'Jr. Finance Officer- Accounts Payable (Non-Trade)', '0000-00-00', 'Active', '2026-03-26 04:02:02', '2026-03-26 04:02:02', NULL),
(86, '7520419', 'Divinagracia, Timothy Ginete', 'Finance', 'Internal Auditor', '0000-00-00', 'Active', '2026-03-26 04:02:29', '2026-03-26 04:02:29', NULL),
(87, '7520098', 'Escultura, Shyrene Galit', 'Finance', 'Sr. Accounting Officer', '0000-00-00', 'Active', '2026-03-26 04:02:59', '2026-03-26 04:02:59', NULL),
(88, '7520470', 'Rubio, Maria Francia Albano', 'Finance', 'Sr. Finance Officer- Accounts Payable', '0000-00-00', 'Active', '2026-03-26 04:03:22', '2026-03-26 04:03:22', NULL),
(89, '7520637', 'Años, Roxan Sagmon', 'Human Resources & Administration', 'Utility Personnel', '0000-00-00', 'Active', '2026-03-26 04:03:49', '2026-03-26 04:03:49', NULL),
(90, '7520523', 'Años, Sanrose Sagmon', 'Human Resources & Administration', 'Utility Personnel', '0000-00-00', 'Active', '2026-03-26 04:04:14', '2026-03-26 04:04:14', NULL),
(91, '7520243', 'Arsaga, Daniel Ignacio', 'Human Resources & Administration', 'Driver', '0000-00-00', 'Active', '2026-03-26 04:04:31', '2026-03-26 04:04:31', NULL),
(92, '7520398', 'Dinero, Anabelle Corbe', 'Human Resources & Administration', 'HR and Admin Supervisor', '0000-00-00', 'Active', '2026-03-26 04:04:59', '2026-03-26 04:04:59', NULL),
(93, '7520532', 'Gan, Jay Lord Miguel', 'Human Resources & Administration', 'IT Officer', '0000-00-00', 'Active', '2026-03-26 04:05:17', '2026-03-26 04:05:17', NULL),
(94, '7520485', 'Mantilla, Jenny Bael', 'Human Resources & Administration', 'HR & Admin Coordinator', '0000-00-00', 'Active', '2026-03-26 04:05:34', '2026-03-26 04:05:34', NULL),
(95, '7520400', 'Mission, Ben Diaz', 'Human Resources & Administration', 'Utility Personnel', '0000-00-00', 'Active', '2026-03-26 04:05:59', '2026-03-26 04:05:59', NULL),
(96, '7520401', 'Mondia, Richie Balista', 'Human Resources & Administration', 'Utility Personnel', '0000-00-00', 'Active', '2026-03-26 04:06:15', '2026-03-26 04:06:15', NULL),
(97, '7520399', 'Navarte, Ma. Gissele Ventura', 'Human Resources & Administration', 'HR & Admin Officer', '0000-00-00', 'Active', '2026-03-26 04:06:49', '2026-03-26 04:06:49', NULL),
(98, '752016', 'Sarcino, Jennifer Supida', 'Human Resources & Administration', 'Utility Personnel', '0000-00-00', 'Active', '2026-03-26 04:07:07', '2026-03-26 04:07:07', NULL),
(99, '7520524', 'Segovia, Francisca Aguirre', 'Human Resources & Administration', 'Utility Personnel', '0000-00-00', 'Active', '2026-03-26 04:07:20', '2026-03-26 04:07:20', NULL),
(100, '7520139', 'Bautista, Jenus Rae Laus', 'Logistics', 'Company Driver', '0000-00-00', 'Active', '2026-03-26 04:07:45', '2026-03-26 04:07:45', NULL),
(101, '7520539', 'Baybay, Joanne Karen Ilagan', 'Logistics', 'Logistic Officer', '0000-00-00', 'Active', '2026-03-26 04:08:06', '2026-03-26 04:08:06', NULL),
(102, '7520182', 'Divino, Ricardo Pajo', 'Logistics', 'Company Driver', '0000-00-00', 'Active', '2026-03-26 04:08:22', '2026-03-26 04:08:22', NULL),
(103, '7520439', 'Lee, John Rafael Castro', 'Logistics', 'Delivery Helper', '0000-00-00', 'Active', '2026-03-26 04:08:40', '2026-03-26 04:08:40', NULL),
(104, '7520342', 'Sidiangco, Arnold Aquino', 'Logistics', 'Company Driver', '0000-00-00', 'Active', '2026-03-26 04:08:55', '2026-03-26 04:08:55', NULL),
(105, '7520394', 'Abad, Jesus Austine Sumaya', 'Maintenance', 'Maintenance Personnel', '0000-00-00', 'Active', '2026-03-26 04:09:18', '2026-04-07 01:16:12', NULL),
(106, '7520571', 'Binalla, Ronel Hamor', 'Maintenance', 'Maintenance Technician', '0000-00-00', 'Active', '2026-03-26 04:09:36', '2026-03-26 04:09:36', NULL),
(107, '7520495', 'Cerezo, Wendel Jan Evangelista', 'Maintenance', 'Maintenance Technician', '0000-00-00', 'Active', '2026-03-26 05:11:56', '2026-03-26 05:11:56', NULL),
(108, '7520324', 'Garol, Joeben Ladia', 'Maintenance', 'Maintenance Personnel', '0000-00-00', 'Active', '2026-03-26 05:12:10', '2026-03-26 05:12:10', NULL),
(109, '7520657', 'Lagera, Roderick Catbagan', 'Maintenance', 'Maintenance Technician', '0000-00-00', 'Active', '2026-03-26 05:12:27', '2026-03-26 05:12:27', NULL),
(110, '7520518', 'Lazaro, Jhon Rhazzel Dela Cruz', 'Maintenance', 'Maintenance Staff/Technician', '0000-00-00', 'Active', '2026-03-26 05:13:49', '2026-03-26 05:13:49', NULL),
(111, '7520527', 'Legaspi, Melito Ermita', 'Maintenance', 'Maintenance Technician', '0000-00-00', 'Active', '2026-03-26 05:14:03', '2026-03-26 05:14:03', NULL),
(112, '7520403', 'Nepomucino Jr., Elesio Anjao', 'Maintenance', 'Maintenance Technician', '0000-00-00', 'Active', '2026-03-26 05:14:18', '2026-03-26 05:14:18', NULL),
(113, '7520572', 'Quilantang, Alvin Bercero', 'Maintenance', 'Maintenance Technician', '0000-00-00', 'Active', '2026-03-26 05:14:31', '2026-03-26 05:14:31', NULL),
(114, '7520404', 'Villaluz, Rey Jhon Anjao', 'Maintenance', 'Maintenance Personnel', '0000-00-00', 'Active', '2026-03-26 05:14:42', '2026-03-26 05:14:42', NULL),
(115, 'Marketing & Sales', 'De Leon, Jan Rhey Mission', 'Marketing & Sales', 'Sales & Marketing Coordinator', '0000-00-00', 'Active', '2026-03-26 05:15:06', '2026-03-26 05:15:06', NULL),
(116, '7520627', 'De Leon, Jason Mission', 'Marketing & Sales', 'Sales and Marketing Assistant', '0000-00-00', 'Active', '2026-03-26 05:15:28', '2026-03-26 05:15:28', NULL),
(117, '7520661', 'Don, Leanne Airish Torre', 'Marketing & Sales', 'Sales and Marketing Associate- Live Selling', '0000-00-00', 'Active', '2026-03-26 05:17:14', '2026-03-26 05:17:14', NULL),
(118, '7520551', 'Gigantana, Jonilyn Francisco', 'Marketing & Sales', 'Sales Officer', '0000-00-00', 'Active', '2026-03-26 05:18:44', '2026-03-26 05:18:44', NULL),
(119, '7520346', 'Saladino, Ma Angela Talento', 'Marketing & Sales', 'Marketing Supervisor', '0000-00-00', 'Active', '2026-03-26 05:18:58', '2026-03-26 05:18:58', NULL),
(120, '7520525', 'Tubianosa, Jason Ollero', 'Marketing & Sales', 'Sales Associate', '0000-00-00', 'Active', '2026-03-26 05:19:12', '2026-03-26 05:19:12', NULL),
(121, '7520479', 'Valiente, Joshua Obamos', 'Marketing & Sales', 'Sales Associate', '0000-00-00', 'Active', '2026-03-26 05:19:28', '2026-03-26 05:19:28', NULL),
(122, '7520647', 'Bathan, Jian Hanniel Eusebio', 'Materials & Planning', 'Procurement Officer', '0000-00-00', 'Active', '2026-03-26 05:21:03', '2026-03-26 05:21:03', NULL),
(123, '7520463', 'De Venecia, Mikka Bianca Abata', 'Materials & Planning', 'PPIC Officer', '0000-00-00', 'Active', '2026-03-26 05:21:23', '2026-03-26 05:21:23', NULL),
(124, '7520427', 'Hagos, Elmei Joy Dino', 'Materials & Planning', 'PPIC Officer', '0000-00-00', 'Active', '2026-03-26 05:21:37', '2026-03-26 05:21:37', NULL),
(125, '7520313', 'Onella, Kenneth Ryan Camania', 'Materials & Planning', 'Procurement Officer', '0000-00-00', 'Active', '2026-03-26 05:21:52', '2026-03-26 05:21:52', NULL),
(126, '7520151', 'Prieto, Reymar Retardo', 'Materials & Planning', 'Materials & Planning Supervisor', '0000-00-00', 'Active', '2026-03-26 05:22:09', '2026-03-26 05:22:09', NULL),
(127, '7520138', 'Agreda, Christian Jade Esmani', 'Production', 'Dispensing-Line Leader', '0000-00-00', 'Active', '2026-03-26 05:22:36', '2026-03-26 05:22:36', NULL),
(128, '7520335', 'Anos, Andy Endunela', 'Production', 'Production Personnel', '0000-00-00', 'Active', '2026-03-26 05:23:39', '2026-03-26 05:23:39', NULL),
(129, '7520023', 'Arcenal, Rommel Javier', 'Production', 'Production Junior Supervisor', '0000-00-00', 'Active', '2026-03-26 05:23:54', '2026-03-26 05:23:54', NULL),
(130, '7520484', 'Layba, Terence Lorico', 'Production', 'Production Manager', '0000-00-00', 'Active', '2026-03-26 05:24:13', '2026-03-26 05:24:13', NULL),
(131, '7502213', 'Sico, Gian Carl Mendoza', 'Production', 'Production Supervisor', '0000-00-00', 'Active', '2026-03-26 05:25:21', '2026-03-26 05:25:21', NULL),
(132, '7520072', 'Yabut, Joel Perez', 'Production', 'Production Personnel', '0000-00-00', 'Active', '2026-03-26 05:25:42', '2026-03-26 05:25:42', NULL),
(133, '7520025', 'Yuen, Johnny Añora', 'Production', 'Production Junior Supervisor', '0000-00-00', 'Active', '2026-03-26 05:26:04', '2026-03-26 05:26:04', NULL),
(134, '7520211', 'Castillo, Joel Ray Gonzales', 'Quality Assurance', 'QA Officer', '0000-00-00', 'Active', '2026-03-26 05:26:29', '2026-03-26 05:26:29', NULL),
(135, '7520136', 'Adan, Clio Manuel Salvador', 'Quality Control', 'Quality Control Officer', '0000-00-00', 'Active', '2026-03-26 05:40:20', '2026-03-26 05:40:20', NULL),
(136, '7520639', 'Babac, Janefren Estiamba', 'Quality Control', 'Quality Control Officer', '0000-00-00', 'Active', '2026-03-26 05:40:38', '2026-03-26 05:40:38', NULL),
(137, '7520696', 'Boton, Maricris Perez', 'Quality Control', 'Quality Inspector', '0000-00-00', 'Active', '2026-03-26 05:40:54', '2026-03-26 05:40:54', NULL),
(138, '7520157', 'Dizon, Zara Jane Nablo', 'Quality Control', 'Quality Control Supervisor', '0000-00-00', 'Active', '2026-03-26 05:41:29', '2026-03-26 05:41:29', NULL),
(139, '7520347', 'Flora, Leonardo Gamueda', 'Quality Control', 'QC Inspector', '0000-00-00', 'Active', '2026-03-26 05:42:24', '2026-03-26 05:42:24', NULL),
(140, '7520581', 'Maglente, Kervin Altarejos', 'Quality Control', 'Quality Control Inspector', '0000-00-00', 'Active', '2026-03-26 05:42:38', '2026-03-26 05:42:38', NULL),
(141, '7520349', 'Manaig, Jennifer Rosales', 'Quality Control', 'QC Inspector', '0000-00-00', 'Active', '2026-03-26 05:42:57', '2026-03-26 05:42:57', NULL),
(142, '7520442', 'Marata, Charlotte Kate Nazol', 'Quality Control', 'Quality Control Officer', '0000-00-00', 'Active', '2026-03-26 05:43:09', '2026-03-26 05:43:09', NULL),
(143, '7520255', 'Martinez, Maribeth Honor', 'Quality Control', 'Quality Control Inspector', '0000-00-00', 'Active', '2026-03-26 05:43:23', '2026-03-26 05:43:23', NULL),
(144, '7520658', 'Nacua, Jamyle Dominisac', 'Quality Control', 'Quality Control Inspector', '0000-00-00', 'Active', '2026-03-26 05:43:37', '2026-03-26 05:43:37', NULL),
(145, '7520385', 'Rosales, Ginalyn Laurenciano', 'Quality Control', 'QC Inspector', '0000-00-00', 'Active', '2026-03-26 05:43:50', '2026-03-26 05:43:50', NULL),
(146, '7520092', 'Vargas, Jade Adan', 'Quality Control', 'Sr. Quality Control Officer', '0000-00-00', 'Active', '2026-03-26 05:44:09', '2026-03-26 05:44:09', NULL),
(147, '7520016', 'Arcenal, Charish Melgar', 'Research & Development', 'Product Development & Compliance Supervisor', '0000-00-00', 'Active', '2026-03-26 05:44:45', '2026-03-26 05:44:45', NULL),
(148, '7520154', 'Melgar, Cheenee Rocero', 'Research & Development', 'Research & Development Officer', '0000-00-00', 'Active', '2026-03-26 05:45:00', '2026-03-26 05:45:00', NULL),
(149, '7520197', 'Abuganda, Jose Maria Diaz', 'Warehouse', 'Warehouse Personnel', '0000-00-00', 'Active', '2026-03-26 05:45:29', '2026-03-26 05:45:29', NULL),
(150, '7520652', 'Baldelovar, Jastine Tesorero', 'Warehouse', 'Warehouse Personnel', '0000-00-00', 'Active', '2026-03-26 05:45:45', '2026-03-26 05:45:45', NULL),
(151, '7520528', 'Camania, John Wendell Saylon', 'Warehouse', 'Warehouse Personnel', '0000-00-00', 'Active', '2026-03-26 05:46:04', '2026-03-26 05:46:04', NULL),
(152, '7520585', 'Dagatan, Daryll Macabenta', 'Warehouse', 'Warehouse Personnel', '0000-00-00', 'Active', '2026-03-26 05:46:18', '2026-03-26 05:46:18', NULL),
(153, '7520281', 'Dela Cruz, John Arnold Erasga', 'Warehouse', 'Warehouse Personnel', '0000-00-00', 'Active', '2026-03-26 05:46:36', '2026-03-26 05:46:36', NULL),
(154, '7502215', 'Gamboa, Roger Bayos', 'Warehouse', 'Warehouse Officer', '0000-00-00', 'Active', '2026-03-26 05:46:50', '2026-03-26 05:46:50', NULL),
(155, '7520268', 'Navarez, Queensee Ting', 'Warehouse', 'Warehouse Officer', '0000-00-00', 'Active', '2026-03-26 05:47:04', '2026-03-26 05:47:04', NULL),
(156, '7520302', 'Recodig, Gemelyn Reamucio', 'Warehouse', 'Warehouse Officer', '0000-00-00', 'Active', '2026-03-26 05:47:19', '2026-03-26 05:47:19', NULL),
(157, '7520161', 'Sebastian, Jeman Napigkit', 'Warehouse', 'Warehouse Personnel', '0000-00-00', 'Active', '2026-03-26 05:47:34', '2026-03-26 05:47:34', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `employee_offenses`
--

CREATE TABLE `employee_offenses` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `offense_level` varchar(20) NOT NULL,
  `offense_code` varchar(50) NOT NULL,
  `offense_name` text NOT NULL,
  `incident_date` date NOT NULL,
  `notes` text DEFAULT NULL,
  `penalty` varchar(100) DEFAULT NULL,
  `recorded_by` varchar(100) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `item_code_counters`
--

CREATE TABLE `item_code_counters` (
  `id` int(11) NOT NULL,
  `type` varchar(20) NOT NULL,
  `last_number` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `item_code_counters`
--

INSERT INTO `item_code_counters` (`id`, `type`, `last_number`) VALUES
(1, 'Supply', 28);

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` int(11) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `position` varchar(255) NOT NULL,
  `salary` varchar(100) DEFAULT NULL,
  `qualifications` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `jobs`
--

INSERT INTO `jobs` (`id`, `title`, `position`, `salary`, `qualifications`, `created_at`, `deleted_at`) VALUES
(1, 'test', 'test', 'test', 'test', '2026-03-11 08:46:28', NULL),
(2, 'Production', 'test', '1234', '', '2026-03-18 00:32:44', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `offenses`
--

CREATE TABLE `offenses` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `level` enum('1','2','3','NCT') NOT NULL,
  `offense_type` varchar(255) NOT NULL,
  `offense_date` date NOT NULL,
  `notes` text DEFAULT NULL,
  `action_taken` text DEFAULT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `email` varchar(100) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reference_counters`
--

CREATE TABLE `reference_counters` (
  `id` int(11) NOT NULL,
  `type` varchar(10) NOT NULL,
  `item_type` varchar(20) NOT NULL,
  `last_number` int(11) NOT NULL DEFAULT 0,
  `year` year(4) NOT NULL,
  `last_updated_by` varchar(100) DEFAULT NULL,
  `last_item_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reference_counters`
--

INSERT INTO `reference_counters` (`id`, `type`, `item_type`, `last_number`, `year`, `last_updated_by`, `last_item_id`) VALUES
(1, 'IN', 'Supply', 37, '2026', 'testadmin', 19),
(2, 'OUT', 'Supply', 19, '2026', 'superadmin', 20);

-- --------------------------------------------------------

--
-- Table structure for table `requirement_items`
--

CREATE TABLE `requirement_items` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `requirement_items`
--

INSERT INTO `requirement_items` (`id`, `name`, `description`) VALUES
(1, 'A. Signed Cianan Employment Application Form', NULL),
(2, 'B. Signed Job Offer', NULL),
(3, 'C. NBI Clearance', NULL),
(4, 'D. 2 Pcs 1x1 Picture White Background', NULL),
(5, 'E. 2 Pcs 2x2 Picture White Background', NULL),
(6, 'A. SSS ID E1 Form Personal Record', NULL),
(7, 'B. Philhealth ID Or Form', NULL),
(8, 'C. HDMF ID Or Form', NULL),
(9, 'D. TIN ID', NULL),
(10, 'E. PRC ID/Certificate', NULL),
(11, 'F. Transcript Of Record & Diploma', NULL),
(12, 'G. PSA Birth Certificate', NULL),
(13, 'H. Baranggay Clearance', NULL),
(14, 'I. Cedula', NULL),
(15, 'J. Certificate Of Employment', NULL),
(16, 'L. Government Loan Voucher', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `stock_items`
--

CREATE TABLE `stock_items` (
  `id` int(11) NOT NULL,
  `item_code` varchar(50) NOT NULL,
  `name` varchar(255) NOT NULL,
  `type` enum('Supply','Equipment') NOT NULL,
  `category` varchar(100) NOT NULL,
  `price` decimal(10,2) DEFAULT 0.00,
  `unit` varchar(20) NOT NULL,
  `qty_on_hand` int(11) DEFAULT 0,
  `beginning_balance` int(11) DEFAULT 0,
  `reorder_level` int(11) DEFAULT 0,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  `initial_qty` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stock_items`
--

INSERT INTO `stock_items` (`id`, `item_code`, `name`, `type`, `category`, `price`, `unit`, `qty_on_hand`, `beginning_balance`, `reorder_level`, `description`, `created_at`, `updated_at`, `deleted_at`, `initial_qty`) VALUES
(14, 'SUP-022', 'bond paper a4', 'Supply', 'Office Supplies', 200.00, 'pcs', 77, 6, 5, '', '2026-03-13 03:24:11', '2026-03-13 03:33:39', NULL, 0),
(15, 'SUP-023', 'ballpen', 'Supply', 'Office Supplies', 80.00, 'box', 196, 5, 5, '', '2026-03-13 03:39:32', '2026-03-17 00:46:48', NULL, 0),
(16, 'SUP-024', 'Clip', 'Supply', 'Office Supplies', 90.00, 'box', 0, 5, 5, '', '2026-03-13 03:40:12', '2026-03-13 03:40:26', NULL, 0),
(17, 'SUP-025', 'laminating sheets', 'Supply', 'Office Supplies', 5.00, 'pcs', 4556, 5000, 0, 'new', '2026-03-13 03:50:12', '2026-03-27 02:54:24', NULL, 0),
(18, 'SUP-026', 'bond paper a4', 'Supply', 'Office Supplies', 300.00, 'ream', 1, 1, 1, '', '2026-03-27 06:35:18', '2026-03-27 06:35:18', NULL, 0),
(19, 'SUP-027', 'ballpen', 'Supply', 'Office Supplies', 9.00, 'pcs', 8, 2, 2, '', '2026-03-27 07:06:45', '2026-03-27 07:07:22', NULL, 0),
(20, 'SUP-028', 'ballpen', 'Supply', 'Office Supplies', 9.00, 'pcs', 4, 5, 5, '', '2026-04-06 01:02:25', '2026-04-06 09:47:05', NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `stock_transactions`
--

CREATE TABLE `stock_transactions` (
  `id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `type` enum('IN','OUT') NOT NULL,
  `qty` int(11) NOT NULL,
  `price` decimal(10,2) DEFAULT 0.00,
  `previous_stock` int(11) DEFAULT 0,
  `actual_inventory` int(11) DEFAULT 0,
  `reference` varchar(100) DEFAULT NULL,
  `handled_by` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stock_transactions`
--

INSERT INTO `stock_transactions` (`id`, `item_id`, `type`, `qty`, `price`, `previous_stock`, `actual_inventory`, `reference`, `handled_by`, `notes`, `created_at`, `deleted_at`) VALUES
(16, 14, 'IN', 10, 200.00, 6, 16, 'IN-SUPPLY-2026-0018', 'testadmin', '', '2026-03-13 03:24:16', NULL),
(17, 14, 'OUT', 9, 200.00, 16, 7, 'OUT-SUPPLY-2026-0005', 'testadmin', '', '2026-03-13 03:26:20', NULL),
(18, 14, 'IN', 190, 200.00, 7, 197, 'IN-SUPPLY-2026-0019', 'testadmin', '', '2026-03-13 03:33:22', NULL),
(19, 14, 'OUT', 120, 200.00, 197, 77, 'OUT-SUPPLY-2026-0006', 'testadmin', '', '2026-03-13 03:33:39', NULL),
(20, 15, 'OUT', 2, 80.00, 5, 3, 'OUT-SUPPLY-2026-0008', 'testadmin', '', '2026-03-13 03:39:42', NULL),
(21, 16, 'OUT', 5, 90.00, 5, 0, 'OUT-SUPPLY-2026-0010', 'testadmin', '', '2026-03-13 03:40:26', NULL),
(22, 17, 'IN', 5000, 5.00, 0, 5000, 'IN-SUPPLY-2026-0025', 'testadmin', 'new', '2026-03-13 03:51:33', NULL),
(23, 17, 'OUT', 399, 5.00, 5000, 4601, 'OUT-SUPPLY-2026-0014', 'testadmin', 'bawas', '2026-03-13 03:51:51', NULL),
(24, 17, 'IN', 500, 5.00, 4601, 5101, 'IN-SUPPLY-2026-0027', 'testadmin', 'dagdag', '2026-03-13 03:54:32', NULL),
(25, 15, 'IN', 3, 80.00, 3, 6, 'IN-SUPPLY-2026-0029', 'testadmin', '', '2026-03-17 00:06:36', NULL),
(26, 15, 'IN', 190, 80.00, 6, 196, 'IN-SUPPLY-2026-0030', 'testadmin', '', '2026-03-17 00:46:48', NULL),
(27, 17, 'OUT', 545, 5.00, 5101, 4556, 'OUT-SUPPLY-2026-0016', 'superadmin', '', '2026-03-27 02:54:24', NULL),
(28, 19, 'OUT', 1, 9.00, 2, 1, 'OUT-SUPPLY-2026-0018', 'testadmin', '', '2026-03-27 07:06:59', NULL),
(29, 19, 'IN', 7, 9.00, 1, 8, 'IN-SUPPLY-2026-0037', 'testadmin', '', '2026-03-27 07:07:22', NULL),
(30, 20, 'IN', 5, 9.00, 0, 5, 'INITIAL-STOCK', 'testadmin', 'Beginning balance addition', '2026-04-06 01:02:25', NULL),
(31, 20, 'OUT', 1, 9.00, 5, 4, 'OUT-SUPPLY-2026-0019', 'superadmin', '', '2026-04-06 09:47:05', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'user',
  `department` varchar(50) DEFAULT NULL,
  `status` tinyint(4) DEFAULT 0 COMMENT '0=active,1=inactive,2=deleted',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `updated_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `username`, `email`, `password`, `role`, `department`, `status`, `created_at`, `updated_at`, `updated_by`) VALUES
(1, 'testadmin', 'testadmin', NULL, 'test123', 'user', 'Admin', 0, '2026-03-12 00:11:35', NULL, NULL),
(2, 'testhr', 'hr', NULL, 'hr1234', 'user', 'HR', 0, '2026-03-12 00:12:48', NULL, NULL),
(3, 'Super Admin', 'superadmin', 'superadmin@example.com', 'yourpassword', 'super_admin', NULL, 0, '2026-03-12 06:46:24', NULL, NULL);

-- --------------------------------------------------------

--
-- Structure for view `attendance_view`
--
DROP TABLE IF EXISTS `attendance_view`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `attendance_view`  AS SELECT `a`.`id` AS `id`, `a`.`employee_id` AS `internal_emp_id`, `e`.`employee_id` AS `emp_code`, `e`.`full_name` AS `full_name`, `a`.`date` AS `date`, `a`.`status` AS `status`, `a`.`time_in` AS `time_in`, `a`.`time_out` AS `time_out`, `a`.`remarks` AS `remarks`, `a`.`created_at` AS `created_at`, `a`.`updated_at` AS `updated_at` FROM (`attendance` `a` join `employees` `e` on(`a`.`employee_id` = `e`.`id`)) ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_log`
--
ALTER TABLE `activity_log`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `applicants`
--
ALTER TABLE `applicants`
  ADD PRIMARY KEY (`id`),
  ADD KEY `job_id` (`job_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `updated_by` (`updated_by`);

--
-- Indexes for table `applicant_requirement_progress`
--
ALTER TABLE `applicant_requirement_progress`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `applicant_id` (`applicant_id`,`requirement_item_id`),
  ADD KEY `requirement_item_id` (`requirement_item_id`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_employee_date` (`employee_id`,`date`),
  ADD KEY `idx_att_deleted` (`deleted_at`);

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `employee_id` (`employee_id`),
  ADD KEY `idx_emp_deleted` (`deleted_at`);

--
-- Indexes for table `employee_offenses`
--
ALTER TABLE `employee_offenses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_employee_id` (`employee_id`),
  ADD KEY `idx_offense_level` (`offense_level`),
  ADD KEY `idx_incident_date` (`incident_date`);

--
-- Indexes for table `item_code_counters`
--
ALTER TABLE `item_code_counters`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `type` (`type`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `offenses`
--
ALTER TABLE `offenses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `employee_id` (`employee_id`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD KEY `token` (`token`);

--
-- Indexes for table `reference_counters`
--
ALTER TABLE `reference_counters`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_counter` (`type`,`item_type`,`year`);

--
-- Indexes for table `requirement_items`
--
ALTER TABLE `requirement_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `stock_items`
--
ALTER TABLE `stock_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `item_code` (`item_code`);

--
-- Indexes for table `stock_transactions`
--
ALTER TABLE `stock_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `item_id` (`item_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `updated_by` (`updated_by`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_log`
--
ALTER TABLE `activity_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=639;

--
-- AUTO_INCREMENT for table `applicants`
--
ALTER TABLE `applicants`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `applicant_requirement_progress`
--
ALTER TABLE `applicant_requirement_progress`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=180;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=158;

--
-- AUTO_INCREMENT for table `employee_offenses`
--
ALTER TABLE `employee_offenses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `item_code_counters`
--
ALTER TABLE `item_code_counters`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `offenses`
--
ALTER TABLE `offenses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reference_counters`
--
ALTER TABLE `reference_counters`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `requirement_items`
--
ALTER TABLE `requirement_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `stock_items`
--
ALTER TABLE `stock_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `stock_transactions`
--
ALTER TABLE `stock_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `applicants`
--
ALTER TABLE `applicants`
  ADD CONSTRAINT `applicants_ibfk_1` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `applicants_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `applicants_ibfk_3` FOREIGN KEY (`updated_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `applicant_requirement_progress`
--
ALTER TABLE `applicant_requirement_progress`
  ADD CONSTRAINT `applicant_requirement_progress_ibfk_1` FOREIGN KEY (`applicant_id`) REFERENCES `applicants` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `applicant_requirement_progress_ibfk_2` FOREIGN KEY (`requirement_item_id`) REFERENCES `requirement_items` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_att_emp` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `offenses`
--
ALTER TABLE `offenses`
  ADD CONSTRAINT `offenses_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `stock_transactions`
--
ALTER TABLE `stock_transactions`
  ADD CONSTRAINT `stock_transactions_ibfk_1` FOREIGN KEY (`item_id`) REFERENCES `stock_items` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`updated_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
