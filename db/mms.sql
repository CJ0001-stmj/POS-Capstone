-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 14, 2026 at 03:47 PM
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
-- Database: `mms`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `icon` varchar(50) NOT NULL DEFAULT 'fa-tags',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `icon`, `sort_order`, `created_at`) VALUES
(1, 'Ramen & Noodles', 'fa-bowl-food', 1, '2026-07-27 11:24:53'),
(2, 'Snacks', 'fa-cookie-bite', 2, '2026-07-27 11:24:53'),
(3, 'Beverages', 'fa-mug-hot', 3, '2026-07-27 11:24:53'),
(4, 'Sauces & Condiments', 'fa-jar', 4, '2026-07-27 11:24:53'),
(5, 'Frozen & Instant', 'fa-snowflake', 5, '2026-07-27 11:24:53'),
(6, 'Kimchi & Sides', 'fa-pepper-hot', 6, '2026-07-27 11:24:53');

-- --------------------------------------------------------

--
-- Table structure for table `login_audit`
--

CREATE TABLE `login_audit` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `success` tinyint(1) NOT NULL,
  `reason` enum('success','invalid_email_format','user_not_found','invalid_password','account_locked') NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `login_audit`
--

INSERT INTO `login_audit` (`id`, `email`, `success`, `reason`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-17 14:11:12'),
(2, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-17 14:11:30'),
(3, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-17 14:12:12'),
(4, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-17 16:35:26'),
(5, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-17 16:41:05'),
(6, 'cj3@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-17 17:10:29'),
(7, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-17 17:11:06'),
(8, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-18 13:37:27'),
(9, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-18 13:37:27'),
(10, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-18 14:07:17'),
(11, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-18 14:14:07'),
(12, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-18 14:14:07'),
(13, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-18 14:48:52'),
(14, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-18 18:35:28'),
(15, 'cj@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-18 19:59:15'),
(16, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-18 19:59:19'),
(17, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-18 20:01:50'),
(18, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-18 20:02:34'),
(19, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-18 20:04:24'),
(20, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-18 20:05:23'),
(21, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-19 07:51:11'),
(22, 'cj2@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-19 08:08:09'),
(23, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-19 08:08:13'),
(24, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-19 08:08:28'),
(25, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-19 08:09:06'),
(26, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-19 08:09:27'),
(27, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-19 17:31:46'),
(28, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-19 17:32:00'),
(29, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-19 17:33:16'),
(30, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-19 17:35:41'),
(31, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-19 17:44:42'),
(32, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-19 17:49:16'),
(33, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-19 17:49:34'),
(34, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-19 17:50:31'),
(35, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-19 18:17:17'),
(36, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-19 18:19:52'),
(37, 'cj@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-19 18:29:19'),
(38, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-19 18:29:21'),
(39, 'cj3@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-19 18:29:36'),
(40, 'cj2@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-19 18:29:57'),
(41, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-19 18:30:01'),
(42, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-19 18:58:42'),
(43, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-19 19:13:31'),
(44, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-19 19:14:13'),
(45, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-19 19:32:09'),
(46, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-19 19:34:09'),
(47, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-20 06:05:08'),
(48, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-20 08:12:10'),
(49, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-20 08:12:11'),
(50, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-20 08:45:18'),
(51, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-20 14:59:09'),
(52, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-20 15:59:23'),
(53, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-20 16:03:29'),
(54, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-20 16:11:42'),
(55, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-20 16:15:15'),
(56, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-20 16:50:25'),
(57, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-20 17:03:23'),
(58, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-20 17:03:45'),
(59, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-20 17:22:50'),
(60, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-20 17:37:22'),
(61, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-20 18:06:22'),
(62, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-20 18:28:17'),
(63, 'cj@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-20 18:40:28'),
(64, 'cj@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-20 18:40:34'),
(65, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-20 18:40:37'),
(66, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-20 18:47:44'),
(67, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-20 18:47:58'),
(68, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-20 18:48:12'),
(69, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-20 18:52:35'),
(70, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-20 18:52:50'),
(71, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-20 18:53:04'),
(72, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-20 18:58:32'),
(73, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-20 19:13:30'),
(74, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-20 19:48:53'),
(75, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-20 19:52:35'),
(76, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-24 09:41:23'),
(77, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-24 09:41:23'),
(78, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-24 09:42:06'),
(79, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-24 10:30:01'),
(80, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-24 10:30:20'),
(81, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-24 10:30:36'),
(82, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-24 10:33:32'),
(83, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-24 10:43:18'),
(84, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-24 10:48:11'),
(85, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-24 11:07:48'),
(86, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-24 11:27:31'),
(87, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-24 11:51:39'),
(88, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-24 12:03:27'),
(89, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-24 12:09:40'),
(90, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-24 12:18:34'),
(91, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-24 12:33:11'),
(92, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-24 13:06:55'),
(93, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-24 15:21:30'),
(94, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-24 15:34:48'),
(95, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-24 15:49:21'),
(96, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 04:30:56'),
(97, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 04:36:26'),
(98, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 04:53:19'),
(99, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 05:35:09'),
(100, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 06:01:19'),
(101, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 06:09:09'),
(102, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 06:30:18'),
(103, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 07:05:25'),
(104, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 07:12:03'),
(105, 'cj@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 07:32:39'),
(106, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 07:32:41'),
(107, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 07:55:03'),
(108, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 08:18:28'),
(109, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 08:44:16'),
(110, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 09:19:45'),
(111, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 10:29:36'),
(112, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 10:45:19'),
(113, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 11:56:53'),
(114, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 12:01:33'),
(115, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 12:06:24'),
(116, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 12:20:32'),
(117, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 16:56:19'),
(118, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 17:12:10'),
(119, 'cj@gmail.comc', 0, 'user_not_found', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 17:39:06'),
(120, 'cj@gmail.comc', 0, 'user_not_found', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 17:39:11'),
(121, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 17:39:14'),
(122, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 17:56:24'),
(123, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 18:11:21'),
(124, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 18:15:23'),
(125, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 18:27:34'),
(126, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 18:30:24'),
(127, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 18:40:52'),
(128, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 18:47:07'),
(129, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 19:09:31'),
(130, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 19:17:08'),
(131, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-26 19:19:50'),
(132, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 06:00:38'),
(133, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 06:17:37'),
(134, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 06:35:47'),
(135, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 06:43:42'),
(136, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 07:34:18'),
(137, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 07:37:14'),
(138, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 08:18:32'),
(139, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 08:50:34'),
(140, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 08:55:31'),
(141, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 09:06:02'),
(142, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 10:15:59'),
(143, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 10:25:39'),
(144, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 10:28:10'),
(145, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 10:52:58'),
(146, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 11:10:30'),
(147, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 11:25:03'),
(148, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 11:49:11'),
(149, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 11:54:11'),
(150, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 12:05:37'),
(151, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 12:22:37'),
(152, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 12:27:52'),
(153, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 13:07:52'),
(154, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 13:16:38'),
(155, 'cj@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 14:09:37'),
(156, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 14:09:44'),
(157, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 14:55:24'),
(158, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 16:09:34'),
(159, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-27 18:38:21'),
(160, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-28 14:37:22'),
(161, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-28 14:47:28'),
(162, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-28 15:08:51'),
(163, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-28 15:50:45'),
(164, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-28 16:06:22'),
(165, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-28 16:25:41'),
(166, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-29 15:54:15'),
(167, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-29 15:59:09'),
(168, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-29 16:05:01'),
(169, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-29 16:09:36'),
(170, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-29 16:40:49'),
(171, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-29 16:44:13'),
(172, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-29 16:52:33'),
(173, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-29 17:01:32'),
(174, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-29 17:05:36'),
(175, 'cj@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-30 13:08:46'),
(176, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-30 13:08:53'),
(177, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-30 13:31:10'),
(178, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-30 13:41:22'),
(179, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-30 13:45:16'),
(180, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-30 13:52:12'),
(181, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-30 14:50:03'),
(182, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-30 14:55:16'),
(183, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-30 15:09:05'),
(184, 'cj@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-30 15:41:24'),
(185, 'cj@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-30 15:41:26'),
(186, 'cj@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-30 15:41:27'),
(187, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-30 15:41:32'),
(188, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-30 15:52:24'),
(189, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-30 16:06:05'),
(190, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-30 16:06:06'),
(191, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-30 16:06:06'),
(192, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-31 05:41:49'),
(193, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-31 05:59:12'),
(194, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-31 06:03:16'),
(195, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-31 06:05:03'),
(196, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-31 06:12:06'),
(197, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-31 06:18:50'),
(198, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-31 06:24:04'),
(199, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-31 06:34:16'),
(200, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-31 06:37:47'),
(201, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-31 06:44:42'),
(202, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-31 07:20:20'),
(203, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-31 07:40:57'),
(204, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-31 08:13:37'),
(205, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-31 08:29:26'),
(206, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-31 08:35:05'),
(207, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-31 08:38:18'),
(208, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-07-31 08:38:53'),
(209, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 08:58:15'),
(210, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 09:16:19'),
(211, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 09:21:19'),
(212, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 09:26:28'),
(213, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 09:29:23'),
(214, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 09:29:23'),
(215, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 09:29:24'),
(216, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 09:34:24'),
(217, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 09:34:53'),
(218, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 10:16:32'),
(219, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 10:16:58'),
(220, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 10:17:18'),
(221, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 10:17:37'),
(222, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 10:17:51'),
(223, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 10:18:13'),
(224, 'cj@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 12:35:13'),
(225, 'cj@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 12:35:15'),
(226, 'cj@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 12:35:15'),
(227, 'cj@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 12:35:16'),
(228, 'cj@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 12:35:17'),
(229, 'cj@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 12:35:20'),
(230, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 12:35:25'),
(231, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 12:38:50'),
(232, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 12:50:44'),
(233, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 12:56:36'),
(234, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 13:11:12'),
(235, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 13:24:28'),
(236, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 13:27:43'),
(237, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 13:40:36'),
(238, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 13:58:23'),
(239, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 14:24:07'),
(240, 'cj2@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 14:24:52'),
(241, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 14:24:59'),
(242, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 14:25:20'),
(243, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 14:44:25'),
(244, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 15:46:31'),
(245, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 16:03:17'),
(246, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 16:29:10'),
(247, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 16:52:47'),
(248, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 17:07:45'),
(249, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 17:20:55'),
(250, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-07-31 17:34:06'),
(251, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-01 05:27:57'),
(252, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-01 05:37:52'),
(253, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-01 07:09:04'),
(254, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-01 07:14:41'),
(255, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-01 07:56:53'),
(256, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-01 07:57:01'),
(257, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-01 07:58:40'),
(258, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-01 16:12:46'),
(259, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-01 16:22:55'),
(260, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-01 16:34:10'),
(261, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-01 16:48:03'),
(262, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-01 17:08:27'),
(263, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-01 17:26:05'),
(264, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-01 17:29:53'),
(265, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-01 17:38:07'),
(266, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-01 17:49:33'),
(267, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-01 18:00:37'),
(268, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 04:53:22'),
(269, 'cj2@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 05:05:53'),
(270, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 05:06:00'),
(271, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 05:19:01'),
(272, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 05:19:12'),
(273, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 05:20:17'),
(274, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 05:51:05'),
(275, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 05:57:31'),
(276, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 06:03:49');
INSERT INTO `login_audit` (`id`, `email`, `success`, `reason`, `ip_address`, `user_agent`, `created_at`) VALUES
(277, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 07:01:55'),
(278, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 07:07:23'),
(279, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 07:19:28'),
(280, 'cj@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 07:28:10'),
(281, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 07:28:14'),
(282, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 07:33:52'),
(283, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 07:50:40'),
(284, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 08:02:20'),
(285, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 10:21:03'),
(286, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 10:24:55'),
(287, 'cj@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 10:58:40'),
(288, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 10:58:43'),
(289, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 11:02:58'),
(290, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 11:09:26'),
(291, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 13:23:26'),
(292, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 13:40:55'),
(293, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 13:48:22'),
(294, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 14:00:54'),
(295, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 14:12:08'),
(296, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 14:25:45'),
(297, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 15:37:25'),
(298, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 15:42:59'),
(299, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 15:46:48'),
(300, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 15:50:04'),
(301, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 15:54:44'),
(302, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 15:57:55'),
(303, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 16:06:47'),
(304, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 16:17:39'),
(305, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 16:27:17'),
(306, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 16:50:24'),
(307, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 16:56:10'),
(308, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-02 17:19:54'),
(309, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-03 07:10:00'),
(310, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-03 07:45:05'),
(311, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-07 11:41:09'),
(312, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-07 11:46:33'),
(313, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-07 11:55:33'),
(314, 'cj@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-07 13:35:36'),
(315, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-07 13:35:41'),
(316, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-07 13:41:20'),
(317, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-07 13:44:48'),
(318, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-07 13:48:24'),
(319, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-07 14:20:47'),
(320, 'cj@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-07 14:29:59'),
(321, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-07 14:30:01'),
(322, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-07 14:35:37'),
(323, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-07 15:28:44'),
(324, 'cj2@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-07 15:29:19'),
(325, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-07 15:29:26'),
(326, 'cj2@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-07 15:29:35'),
(327, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-07 15:29:37'),
(328, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-07 15:29:50'),
(329, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-07 15:31:59'),
(330, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-07 16:20:29'),
(331, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-07 16:35:22'),
(332, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-07 16:48:21'),
(333, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-07 16:54:38'),
(334, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-07 17:03:38'),
(335, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-07 17:10:53'),
(336, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-07 17:19:56'),
(337, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-07 17:24:06'),
(338, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-07 17:42:07'),
(339, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 11:17:17'),
(340, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 11:36:08'),
(341, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 11:43:35'),
(342, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 11:51:01'),
(343, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 12:00:29'),
(344, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 12:02:38'),
(345, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 12:07:52'),
(346, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 12:16:00'),
(347, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 12:20:36'),
(348, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 12:31:27'),
(349, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 12:41:34'),
(350, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 12:48:45'),
(351, 'cj@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 13:13:24'),
(352, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 13:13:32'),
(353, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 13:19:41'),
(354, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 13:24:37'),
(355, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 13:34:08'),
(356, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 13:40:56'),
(357, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 14:01:41'),
(358, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 14:05:55'),
(359, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 14:08:08'),
(360, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 14:11:20'),
(361, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 14:34:50'),
(362, 'cj@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 15:24:18'),
(363, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 15:24:27'),
(364, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 15:51:57'),
(365, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 16:00:56'),
(366, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 16:13:45'),
(367, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 16:20:26'),
(368, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 16:23:59'),
(369, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 16:32:08'),
(370, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 16:34:43'),
(371, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 16:37:34'),
(372, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 16:38:04'),
(373, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 16:43:22'),
(374, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 16:44:15'),
(375, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 16:51:27'),
(376, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 16:59:51'),
(377, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 17:04:12'),
(378, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 17:11:40'),
(379, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 17:11:48'),
(380, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 17:35:14'),
(381, 'cj@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 17:36:23'),
(382, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 17:36:28'),
(383, 'cj@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 17:40:37'),
(384, 'cj@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 17:40:42'),
(385, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 17:40:46'),
(386, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 17:41:58'),
(387, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 17:47:06'),
(388, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 18:04:17'),
(389, 'cj2@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 18:26:12'),
(390, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 18:26:18'),
(391, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-08 18:27:03'),
(392, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 05:50:30'),
(393, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 06:00:56'),
(394, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 06:18:02'),
(395, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 07:12:09'),
(396, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 07:44:27'),
(397, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 07:48:52'),
(398, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 07:50:24'),
(399, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 07:53:00'),
(400, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 07:54:41'),
(401, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 07:56:09'),
(402, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 07:56:18'),
(403, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 07:57:34'),
(404, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 07:58:21'),
(405, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 07:59:30'),
(406, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 08:01:50'),
(407, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 08:02:37'),
(408, 'cj3@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 08:04:29'),
(409, 'cj3@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 08:04:32'),
(410, 'cj3@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 08:04:36'),
(411, 'cj3@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 08:04:46'),
(412, 'cj3@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 08:04:49'),
(413, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 08:29:59'),
(414, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 09:40:48'),
(415, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 09:41:12'),
(416, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 10:54:05'),
(417, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 11:02:50'),
(418, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 11:08:18'),
(419, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 11:08:36'),
(420, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 11:38:34'),
(421, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 11:40:39'),
(422, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 11:47:18'),
(423, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 11:59:03'),
(424, 'cj3@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 11:59:24'),
(425, 'cj3@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 11:59:25'),
(426, 'cj3@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 11:59:30'),
(427, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 12:06:48'),
(428, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 12:19:15'),
(429, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 12:56:32'),
(430, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 13:09:01'),
(431, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 13:13:43'),
(432, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 13:14:19'),
(433, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 13:17:45'),
(434, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 13:33:59'),
(435, 'cj@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 16:57:32'),
(436, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 16:57:35'),
(437, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 17:25:06'),
(438, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 17:32:28'),
(439, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 17:36:58'),
(440, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 17:39:49'),
(441, 'cj3@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-09 17:40:23'),
(442, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-10 08:51:29'),
(443, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-10 15:40:36'),
(444, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-10 15:53:55'),
(445, 'cj3@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-10 15:54:10'),
(446, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-10 15:54:19'),
(447, 'cj@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-11 07:25:37'),
(448, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-11 07:25:39'),
(449, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-11 07:39:39'),
(450, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-11 07:39:40'),
(451, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-11 07:39:40'),
(452, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-11 07:47:01'),
(453, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-11 07:57:35'),
(454, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-11 08:08:32'),
(455, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-11 08:22:56'),
(456, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-11 08:35:25'),
(457, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-11 08:39:57'),
(458, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-11 14:19:19'),
(459, 'cj@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-13 11:35:35'),
(460, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-13 11:35:41'),
(461, 'cj2@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-13 11:47:54'),
(462, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 05:55:15'),
(463, 'cj@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 06:13:48'),
(464, 'christianjaymamaril25@gmail.com', 1, 'success', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 06:14:20'),
(465, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 06:52:10'),
(466, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 06:53:22'),
(467, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 06:55:45'),
(468, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 06:55:58'),
(469, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 06:56:15'),
(470, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 07:00:04'),
(471, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 07:00:22'),
(472, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 07:00:48'),
(473, 'christianmamaril025@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 07:02:18'),
(474, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 07:02:32'),
(475, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 07:07:53'),
(476, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 07:08:03'),
(477, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 07:17:46'),
(478, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 07:28:31'),
(479, 'christianjaymamaril25@gmail.com', 0, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 07:32:30'),
(480, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 07:34:22'),
(481, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 07:36:37'),
(482, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 07:37:11'),
(483, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 07:38:14'),
(484, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 07:39:31'),
(485, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 07:40:55'),
(486, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 07:43:42'),
(487, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 07:44:06'),
(488, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 07:44:16'),
(489, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 07:45:12'),
(490, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 07:46:12'),
(491, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 07:47:18'),
(492, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 07:49:11'),
(493, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 07:52:34'),
(494, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 07:52:51'),
(495, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 07:53:08'),
(496, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 07:53:30'),
(497, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 07:54:00'),
(498, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 07:55:57'),
(499, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 07:58:52'),
(500, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 07:59:56'),
(501, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 08:00:32'),
(502, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 08:02:35'),
(503, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 08:03:21'),
(504, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 08:03:44'),
(505, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 08:04:17'),
(506, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 08:04:32'),
(507, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 08:05:01'),
(508, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 08:05:16'),
(509, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 08:05:38'),
(510, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 08:06:08'),
(511, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 08:06:28'),
(512, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 08:07:18'),
(513, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 08:09:25'),
(514, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 08:10:27'),
(515, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 08:10:42'),
(516, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 08:11:18'),
(517, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 08:12:57'),
(518, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 08:15:34'),
(519, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 08:16:32'),
(520, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 08:20:00'),
(521, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 08:20:11'),
(522, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 08:20:18'),
(523, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 08:24:17'),
(524, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 08:25:21'),
(525, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 08:55:59'),
(526, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 08:56:59'),
(527, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 08:57:33'),
(528, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 08:59:44'),
(529, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:02:42'),
(530, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:05:11'),
(531, 'christianjaymamaril25@gmail.com', 0, 'invalid_password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:05:57'),
(532, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:06:07'),
(533, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:07:31'),
(534, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:11:42'),
(535, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:12:56'),
(536, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:16:35'),
(537, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:17:20'),
(538, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:17:42'),
(539, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:18:13'),
(540, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:22:47'),
(541, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:25:02'),
(542, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:26:03'),
(543, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:27:26'),
(544, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:28:52'),
(545, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:29:08'),
(546, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:30:56');
INSERT INTO `login_audit` (`id`, `email`, `success`, `reason`, `ip_address`, `user_agent`, `created_at`) VALUES
(547, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:31:12'),
(548, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:31:58'),
(549, 'christianjaymamaril25@gmail.com', 0, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:32:39'),
(550, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:33:15'),
(551, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:33:32'),
(552, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:35:57'),
(553, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:36:13'),
(554, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:37:30'),
(555, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:37:54'),
(556, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:38:14'),
(557, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:38:57'),
(558, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:39:17'),
(559, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:42:05'),
(560, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:43:59'),
(561, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:46:01'),
(562, 'christianjaymamaril25@gmail.com', 0, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:46:06'),
(563, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 09:46:54'),
(564, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 10:00:25'),
(565, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 10:31:58'),
(566, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 10:38:59'),
(567, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 10:39:13'),
(568, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 11:42:11'),
(569, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 11:42:24'),
(570, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 11:57:28'),
(571, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 11:57:39'),
(572, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 12:03:17'),
(573, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 12:03:29'),
(574, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 12:20:19'),
(575, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 12:20:29'),
(576, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 12:33:49'),
(577, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 12:33:58'),
(578, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 12:44:07'),
(579, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 12:44:20'),
(580, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 12:52:41'),
(581, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 12:52:51'),
(582, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 13:02:23'),
(583, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 13:02:33'),
(584, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 13:12:11'),
(585, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 13:12:25'),
(586, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 13:19:26'),
(587, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 13:19:41'),
(588, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 13:37:58'),
(589, 'christianjaymamaril25@gmail.com', 1, '', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36', '2026-08-14 13:38:10');

-- --------------------------------------------------------

--
-- Table structure for table `pending_orders`
--

CREATE TABLE `pending_orders` (
  `id` int(11) NOT NULL,
  `order_no` varchar(30) NOT NULL,
  `customer_name` varchar(150) DEFAULT NULL,
  `customer_contact` varchar(50) DEFAULT NULL,
  `customer_email` varchar(255) DEFAULT NULL COMMENT 'Optional - customer_contact (SMS) is still the required channel',
  `notes` varchar(255) DEFAULT NULL,
  `payment_method` enum('cash') NOT NULL DEFAULT 'cash' COMMENT 'Cash only for now - collected at the counter on completion',
  `promotion_id` int(11) DEFAULT NULL,
  `subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `net_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `vat_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `promotion_name` varchar(150) DEFAULT NULL,
  `total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `item_count` int(11) NOT NULL DEFAULT 0,
  `status` enum('pending','preparing','ready','completed','cancelled') NOT NULL DEFAULT 'pending',
  `cancelled_by` enum('staff','customer') DEFAULT NULL,
  `cancellation_reason` varchar(255) DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `processed_by_email` varchar(255) DEFAULT NULL,
  `processed_at` datetime DEFAULT NULL,
  `confirmed_at` timestamp NULL DEFAULT NULL COMMENT 'When staff acknowledged this order as received/preparing - separate from processed_at (complete/cancel).',
  `confirmed_by_email` varchar(255) DEFAULT NULL COMMENT 'Staff who marked this order as preparing.',
  `ready_at` timestamp NULL DEFAULT NULL COMMENT 'When staff marked this ready for pickup - between confirmed_at (preparing) and processed_at (completed).',
  `ready_by_email` varchar(255) DEFAULT NULL COMMENT 'Staff who marked this ready for pickup.',
  `sale_id` int(11) DEFAULT NULL COMMENT 'set once processed - links to the resulting sales row',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pending_orders`
--

INSERT INTO `pending_orders` (`id`, `order_no`, `customer_name`, `customer_contact`, `customer_email`, `notes`, `payment_method`, `promotion_id`, `subtotal`, `discount`, `net_amount`, `vat_amount`, `promotion_name`, `total`, `item_count`, `status`, `cancelled_by`, `cancellation_reason`, `cancelled_at`, `processed_by_email`, `processed_at`, `confirmed_at`, `confirmed_by_email`, `ready_at`, `ready_by_email`, `sale_id`, `created_at`) VALUES
(1, 'ORD20260727-00001', 'romeo', '09212312123', NULL, NULL, 'cash', 1, 110.00, 11.00, 0.00, 0.00, 'Storewide Sale', 99.00, 2, 'completed', NULL, NULL, NULL, 'cj@gmail.com', '2026-07-27 22:11:09', NULL, NULL, NULL, NULL, 8, '2026-07-27 14:10:42'),
(2, 'ORD20260727-00002', 'romeo', '09212312123', NULL, NULL, 'cash', NULL, 262.00, 40.60, 197.68, 23.72, 'Multiple promotions', 221.40, 2, 'completed', NULL, NULL, NULL, 'cj2@gmail.com', '2026-07-31 18:18:02', NULL, NULL, NULL, NULL, 12, '2026-07-27 15:57:08'),
(3, 'ORD20260727-00003', 'romeo', '09212312123', NULL, NULL, 'cash', NULL, 262.00, 40.60, 197.68, 23.72, 'Multiple promotions', 221.40, 2, 'completed', NULL, NULL, NULL, 'cj@gmail.com', '2026-08-01 15:32:00', NULL, NULL, NULL, NULL, 16, '2026-07-27 15:58:12'),
(4, 'ORD20260801-00004', 'romeo', NULL, NULL, NULL, 'cash', NULL, 340.00, 0.00, 303.57, 36.43, NULL, 340.00, 2, 'cancelled', NULL, NULL, NULL, 'cj@gmail.com', '2026-08-02 02:03:07', '2026-08-01 17:50:27', 'cj@gmail.com', NULL, NULL, NULL, '2026-07-31 16:21:05'),
(5, 'ORD20260801-00005', 'romeo', '09859175171', NULL, NULL, 'cash', NULL, 430.00, 0.00, 383.93, 46.07, NULL, 430.00, 2, 'cancelled', NULL, NULL, NULL, 'cj@gmail.com', '2026-08-02 02:03:22', '2026-08-01 18:02:07', 'cj@gmail.com', NULL, NULL, NULL, '2026-07-31 16:52:04'),
(6, 'ORD20260801-00006', 'romeo', '09212312123', 'christianmamaril002@gmail.com', NULL, 'cash', NULL, 430.00, 0.00, 383.93, 46.07, NULL, 430.00, 2, 'completed', NULL, NULL, NULL, 'cj@gmail.com', '2026-08-02 02:02:26', '2026-08-01 18:02:01', 'cj@gmail.com', NULL, NULL, 18, '2026-07-31 17:03:20'),
(7, 'ORD20260801-00007', 'romeo', '09212312123', 'christianmamaril025@gmail.com', NULL, 'cash', 13, 262.00, 21.60, 214.64, 25.76, 'Near Expiration Clearance', 240.40, 2, 'completed', NULL, NULL, NULL, 'cj@gmail.com', '2026-08-03 00:17:45', '2026-08-02 14:05:58', 'cj@gmail.com', '2026-08-02 14:06:08', 'cj@gmail.com', 20, '2026-07-31 17:05:10'),
(8, 'ORD20260801-00008', 'romeo', '09212312123', 'christianmamaril002@gmail.com', NULL, 'cash', NULL, 340.00, 0.00, 303.57, 36.43, NULL, 340.00, 2, 'completed', NULL, NULL, NULL, 'cj@gmail.com', '2026-08-03 00:18:56', '2026-08-02 14:02:48', 'cj@gmail.com', '2026-08-02 14:05:22', 'cj@gmail.com', 21, '2026-08-01 05:53:02'),
(9, 'ORD20260801-00009', 'romeo', '09212312123', 'christianmamaril002@gmail.com', NULL, 'cash', NULL, 340.00, 0.00, 303.57, 36.43, NULL, 340.00, 2, 'completed', NULL, NULL, NULL, 'cj@gmail.com', '2026-08-01 15:35:58', NULL, NULL, NULL, NULL, 17, '2026-08-01 07:29:13'),
(10, 'ORD20260802-00010', 'romeo', '09123456789', 'christianmamaril002@gmail.com', NULL, 'cash', NULL, 315.00, 0.00, 281.25, 33.75, NULL, 315.00, 2, 'completed', NULL, NULL, NULL, 'cj@gmail.com', '2026-08-02 22:03:02', '2026-08-02 14:02:18', 'cj@gmail.com', NULL, NULL, 19, '2026-08-02 14:00:31'),
(11, 'ORD20260802-00011', 'romeo', '09123456789', 'christianmamaril025@gmail.com', NULL, 'cash', NULL, 315.00, 0.00, 281.25, 33.75, NULL, 315.00, 2, 'completed', NULL, NULL, NULL, 'cj@gmail.com', '2026-08-03 00:20:05', '2026-08-02 14:07:02', 'cj@gmail.com', '2026-08-02 15:54:51', 'cj@gmail.com', 22, '2026-08-02 14:06:41'),
(12, 'ORD20260802-00012', 'romeo', '09123456789', 'christianmamaril002@gmail.com', NULL, 'cash', 28, 262.00, 36.00, 201.79, 24.21, 'Clearance Deal — Buldak Hot Chicken Ramen', 226.00, 2, 'completed', NULL, NULL, NULL, 'cj@gmail.com', '2026-08-03 00:20:35', '2026-08-02 14:13:24', 'cj@gmail.com', '2026-08-02 14:13:36', 'cj@gmail.com', 23, '2026-08-02 14:13:07'),
(13, 'ORD20260802-00013', 'romeo', '09123456789', 'christianmamaril002@gmail.com', NULL, 'cash', NULL, 445.00, 0.00, 397.32, 47.68, NULL, 445.00, 2, 'completed', NULL, NULL, NULL, 'cj@gmail.com', '2026-08-03 00:27:32', '2026-08-02 16:09:01', 'cj@gmail.com', '2026-08-02 16:09:08', 'cj@gmail.com', 24, '2026-08-02 15:55:18'),
(14, 'ORD20260803-00014', 'romeo', '09123456789', 'christianmamaril002@gmail.com', NULL, 'cash', NULL, 315.00, 0.00, 281.25, 33.75, NULL, 315.00, 2, 'completed', NULL, NULL, NULL, 'cj@gmail.com', '2026-08-03 00:33:57', '2026-08-02 16:33:44', 'cj@gmail.com', '2026-08-02 16:33:48', 'cj@gmail.com', 26, '2026-08-02 16:32:57'),
(15, 'ORD20260803-00015', 'romeo', '09123456789', 'christianmamaril002@gmail.com', NULL, 'cash', NULL, 445.00, 0.00, 397.32, 47.68, NULL, 445.00, 2, 'completed', NULL, NULL, NULL, 'cj@gmail.com', '2026-08-03 00:34:55', '2026-08-02 16:34:40', 'cj@gmail.com', '2026-08-02 16:34:46', 'cj@gmail.com', 27, '2026-08-02 16:34:25'),
(16, 'ORD20260803-00016', 'romeo', '09123456789', 'christianmamaril002@gmail.com', NULL, 'cash', NULL, 595.00, 0.00, 531.25, 63.75, NULL, 595.00, 3, 'completed', NULL, NULL, NULL, 'cj@gmail.com', '2026-08-03 00:35:56', '2026-08-02 16:35:35', 'cj@gmail.com', '2026-08-02 16:35:40', 'cj@gmail.com', 28, '2026-08-02 16:35:28'),
(17, 'ORD20260803-00017', 'romeo', '09123456789', 'christianmamaril002@gmail.com', NULL, 'cash', NULL, 415.00, 0.00, 370.54, 44.46, NULL, 415.00, 2, 'completed', NULL, NULL, NULL, 'cj@gmail.com', '2026-08-03 00:37:07', '2026-08-02 16:36:55', 'cj@gmail.com', '2026-08-02 16:37:00', 'cj@gmail.com', 29, '2026-08-02 16:36:39'),
(18, 'ORD20260803-00018', 'james', '09123456789', 'christianmamaril025@gmail.com', NULL, 'cash', NULL, 165.00, 0.00, 147.32, 17.68, NULL, 165.00, 1, 'completed', NULL, NULL, NULL, 'cj@gmail.com', '2026-08-03 00:39:36', '2026-08-02 16:39:20', 'cj@gmail.com', '2026-08-02 16:39:25', 'cj@gmail.com', 30, '2026-08-02 16:39:13'),
(19, 'ORD20260803-00019', 'juan', '09123456789', 'christianmamaril025@gmail.com', NULL, 'cash', NULL, 315.00, 0.00, 281.25, 33.75, NULL, 315.00, 2, 'completed', NULL, NULL, NULL, 'cj@gmail.com', '2026-08-03 00:44:33', '2026-08-02 16:44:19', 'cj@gmail.com', '2026-08-02 16:44:24', 'cj@gmail.com', 32, '2026-08-02 16:44:13'),
(20, 'ORD20260803-00020', 'james', '09123456789', 'christianmamaril025@gmail.com', NULL, 'cash', NULL, 315.00, 0.00, 281.25, 33.75, NULL, 315.00, 2, 'completed', NULL, NULL, NULL, 'cj@gmail.com', '2026-08-03 00:45:39', '2026-08-02 16:45:27', 'cj@gmail.com', '2026-08-02 16:45:32', 'cj@gmail.com', 33, '2026-08-02 16:45:19'),
(21, 'ORD20260803-00021', 'romeo', '09123456789', 'christianmamaril025@gmail.com', NULL, 'cash', NULL, 230.00, 0.00, 205.36, 24.64, NULL, 230.00, 2, 'completed', NULL, NULL, NULL, 'cj@gmail.com', '2026-08-03 01:16:34', '2026-08-02 17:16:21', 'cj@gmail.com', '2026-08-02 17:16:27', 'cj@gmail.com', 46, '2026-08-02 17:16:11'),
(22, 'ORD20260803-00022', 'james', '09123456789', 'christianmamaril002@gmail.com', NULL, 'cash', NULL, 295.00, 0.00, 263.39, 31.61, NULL, 295.00, 2, 'completed', NULL, NULL, NULL, 'cj@gmail.com', '2026-08-03 01:20:50', '2026-08-02 17:20:40', 'cj@gmail.com', '2026-08-02 17:20:44', 'cj@gmail.com', 48, '2026-08-02 17:20:33'),
(23, 'ORD20260810-00023', 'kate', '09123456789', 'christianmamaril002@gmail.com', NULL, 'cash', NULL, 295.00, 0.00, 263.39, 31.61, NULL, 295.00, 2, 'cancelled', 'customer', 'Ordered by mistake', '2026-08-10 01:25:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-08-09 16:57:51'),
(24, 'ORD20260810-00024', 'kate', '09123456789', 'christianmamaril002@gmail.com', NULL, 'cash', NULL, 370.00, 0.00, 330.36, 39.64, NULL, 370.00, 2, 'cancelled', 'customer', 'Found it cheaper elsewhere', '2026-08-10 01:38:35', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-08-09 17:37:39');

-- --------------------------------------------------------

--
-- Table structure for table `pending_order_items`
--

CREATE TABLE `pending_order_items` (
  `id` int(11) NOT NULL,
  `pending_order_id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `promotion_id` int(11) DEFAULT NULL,
  `product_name` varchar(150) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `promotion_name` varchar(150) DEFAULT NULL,
  `quantity` int(11) NOT NULL,
  `discount_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `line_total` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pending_order_items`
--

INSERT INTO `pending_order_items` (`id`, `pending_order_id`, `product_id`, `promotion_id`, `product_name`, `unit_price`, `promotion_name`, `quantity`, `discount_amount`, `line_total`) VALUES
(1, 1, 4, 1, 'Nissin Yakisoba Noodles', 60.00, 'Storewide Sale', 1, 6.00, 54.00),
(2, 1, 9, 1, 'Milkis Soda Can', 50.00, 'Storewide Sale', 1, 5.00, 45.00),
(3, 2, 2, 2, 'Buldak Hot Chicken Ramen', 72.00, 'Near Expiration Clearance', 1, 21.60, 50.40),
(4, 2, 21, 1, 'Cabbage Kimchi 500g', 190.00, 'Storewide Sale', 1, 19.00, 171.00),
(5, 3, 21, 1, 'Cabbage Kimchi 500g', 190.00, 'Storewide Sale', 1, 19.00, 171.00),
(6, 3, 2, 2, 'Buldak Hot Chicken Ramen', 72.00, 'Near Expiration Clearance', 1, 21.60, 50.40),
(7, 4, 8, NULL, 'Choco Pie 12pk', 150.00, NULL, 1, 0.00, 150.00),
(8, 4, 21, NULL, 'Cabbage Kimchi 500g', 190.00, NULL, 1, 0.00, 190.00),
(9, 5, 8, NULL, 'Choco Pie 12pk', 150.00, NULL, 1, 0.00, 150.00),
(10, 5, 17, NULL, 'Frozen Mandu Dumplings 1kg', 280.00, NULL, 1, 0.00, 280.00),
(11, 6, 8, NULL, 'Choco Pie 12pk', 150.00, NULL, 1, 0.00, 150.00),
(12, 6, 17, NULL, 'Frozen Mandu Dumplings 1kg', 280.00, NULL, 1, 0.00, 280.00),
(13, 7, 2, 13, 'Buldak Hot Chicken Ramen', 72.00, 'Near Expiration Clearance', 1, 21.60, 50.40),
(14, 7, 21, NULL, 'Cabbage Kimchi 500g', 190.00, NULL, 1, 0.00, 190.00),
(15, 8, 8, NULL, 'Choco Pie 12pk', 150.00, NULL, 1, 0.00, 150.00),
(16, 8, 21, NULL, 'Cabbage Kimchi 500g', 190.00, NULL, 1, 0.00, 190.00),
(17, 9, 21, NULL, 'Cabbage Kimchi 500g', 190.00, NULL, 1, 0.00, 190.00),
(18, 9, 8, NULL, 'Choco Pie 12pk', 150.00, NULL, 1, 0.00, 150.00),
(19, 10, 8, NULL, 'Choco Pie 12pk', 150.00, NULL, 1, 0.00, 150.00),
(20, 10, 19, NULL, 'Frozen Gyoza 500g', 165.00, NULL, 1, 0.00, 165.00),
(21, 11, 8, NULL, 'Choco Pie 12pk', 150.00, NULL, 1, 0.00, 150.00),
(22, 11, 19, NULL, 'Frozen Gyoza 500g', 165.00, NULL, 1, 0.00, 165.00),
(23, 12, 21, NULL, 'Cabbage Kimchi 500g', 190.00, NULL, 1, 0.00, 190.00),
(24, 12, 2, 28, 'Buldak Hot Chicken Ramen', 72.00, 'Clearance Deal — Buldak Hot Chicken Ramen', 1, 36.00, 36.00),
(25, 13, 19, NULL, 'Frozen Gyoza 500g', 165.00, NULL, 1, 0.00, 165.00),
(26, 13, 17, NULL, 'Frozen Mandu Dumplings 1kg', 280.00, NULL, 1, 0.00, 280.00),
(27, 14, 8, NULL, 'Choco Pie 12pk', 150.00, NULL, 1, 0.00, 150.00),
(28, 14, 19, NULL, 'Frozen Gyoza 500g', 165.00, NULL, 1, 0.00, 165.00),
(29, 15, 19, NULL, 'Frozen Gyoza 500g', 165.00, NULL, 1, 0.00, 165.00),
(30, 15, 17, NULL, 'Frozen Mandu Dumplings 1kg', 280.00, NULL, 1, 0.00, 280.00),
(31, 16, 8, NULL, 'Choco Pie 12pk', 150.00, NULL, 1, 0.00, 150.00),
(32, 16, 19, NULL, 'Frozen Gyoza 500g', 165.00, NULL, 1, 0.00, 165.00),
(33, 16, 17, NULL, 'Frozen Mandu Dumplings 1kg', 280.00, NULL, 1, 0.00, 280.00),
(34, 17, 17, NULL, 'Frozen Mandu Dumplings 1kg', 280.00, NULL, 1, 0.00, 280.00),
(35, 17, 18, NULL, 'Frozen Tteokbokki Rice Cake', 135.00, NULL, 1, 0.00, 135.00),
(36, 18, 19, NULL, 'Frozen Gyoza 500g', 165.00, NULL, 1, 0.00, 165.00),
(37, 19, 19, NULL, 'Frozen Gyoza 500g', 165.00, NULL, 1, 0.00, 165.00),
(38, 19, 8, NULL, 'Choco Pie 12pk', 150.00, NULL, 1, 0.00, 150.00),
(39, 20, 19, NULL, 'Frozen Gyoza 500g', 165.00, NULL, 1, 0.00, 165.00),
(40, 20, 8, NULL, 'Choco Pie 12pk', 150.00, NULL, 1, 0.00, 150.00),
(41, 21, 5, NULL, 'Honey Butter Chips', 85.00, NULL, 1, 0.00, 85.00),
(42, 21, 20, NULL, 'Instant Japchae Kit', 145.00, NULL, 1, 0.00, 145.00),
(43, 22, 5, NULL, 'Honey Butter Chips', 85.00, NULL, 1, 0.00, 85.00),
(44, 22, 13, NULL, 'Gochujang Paste 500g', 210.00, NULL, 1, 0.00, 210.00),
(45, 23, 13, NULL, 'Gochujang Paste 500g', 210.00, NULL, 1, 0.00, 210.00),
(46, 23, 5, NULL, 'Honey Butter Chips', 85.00, NULL, 1, 0.00, 85.00),
(47, 24, 16, NULL, 'Gochugaru Chili Flakes 200g', 160.00, NULL, 1, 0.00, 160.00),
(48, 24, 13, NULL, 'Gochujang Paste 500g', 210.00, NULL, 1, 0.00, 210.00);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `sku` varchar(50) NOT NULL,
  `name` varchar(150) NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `cost` decimal(10,2) DEFAULT NULL,
  `stock_qty` int(11) NOT NULL DEFAULT 0,
  `low_stock_threshold` int(11) NOT NULL DEFAULT 10,
  `unit` varchar(20) NOT NULL DEFAULT 'pcs',
  `expiry_date` date DEFAULT NULL COMMENT 'used by promotion engine to flag Near Expiration + shown on POS product cards',
  `is_superseded` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'set when a newer model/variant replaces this product - drives Replaced by Newer Model promo',
  `image` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `category_id`, `sku`, `name`, `price`, `cost`, `stock_qty`, `low_stock_threshold`, `unit`, `expiry_date`, `is_superseded`, `image`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'RN-001', 'Shin Ramyun Spicy Cup', 65.00, 42.00, 48, 10, 'pcs', '2027-03-24', 0, '/pos/product-images/RN-001.png', 1, '2026-07-27 11:24:53', '2026-08-11 08:39:26'),
(2, 1, 'RN-002', 'Buldak Hot Chicken Ramen', 72.00, 48.00, 0, 10, 'pcs', '2026-08-04', 0, '/pos/product-images/RN-002.png', 1, '2026-07-27 11:24:53', '2026-08-11 08:39:26'),
(3, 1, 'RN-003', 'Jin Ramen Mild', 58.00, 38.00, 31, 10, 'pcs', '2027-05-23', 0, '/pos/product-images/RN-003.png', 1, '2026-07-27 11:24:53', '2026-08-11 08:39:26'),
(4, 1, 'RN-004', 'Nissin Yakisoba Noodles', 60.00, 40.00, 20, 10, 'pcs', '2027-01-23', 0, '/pos/product-images/RN-004.png', 1, '2026-07-27 11:24:53', '2026-08-11 08:39:26'),
(5, 2, 'SN-001', 'Honey Butter Chips', 85.00, 55.00, 29, 10, 'pcs', '2026-11-24', 0, '/pos/product-images/SN-001.png', 1, '2026-07-27 11:24:53', '2026-08-11 08:39:26'),
(6, 2, 'SN-002', 'Pocky Chocolate Sticks', 55.00, 34.00, 5, 10, 'pcs', '2026-08-01', 0, '/pos/product-images/SN-002.png', 1, '2026-07-27 11:24:53', '2026-08-11 08:39:26'),
(7, 2, 'SN-003', 'Melona Bar (Melon)', 40.00, 24.00, 14, 10, 'pcs', '2026-10-25', 0, '/pos/product-images/SN-003.png', 1, '2026-07-27 11:24:53', '2026-08-13 11:48:54'),
(8, 2, 'SN-004', 'Choco Pie 12pk', 150.00, 98.00, 0, 10, 'pcs', '2027-02-12', 0, '/pos/product-images/SN-004.png', 1, '2026-07-27 11:24:53', '2026-08-11 08:39:26'),
(9, 3, 'BV-001', 'Milkis Soda Can', 50.00, 30.00, 201, 10, 'pcs', '2027-07-27', 0, '/pos/product-images/BV-001.png', 1, '2026-07-27 11:24:53', '2026-08-13 11:48:54'),
(10, 3, 'BV-002', 'Pocari Sweat 500ml', 55.00, 34.00, 201, 10, 'pcs', '2026-12-24', 0, '/pos/product-images/BV-002.png', 1, '2026-07-27 11:24:53', '2026-08-11 08:39:26'),
(11, 3, 'BV-003', 'Barley Tea (Boricha)', 48.00, 28.00, 201, 10, 'pcs', '2027-04-23', 0, '/pos/product-images/BV-003.png', 1, '2026-07-27 11:24:53', '2026-08-11 08:39:26'),
(12, 3, 'BV-004', 'Ramune Original 200ml', 65.00, 40.00, 201, 10, 'pcs', '2027-06-22', 0, '/pos/product-images/BV-004.png', 1, '2026-07-27 11:24:53', '2026-08-11 08:39:26'),
(13, 4, 'SC-001', 'Gochujang Paste 500g', 210.00, 140.00, 15, 10, 'pcs', '2027-08-31', 0, '/pos/product-images/SC-001.png', 1, '2026-07-27 11:24:53', '2026-08-11 08:39:26'),
(14, 4, 'SC-002', 'Soy Sauce (Sempio) 500ml', 120.00, 78.00, 24, 10, 'pcs', '2027-08-31', 0, '/pos/product-images/SC-002.png', 1, '2026-07-27 11:24:53', '2026-08-11 08:39:26'),
(15, 4, 'SC-003', 'Sesame Oil 320ml', 180.00, 120.00, 5, 10, 'pcs', '2027-08-31', 0, '/pos/product-images/SC-003.png', 1, '2026-07-27 11:24:53', '2026-08-11 08:39:26'),
(16, 4, 'SC-004', 'Gochugaru Chili Flakes 200g', 160.00, 105.00, 12, 10, 'pcs', '2027-08-31', 0, '/pos/product-images/SC-004.png', 1, '2026-07-27 11:24:53', '2026-08-11 08:39:26'),
(17, 5, 'FZ-001', 'Frozen Mandu Dumplings 1kg', 280.00, 190.00, 200, 10, 'pcs', '2026-12-24', 0, '/pos/product-images/FZ-001.png', 1, '2026-07-27 11:24:53', '2026-08-13 11:48:54'),
(18, 5, 'FZ-002', 'Frozen Tteokbokki Rice Cake', 135.00, 88.00, 0, 10, 'pcs', '2026-07-30', 0, '/pos/product-images/FZ-002.png', 1, '2026-07-27 11:24:53', '2026-08-11 08:39:26'),
(19, 5, 'FZ-003', 'Frozen Gyoza 500g', 165.00, 110.00, 0, 10, 'pcs', '2026-12-24', 0, '/pos/product-images/FZ-003.png', 1, '2026-07-27 11:24:53', '2026-08-11 08:39:26'),
(20, 5, 'FZ-004', 'Instant Japchae Kit', 145.00, 96.00, 14, 10, 'pcs', '2027-04-03', 0, '/pos/product-images/FZ-004.png', 1, '2026-07-27 11:24:53', '2026-08-11 08:39:26'),
(21, 6, 'KM-001', 'Cabbage Kimchi 500g', 190.00, 120.00, 0, 10, 'pcs', '2026-09-25', 0, '/pos/product-images/KM-001.png', 1, '2026-07-27 11:24:53', '2026-08-11 08:39:26'),
(22, 6, 'KM-002', 'Radish Kimchi (Kkakdugi) 400g', 175.00, 112.00, 4, 10, 'pcs', '2026-09-25', 0, '/pos/product-images/KM-002.png', 1, '2026-07-27 11:24:53', '2026-08-11 08:39:26'),
(23, 6, 'KM-003', 'Pickled Radish (Danmuji) 300g', 95.00, 60.00, 21, 10, 'pcs', '2026-10-25', 0, '/pos/product-images/KM-003.png', 1, '2026-07-27 11:24:53', '2026-08-11 08:39:26'),
(24, 6, 'KM-004', 'Seasoned Seaweed (Gim) 20pk', 80.00, 50.00, 28, 10, 'pcs', '2027-01-23', 0, '/pos/product-images/KM-004.png', 1, '2026-07-27 11:24:53', '2026-08-11 08:39:26');

-- --------------------------------------------------------

--
-- Table structure for table `promotions`
--

CREATE TABLE `promotions` (
  `id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `reason` enum('manual','near_expiration','slow_selling','replaced_model','seasonal_event') NOT NULL DEFAULT 'manual',
  `promo_type` enum('percent','buy1take1','bundle') NOT NULL DEFAULT 'percent' COMMENT 'percent = plain % off. buy1take1 = buy_qty get get_qty at get_discount_percent off. bundle = fixed bundle_price for the linked products together.',
  `auto_generated` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = owned/maintained by the promotion engine scan (products.php -> Run Analytics Scan). Manual edits to these are overwritten on the next scan.',
  `ai_generated` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = created by the Gemini seasonal-scan (promotion_ai_engine.php), same overwrite-on-rescan ownership as auto_generated.',
  `scope` enum('storewide','product') NOT NULL DEFAULT 'storewide',
  `discount_percent` decimal(5,2) NOT NULL COMMENT 'e.g. 10.00 = 10% off',
  `buy_qty` int(11) NOT NULL DEFAULT 1,
  `get_qty` int(11) NOT NULL DEFAULT 0,
  `get_discount_percent` decimal(5,2) NOT NULL DEFAULT 100.00,
  `bundle_price` decimal(10,2) DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `event_name` varchar(100) DEFAULT NULL COMMENT 'Which calendar event (see season_calendar.php) this deal was created for, if any.',
  `starts_at` datetime DEFAULT NULL,
  `ends_at` datetime DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `promotions`
--

INSERT INTO `promotions` (`id`, `name`, `reason`, `promo_type`, `auto_generated`, `ai_generated`, `scope`, `discount_percent`, `buy_qty`, `get_qty`, `get_discount_percent`, `bundle_price`, `notes`, `event_name`, `starts_at`, `ends_at`, `is_active`, `created_at`) VALUES
(28, 'Clearance Deal — Buldak Hot Chicken Ramen', 'near_expiration', 'percent', 1, 1, 'product', 50.00, 1, 0, 100.00, NULL, 'Expiring in two days on August 4th, urgent markdown to clear remaining stock.', NULL, NULL, NULL, 1, '2026-08-01 17:30:14'),
(29, 'Clearance Deal — Ramune Original 200ml', 'slow_selling', 'buy1take1', 1, 1, 'product', 0.00, 1, 1, 100.00, NULL, 'Overstocked with 201 units and zero sales last month, buy one get one free to stimulate demand.', NULL, NULL, NULL, 1, '2026-08-01 17:30:14'),
(30, 'Clearance Deal — Pocari Sweat 500ml', 'slow_selling', 'buy1take1', 1, 1, 'product', 0.00, 1, 1, 100.00, NULL, 'Clear high stock of slow-moving beverage to free up shelf space.', NULL, NULL, NULL, 1, '2026-08-14 13:44:43'),
(31, 'Clearance Deal — Ramune Original 200ml', 'slow_selling', 'buy1take1', 1, 1, 'product', 0.00, 1, 1, 100.00, NULL, 'Promote slow-moving Ramune soda to reduce excess inventory.', NULL, NULL, NULL, 1, '2026-08-14 13:44:43'),
(32, 'Clearance Deal — Gochujang Paste 500g', 'slow_selling', 'percent', 1, 1, 'product', 25.00, 1, 0, 100.00, NULL, 'Discounting slow-moving Korean chili paste to stimulate sales.', NULL, NULL, NULL, 1, '2026-08-14 13:44:44');

-- --------------------------------------------------------

--
-- Table structure for table `promotion_products`
--

CREATE TABLE `promotion_products` (
  `id` int(11) NOT NULL,
  `promotion_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `promotion_products`
--

INSERT INTO `promotion_products` (`id`, `promotion_id`, `product_id`, `created_at`) VALUES
(33, 28, 2, '2026-08-01 17:30:14'),
(34, 29, 12, '2026-08-01 17:30:14'),
(35, 30, 10, '2026-08-14 13:44:43'),
(36, 31, 12, '2026-08-14 13:44:43'),
(37, 32, 13, '2026-08-14 13:44:44');

-- --------------------------------------------------------

--
-- Table structure for table `purchase_requests`
--

CREATE TABLE `purchase_requests` (
  `id` int(11) NOT NULL,
  `requested_by_id` int(11) NOT NULL,
  `batch_id` char(32) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `quantity_requested` int(11) NOT NULL DEFAULT 0,
  `stage` enum('requested','reviewed','sent_to_supplier','delivered','declined') NOT NULL DEFAULT 'requested',
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `reviewed_by_id` int(11) DEFAULT NULL,
  `last_actioned_by_id` int(11) DEFAULT NULL COMMENT 'User who performed the most recent stage transition (review/send/deliver/decline) — see restock-actions.php',
  `reviewed_at` datetime DEFAULT NULL,
  `stock_at_review` int(11) DEFAULT NULL,
  `sent_at` datetime DEFAULT NULL,
  `delivered_at` datetime DEFAULT NULL,
  `quantity_received` int(11) DEFAULT NULL,
  `supplier_note` varchar(255) DEFAULT NULL,
  `decline_reason` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `purchase_requests`
--

INSERT INTO `purchase_requests` (`id`, `requested_by_id`, `batch_id`, `product_id`, `quantity_requested`, `stage`, `status`, `reviewed_by_id`, `last_actioned_by_id`, `reviewed_at`, `stock_at_review`, `sent_at`, `delivered_at`, `quantity_received`, `supplier_note`, `decline_reason`, `created_at`) VALUES
(1, 1, 'c35faa4b80386b0d4e539e185e86ad21', 2, 10, 'delivered', 'fulfilled', 1, NULL, '2026-07-27 02:15:55', 0, '2026-07-27 02:15:57', '2026-07-27 02:16:05', 10, NULL, NULL, '2026-07-27 01:41:08'),
(2, 1, '1a0e69e948ad5ab678ea6b4ee3ff6268', 2, 10, 'delivered', 'fulfilled', 1, NULL, '2026-07-27 02:18:19', 10, '2026-07-27 02:18:27', '2026-07-27 02:18:32', 70, NULL, NULL, '2026-07-27 01:41:28'),
(3, 1, 'a5662648292e6eadd93dc46c1765e82a', 19, 3, 'declined', 'declined', 1, NULL, '2026-07-27 15:38:53', NULL, NULL, NULL, NULL, NULL, 'No reason given.', '2026-07-27 01:45:27'),
(4, 1, 'b371b4a8c0aeceda0fab5807fc9b57e5', 19, 50, 'declined', 'declined', 1, NULL, '2026-07-27 15:38:54', NULL, NULL, NULL, NULL, NULL, 'No reason given.', '2026-07-27 01:47:35'),
(5, 1, 'b371b4a8c0aeceda0fab5807fc9b57e5', 8, 2, 'declined', 'declined', 1, NULL, '2026-07-27 15:38:56', NULL, NULL, NULL, NULL, NULL, 'No reason given.', '2026-07-27 01:47:35'),
(6, 1, '5603fbba8dc17f6e73cc13d312ef4559', 19, 10, 'declined', 'declined', 1, NULL, '2026-07-27 15:38:57', NULL, NULL, NULL, NULL, NULL, 'No reason given.', '2026-07-27 02:11:34'),
(7, 1, '5603fbba8dc17f6e73cc13d312ef4559', 2, 10, 'declined', 'declined', 1, NULL, '2026-07-27 15:38:59', NULL, NULL, NULL, NULL, NULL, 'No reason given.', '2026-07-27 02:11:34'),
(8, 1, '77c93a69c3b09b0246c85a3d5e56f499', 2, 120, 'delivered', 'fulfilled', 1, NULL, '2026-07-27 15:38:08', 80, '2026-07-27 15:38:09', '2026-07-27 15:38:10', 120, NULL, NULL, '2026-07-27 15:37:33'),
(9, 1, '9403fdae91c73a3c95af9e355737c7a0', 2, 1, 'declined', 'declined', 1, NULL, '2026-07-27 15:39:01', NULL, NULL, NULL, NULL, NULL, 'No reason given.', '2026-07-27 15:38:47'),
(10, 1, '37a3a19a9622a316e2cbebd46b471658', 2, 1, 'delivered', 'fulfilled', 1, NULL, '2026-07-27 15:39:16', 200, '2026-07-27 15:39:19', '2026-07-27 15:39:21', 1, NULL, NULL, '2026-07-27 15:39:14'),
(11, 1, '212948604496d77984ddb6746bfd488a', 10, 191, 'delivered', 'fulfilled', 1, NULL, '2026-07-27 19:36:54', 9, '2026-07-27 19:36:56', '2026-07-27 19:36:57', 191, NULL, NULL, '2026-07-27 19:36:50'),
(12, 1, '212948604496d77984ddb6746bfd488a', 12, 180, 'delivered', 'fulfilled', 1, NULL, '2026-07-27 19:36:58', 20, '2026-07-27 19:36:58', '2026-07-27 19:36:58', 180, NULL, NULL, '2026-07-27 19:36:50'),
(13, 1, '1cc74b7a6056be422f109dbd108848bd', 11, 174, 'delivered', 'fulfilled', 1, NULL, '2026-07-30 23:53:13', 26, '2026-07-30 23:53:17', '2026-07-31 00:09:58', 174, NULL, NULL, '2026-07-30 23:46:27'),
(14, 1, '1cc74b7a6056be422f109dbd108848bd', 9, 161, 'delivered', 'fulfilled', 1, NULL, '2026-07-31 00:19:45', 39, '2026-07-31 00:19:46', '2026-07-31 00:19:47', 161, NULL, NULL, '2026-07-30 23:46:27'),
(15, 1, '1cc74b7a6056be422f109dbd108848bd', 10, 1, 'delivered', 'fulfilled', 1, NULL, '2026-07-31 00:19:47', 200, '2026-07-31 00:19:47', '2026-07-31 00:19:48', 1, NULL, NULL, '2026-07-30 23:46:27'),
(16, 1, '1cc74b7a6056be422f109dbd108848bd', 12, 1, 'delivered', 'fulfilled', 1, NULL, '2026-07-31 00:19:48', 200, '2026-07-31 00:19:48', '2026-07-31 00:19:49', 1, NULL, NULL, '2026-07-30 23:46:27'),
(17, 2, 'b009f9ea6e3311d23c8b910ed0811167', 9, 1, 'declined', 'declined', 1, 1, '2026-07-31 22:00:31', 199, '2026-07-31 22:00:17', NULL, NULL, NULL, 'No reason given.', '2026-07-31 17:34:41'),
(18, 2, 'b009f9ea6e3311d23c8b910ed0811167', 11, 1, 'declined', 'declined', 1, 1, '2026-07-31 22:00:33', NULL, NULL, NULL, NULL, NULL, 'No reason given.', '2026-07-31 17:34:41'),
(19, 2, '89957e022af185c6677dbf671bc657be', 9, 1, 'declined', 'declined', 1, 1, '2026-07-31 22:00:33', NULL, NULL, NULL, NULL, NULL, 'No reason given.', '2026-07-31 18:17:10'),
(20, 2, '89957e022af185c6677dbf671bc657be', 11, 1, 'declined', 'declined', 1, 1, '2026-07-31 22:00:34', NULL, NULL, NULL, NULL, NULL, 'No reason given.', '2026-07-31 18:17:10'),
(21, 1, '1fd556573a960e1f40f0a62208117ab0', 9, 1, 'delivered', 'fulfilled', 1, 1, '2026-07-31 22:01:01', 199, '2026-07-31 22:01:13', '2026-07-31 22:01:22', 1, NULL, NULL, '2026-07-31 22:00:57'),
(22, 2, '0333a2a8a742be1c078113bd32ba3c4f', 11, 1, 'delivered', 'fulfilled', 1, 1, '2026-08-08 19:46:04', 200, '2026-08-08 19:46:05', '2026-08-08 19:46:05', 1, NULL, NULL, '2026-07-31 22:25:12'),
(23, 1, '76cf650c5044c57287cd054562b973f5', 9, 1, 'delivered', 'fulfilled', 1, 1, '2026-08-01 15:26:04', 200, '2026-08-01 15:26:24', '2026-08-01 15:26:34', 1, NULL, NULL, '2026-08-01 15:25:13'),
(24, 1, 'fa266985dd85f1acdd7d7c3478f62037', 11, 1, 'delivered', 'fulfilled', 1, 1, '2026-08-08 19:46:05', 201, '2026-08-08 19:46:06', '2026-08-08 19:46:06', 1, NULL, NULL, '2026-08-08 19:45:57'),
(25, 1, 'fa266985dd85f1acdd7d7c3478f62037', 18, 200, 'declined', 'declined', 1, 1, '2026-08-09 00:03:43', NULL, NULL, NULL, NULL, NULL, 'No reason given.', '2026-08-08 19:45:57'),
(26, 1, 'cdd40e22efe1ff4a25535758f3cfa2a5', 17, 200, 'delivered', 'fulfilled', 1, 1, '2026-08-08 20:03:07', 0, '2026-08-08 20:03:08', '2026-08-08 20:03:09', 200, NULL, NULL, '2026-08-08 20:02:59');

-- --------------------------------------------------------

--
-- Table structure for table `reservations`
--

CREATE TABLE `reservations` (
  `id` int(11) NOT NULL,
  `reservation_no` varchar(30) NOT NULL,
  `customer_name` varchar(150) NOT NULL,
  `customer_contact` varchar(100) DEFAULT NULL,
  `customer_email` varchar(255) DEFAULT NULL COMMENT 'Optional - customer_contact (SMS) is still the required channel',
  `notes` varchar(255) DEFAULT NULL,
  `staff_id` int(11) DEFAULT NULL,
  `staff_email` varchar(255) DEFAULT NULL,
  `payment_method` enum('cash') NOT NULL DEFAULT 'cash' COMMENT 'Cash only for now - collected at the counter on fulfillment',
  `resolved_by_email` varchar(255) DEFAULT NULL COMMENT 'Staff who fulfilled or cancelled this reservation at orders.php - separate from staff_email (who created it).',
  `subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `net_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `vat_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `promotion_id` int(11) DEFAULT NULL,
  `promotion_name` varchar(150) DEFAULT NULL,
  `total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `item_count` int(11) NOT NULL DEFAULT 0,
  `status` enum('reserved','preparing','ready','fulfilled','cancelled') NOT NULL DEFAULT 'reserved',
  `cancelled_by` enum('staff','customer') DEFAULT NULL,
  `cancellation_reason` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `fulfilled_at` timestamp NULL DEFAULT NULL,
  `fulfilled_sale_id` int(11) DEFAULT NULL COMMENT 'sales.id this reservation was rung up as, once processed at POS',
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `confirmed_at` timestamp NULL DEFAULT NULL COMMENT 'When staff acknowledged this reservation as received/preparing - separate from fulfilled_at/cancelled_at.',
  `confirmed_by_email` varchar(255) DEFAULT NULL COMMENT 'Staff who marked this reservation as preparing.',
  `ready_at` timestamp NULL DEFAULT NULL COMMENT 'When staff marked this ready for pickup - between confirmed_at (preparing) and fulfilled_at.',
  `ready_by_email` varchar(255) DEFAULT NULL COMMENT 'Staff who marked this ready for pickup.'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reservations`
--

INSERT INTO `reservations` (`id`, `reservation_no`, `customer_name`, `customer_contact`, `customer_email`, `notes`, `staff_id`, `staff_email`, `payment_method`, `resolved_by_email`, `subtotal`, `discount`, `net_amount`, `vat_amount`, `promotion_id`, `promotion_name`, `total`, `item_count`, `status`, `cancelled_by`, `cancellation_reason`, `created_at`, `fulfilled_at`, `fulfilled_sale_id`, `cancelled_at`, `confirmed_at`, `confirmed_by_email`, `ready_at`, `ready_by_email`) VALUES
(1, 'RSV20260727-00001', 'romeo', '09212312123', NULL, NULL, NULL, NULL, 'cash', NULL, 115.00, 22.50, 0.00, 0.00, NULL, 'Multiple promotions', 92.50, 2, 'fulfilled', NULL, NULL, '2026-07-27 14:11:39', '2026-07-27 14:11:56', 9, NULL, NULL, NULL, NULL, NULL),
(2, 'RSV20260727-00002', 'romeo', '09212312123', NULL, NULL, NULL, NULL, 'cash', 'cj@gmail.com', 262.00, 40.60, 197.68, 23.72, NULL, 'Multiple promotions', 221.40, 2, 'fulfilled', NULL, NULL, '2026-07-27 14:54:13', '2026-08-02 16:31:30', 25, NULL, '2026-08-01 17:52:55', 'cj@gmail.com', '2026-08-02 16:31:24', 'cj@gmail.com');

-- --------------------------------------------------------

--
-- Table structure for table `reservation_items`
--

CREATE TABLE `reservation_items` (
  `id` int(11) NOT NULL,
  `reservation_id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `product_name` varchar(150) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `promotion_id` int(11) DEFAULT NULL,
  `promotion_name` varchar(150) DEFAULT NULL,
  `quantity` int(11) NOT NULL,
  `discount_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `line_total` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reservation_items`
--

INSERT INTO `reservation_items` (`id`, `reservation_id`, `product_id`, `product_name`, `unit_price`, `promotion_id`, `promotion_name`, `quantity`, `discount_amount`, `line_total`) VALUES
(1, 1, 4, 'Nissin Yakisoba Noodles', 60.00, 1, 'Storewide Sale', 1, 6.00, 54.00),
(2, 1, 6, 'Pocky Chocolate Sticks', 55.00, 2, 'Near Expiration Clearance', 1, 16.50, 38.50),
(3, 2, 2, 'Buldak Hot Chicken Ramen', 72.00, 2, 'Near Expiration Clearance', 1, 21.60, 50.40),
(4, 2, 21, 'Cabbage Kimchi 500g', 190.00, 1, 'Storewide Sale', 1, 19.00, 171.00);

-- --------------------------------------------------------

--
-- Table structure for table `restock_notifications`
--

CREATE TABLE `restock_notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL COMMENT 'recipient (requester, or a reviewer for new bulk submissions)',
  `request_id` int(11) NOT NULL,
  `stage` varchar(30) NOT NULL,
  `message` varchar(255) NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `restock_notifications`
--

INSERT INTO `restock_notifications` (`id`, `user_id`, `request_id`, `stage`, `message`, `is_read`, `created_at`) VALUES
(1, 1, 7, 'requested', 'Restock request submitted — awaiting review.', 1, '2026-07-24 21:09:35'),
(2, 1, 8, 'requested', 'Restock request submitted — awaiting review.', 1, '2026-07-24 21:09:35'),
(3, 1, 9, 'requested', 'Restock request submitted — awaiting review.', 1, '2026-07-24 21:09:35'),
(4, 1, 10, 'requested', 'Restock request submitted — awaiting review.', 1, '2026-07-24 21:09:35'),
(5, 1, 7, 'requested', '4 new restock requests submitted: Buldak Hot Chicken Ramen, Frozen Tteokbokki Rice Cake, Frozen Mandu Dumplings 1kg, Radish Kimchi (Kkakdugi) 400g', 1, '2026-07-24 21:09:35'),
(6, 1, 11, 'requested', 'Restock request submitted — awaiting review.', 1, '2026-07-24 23:20:49'),
(7, 1, 12, 'requested', 'Restock request submitted — awaiting review.', 1, '2026-07-24 23:20:49'),
(8, 1, 13, 'requested', 'Restock request submitted — awaiting review.', 1, '2026-07-24 23:20:49'),
(9, 1, 14, 'requested', 'Restock request submitted — awaiting review.', 1, '2026-07-24 23:20:49'),
(10, 1, 11, 'requested', '4 new restock requests submitted: Frozen Mandu Dumplings 1kg, Frozen Tteokbokki Rice Cake, Frozen Gyoza 500g, Choco Pie 12pk', 1, '2026-07-24 23:20:49'),
(11, 1, 15, 'requested', '8 restock requests submitted: Pocari Sweat 500ml, Frozen Mandu Dumplings 1kg, Frozen Tteokbokki Rice Cake, Frozen Gyoza 500g, Buldak Hot Chicken Ramen, Sesame Oil 320ml, Pocky Chocolate Sticks, Choco Pie 12pk', 1, '2026-07-26 12:53:54'),
(12, 1, 15, 'requested', '8 new restock requests submitted: Pocari Sweat 500ml, Frozen Mandu Dumplings 1kg, Frozen Tteokbokki Rice Cake, Frozen Gyoza 500g, Buldak Hot Chicken Ramen, Sesame Oil 320ml, Pocky Chocolate Sticks, Choco Pie 12pk', 1, '2026-07-26 12:53:54'),
(13, 1, 23, 'requested', '1 restock requests submitted: Choco Pie 12pk', 1, '2026-07-26 12:54:09'),
(14, 1, 23, 'requested', '1 new restock requests submitted: Choco Pie 12pk', 1, '2026-07-26 12:54:09'),
(15, 1, 24, 'requested', '4 restock requests submitted: Pocari Sweat 500ml, Frozen Mandu Dumplings 1kg, Frozen Tteokbokki Rice Cake, Frozen Gyoza 500g', 1, '2026-07-26 13:11:39'),
(16, 1, 24, 'requested', '4 new restock requests submitted: Pocari Sweat 500ml, Frozen Mandu Dumplings 1kg, Frozen Tteokbokki Rice Cake, Frozen Gyoza 500g', 1, '2026-07-26 13:11:39'),
(17, 1, 28, 'requested', '3 restock requests submitted: Pocari Sweat 500ml, Frozen Mandu Dumplings 1kg, Frozen Tteokbokki Rice Cake', 1, '2026-07-26 13:34:38'),
(18, 1, 28, 'requested', '3 new restock requests submitted: Pocari Sweat 500ml, Frozen Mandu Dumplings 1kg, Frozen Tteokbokki Rice Cake', 1, '2026-07-26 13:34:38'),
(19, 1, 31, 'requested', '3 restock requests submitted: Pocari Sweat 500ml, Frozen Mandu Dumplings 1kg, Frozen Tteokbokki Rice Cake', 1, '2026-07-26 19:57:11'),
(20, 1, 31, 'requested', '3 new restock requests submitted: Pocari Sweat 500ml, Frozen Mandu Dumplings 1kg, Frozen Tteokbokki Rice Cake', 1, '2026-07-26 19:57:11'),
(21, 1, 34, 'requested', '4 restock requests submitted: Pocari Sweat 500ml, Frozen Mandu Dumplings 1kg, Frozen Tteokbokki Rice Cake, Frozen Gyoza 500g', 1, '2026-07-26 20:01:46'),
(22, 1, 34, 'requested', '4 new restock requests submitted: Pocari Sweat 500ml, Frozen Mandu Dumplings 1kg, Frozen Tteokbokki Rice Cake, Frozen Gyoza 500g', 1, '2026-07-26 20:01:46'),
(23, 1, 38, 'requested', '1 restock requests submitted: Buldak Hot Chicken Ramen', 1, '2026-07-26 20:02:16'),
(24, 1, 38, 'requested', '1 new restock requests submitted: Buldak Hot Chicken Ramen', 1, '2026-07-26 20:02:16'),
(25, 1, 39, 'requested', '2 restock requests submitted: Pocari Sweat 500ml, Buldak Hot Chicken Ramen', 1, '2026-07-26 20:06:36'),
(26, 1, 39, 'requested', '2 new restock requests submitted: Pocari Sweat 500ml, Buldak Hot Chicken Ramen', 1, '2026-07-26 20:06:36'),
(27, 1, 41, 'requested', '2 restock requests submitted: Pocari Sweat 500ml, Buldak Hot Chicken Ramen', 1, '2026-07-26 20:20:46'),
(28, 1, 41, 'requested', '2 new restock requests submitted: Pocari Sweat 500ml, Buldak Hot Chicken Ramen', 1, '2026-07-26 20:20:46'),
(29, 1, 43, 'requested', '1 restock requests submitted: Buldak Hot Chicken Ramen', 1, '2026-07-26 20:21:09'),
(30, 1, 43, 'requested', '1 new restock requests submitted: Buldak Hot Chicken Ramen', 1, '2026-07-26 20:21:09'),
(31, 1, 44, 'requested', '1 restock requests submitted: Buldak Hot Chicken Ramen', 1, '2026-07-27 00:59:33'),
(32, 1, 44, 'requested', '1 new restock requests submitted: Buldak Hot Chicken Ramen', 1, '2026-07-27 00:59:33'),
(33, 1, 45, 'requested', '1 restock requests submitted: Buldak Hot Chicken Ramen', 1, '2026-07-27 01:12:17'),
(34, 1, 45, 'requested', '1 new restock requests submitted: Buldak Hot Chicken Ramen', 1, '2026-07-27 01:12:17'),
(35, 1, 1, 'requested', '1 restock requests submitted: Buldak Hot Chicken Ramen', 1, '2026-07-27 01:41:08'),
(36, 1, 1, 'requested', '1 new restock requests submitted: Buldak Hot Chicken Ramen', 1, '2026-07-27 01:41:08'),
(37, 1, 2, 'requested', '1 restock requests submitted: Buldak Hot Chicken Ramen', 1, '2026-07-27 01:41:28'),
(38, 1, 2, 'requested', '1 new restock requests submitted: Buldak Hot Chicken Ramen', 1, '2026-07-27 01:41:28'),
(39, 1, 3, 'requested', '1 restock requests submitted: Frozen Gyoza 500g', 1, '2026-07-27 01:45:27'),
(40, 1, 3, 'requested', '1 new restock requests submitted: Frozen Gyoza 500g', 1, '2026-07-27 01:45:27'),
(41, 1, 4, 'requested', '2 restock requests submitted: Frozen Gyoza 500g, Choco Pie 12pk', 1, '2026-07-27 01:47:35'),
(42, 1, 4, 'requested', '2 new restock requests submitted: Frozen Gyoza 500g, Choco Pie 12pk', 1, '2026-07-27 01:47:35'),
(43, 1, 6, 'requested', '2 restock requests submitted: Frozen Gyoza 500g, Buldak Hot Chicken Ramen', 1, '2026-07-27 02:11:34'),
(44, 1, 6, 'requested', '2 new restock requests submitted: Frozen Gyoza 500g, Buldak Hot Chicken Ramen', 1, '2026-07-27 02:11:34'),
(45, 1, 1, 'reviewed', 'Restock request reviewed.', 1, '2026-07-27 02:15:55'),
(46, 1, 1, 'sent_to_supplier', 'Restock request sent to supplier.', 1, '2026-07-27 02:15:57'),
(47, 1, 1, 'delivered', 'Restock delivered and stock updated.', 1, '2026-07-27 02:16:05'),
(48, 1, 2, 'reviewed', 'Restock request reviewed.', 1, '2026-07-27 02:18:19'),
(49, 1, 2, 'sent_to_supplier', 'Restock request sent to supplier.', 1, '2026-07-27 02:18:27'),
(50, 1, 2, 'delivered', 'Restock delivered and stock updated.', 1, '2026-07-27 02:18:32'),
(51, 1, 8, 'requested', '1 restock requests submitted: Buldak Hot Chicken Ramen', 1, '2026-07-27 15:37:33'),
(52, 1, 8, 'requested', '1 new restock requests submitted: Buldak Hot Chicken Ramen', 1, '2026-07-27 15:37:33'),
(53, 1, 8, 'reviewed', 'Restock request reviewed.', 1, '2026-07-27 15:38:08'),
(54, 1, 8, 'sent_to_supplier', 'Restock request sent to supplier.', 1, '2026-07-27 15:38:09'),
(55, 1, 8, 'delivered', 'Restock delivered and stock updated.', 1, '2026-07-27 15:38:10'),
(56, 1, 9, 'requested', '1 restock requests submitted: Buldak Hot Chicken Ramen', 1, '2026-07-27 15:38:47'),
(57, 1, 9, 'requested', '1 new restock requests submitted: Buldak Hot Chicken Ramen', 1, '2026-07-27 15:38:47'),
(58, 1, 3, 'declined', 'Restock request declined. Reason: No reason given.', 1, '2026-07-27 15:38:53'),
(59, 1, 4, 'declined', 'Restock request declined. Reason: No reason given.', 1, '2026-07-27 15:38:54'),
(60, 1, 5, 'declined', 'Restock request declined. Reason: No reason given.', 1, '2026-07-27 15:38:56'),
(61, 1, 6, 'declined', 'Restock request declined. Reason: No reason given.', 1, '2026-07-27 15:38:57'),
(62, 1, 7, 'declined', 'Restock request declined. Reason: No reason given.', 1, '2026-07-27 15:38:59'),
(63, 1, 9, 'declined', 'Restock request declined. Reason: No reason given.', 1, '2026-07-27 15:39:01'),
(64, 1, 10, 'requested', '1 restock requests submitted: Buldak Hot Chicken Ramen', 1, '2026-07-27 15:39:14'),
(65, 1, 10, 'requested', '1 new restock requests submitted: Buldak Hot Chicken Ramen', 1, '2026-07-27 15:39:14'),
(66, 1, 10, 'reviewed', 'Restock request reviewed.', 1, '2026-07-27 15:39:16'),
(67, 1, 10, 'sent_to_supplier', 'Restock request sent to supplier.', 1, '2026-07-27 15:39:19'),
(68, 1, 10, 'delivered', 'Restock delivered and stock updated.', 1, '2026-07-27 15:39:21'),
(69, 1, 11, 'requested', '2 restock requests submitted: Pocari Sweat 500ml, Ramune Original 200ml', 1, '2026-07-27 19:36:50'),
(70, 1, 11, 'requested', '2 new restock requests submitted: Pocari Sweat 500ml, Ramune Original 200ml', 1, '2026-07-27 19:36:50'),
(71, 1, 11, 'reviewed', 'Restock request reviewed.', 1, '2026-07-27 19:36:54'),
(72, 1, 11, 'sent_to_supplier', 'Restock request sent to supplier.', 1, '2026-07-27 19:36:56'),
(73, 1, 11, 'delivered', 'Restock delivered and stock updated.', 1, '2026-07-27 19:36:57'),
(74, 1, 12, 'reviewed', 'Restock request reviewed.', 1, '2026-07-27 19:36:58'),
(75, 1, 12, 'sent_to_supplier', 'Restock request sent to supplier.', 1, '2026-07-27 19:36:58'),
(76, 1, 12, 'delivered', 'Restock delivered and stock updated.', 1, '2026-07-27 19:36:58'),
(77, 1, 13, 'requested', '4 restock requests submitted: Barley Tea (Boricha), Milkis Soda Can, Pocari Sweat 500ml, Ramune Original 200ml', 1, '2026-07-30 23:46:27'),
(78, 1, 13, 'requested', '4 new restock requests submitted: Barley Tea (Boricha), Milkis Soda Can, Pocari Sweat 500ml, Ramune Original 200ml', 1, '2026-07-30 23:46:27'),
(79, 1, 13, 'reviewed', 'Restock request reviewed.', 1, '2026-07-30 23:53:13'),
(80, 1, 13, 'sent_to_supplier', 'Restock request sent to supplier.', 1, '2026-07-30 23:53:17'),
(81, 1, 13, 'delivered', 'Restock delivered and stock updated.', 1, '2026-07-31 00:09:58'),
(82, 1, 14, 'reviewed', 'Restock request reviewed.', 1, '2026-07-31 00:19:45'),
(83, 1, 14, 'sent_to_supplier', 'Restock request sent to supplier.', 1, '2026-07-31 00:19:46'),
(84, 1, 14, 'delivered', 'Restock delivered and stock updated.', 1, '2026-07-31 00:19:47'),
(85, 1, 15, 'reviewed', 'Restock request reviewed.', 1, '2026-07-31 00:19:47'),
(86, 1, 15, 'sent_to_supplier', 'Restock request sent to supplier.', 1, '2026-07-31 00:19:47'),
(87, 1, 15, 'delivered', 'Restock delivered and stock updated.', 1, '2026-07-31 00:19:48'),
(88, 1, 16, 'reviewed', 'Restock request reviewed.', 1, '2026-07-31 00:19:48'),
(89, 1, 16, 'sent_to_supplier', 'Restock request sent to supplier.', 1, '2026-07-31 00:19:48'),
(90, 1, 16, 'delivered', 'Restock delivered and stock updated.', 1, '2026-07-31 00:19:49'),
(91, 2, 17, 'requested', '2 restock requests submitted: Milkis Soda Can, Barley Tea (Boricha)', 0, '2026-07-31 17:34:41'),
(92, 1, 17, 'requested', '2 new restock requests submitted: Milkis Soda Can, Barley Tea (Boricha)', 1, '2026-07-31 17:34:41'),
(93, 2, 19, 'requested', '2 restock requests submitted: Milkis Soda Can, Barley Tea (Boricha)', 0, '2026-07-31 18:17:10'),
(94, 1, 19, 'requested', '2 new restock requests submitted: Milkis Soda Can, Barley Tea (Boricha)', 1, '2026-07-31 18:17:10'),
(95, 2, 17, 'reviewed', 'Restock request reviewed.', 0, '2026-07-31 22:00:04'),
(96, 2, 17, 'sent_to_supplier', 'Restock request sent to supplier.', 0, '2026-07-31 22:00:17'),
(97, 2, 17, 'declined', 'Restock request declined. Reason: No reason given.', 0, '2026-07-31 22:00:31'),
(98, 2, 18, 'declined', 'Restock request declined. Reason: No reason given.', 0, '2026-07-31 22:00:33'),
(99, 2, 19, 'declined', 'Restock request declined. Reason: No reason given.', 0, '2026-07-31 22:00:33'),
(100, 2, 20, 'declined', 'Restock request declined. Reason: No reason given.', 0, '2026-07-31 22:00:34'),
(101, 1, 21, 'requested', '1 restock requests submitted: Milkis Soda Can', 1, '2026-07-31 22:00:57'),
(102, 1, 21, 'requested', '1 new restock requests submitted: Milkis Soda Can', 1, '2026-07-31 22:00:57'),
(103, 1, 21, 'reviewed', 'Restock request reviewed.', 1, '2026-07-31 22:01:01'),
(104, 1, 21, 'sent_to_supplier', 'Restock request sent to supplier.', 1, '2026-07-31 22:01:13'),
(105, 1, 21, 'delivered', 'Restock delivered and stock updated.', 1, '2026-07-31 22:01:22'),
(106, 2, 22, 'requested', '1 restock requests submitted: Barley Tea (Boricha)', 0, '2026-07-31 22:25:12'),
(107, 1, 22, 'requested', '1 new restock requests submitted by a Cashier: Barley Tea (Boricha)', 1, '2026-07-31 22:25:12'),
(108, 1, 23, 'requested', '1 restock requests submitted: Milkis Soda Can', 1, '2026-08-01 15:25:13'),
(109, 1, 23, 'requested', '1 new restock requests submitted by a Admin: Milkis Soda Can', 1, '2026-08-01 15:25:13'),
(110, 1, 23, 'reviewed', 'Restock request reviewed.', 1, '2026-08-01 15:26:04'),
(111, 1, 23, 'sent_to_supplier', 'Restock request sent to supplier.', 1, '2026-08-01 15:26:24'),
(112, 1, 23, 'delivered', 'Restock delivered and stock updated.', 1, '2026-08-01 15:26:34'),
(113, 1, 24, 'requested', '2 restock requests submitted: Barley Tea (Boricha), Frozen Tteokbokki Rice Cake', 1, '2026-08-08 19:45:57'),
(114, 1, 24, 'requested', '2 new restock requests submitted by a Admin: Barley Tea (Boricha), Frozen Tteokbokki Rice Cake', 1, '2026-08-08 19:45:57'),
(115, 2, 22, 'reviewed', 'Restock request reviewed.', 0, '2026-08-08 19:46:04'),
(116, 2, 22, 'sent_to_supplier', 'Restock request sent to supplier.', 0, '2026-08-08 19:46:05'),
(117, 2, 22, 'delivered', 'Restock delivered and stock updated.', 0, '2026-08-08 19:46:05'),
(118, 1, 24, 'reviewed', 'Restock request reviewed.', 1, '2026-08-08 19:46:05'),
(119, 1, 24, 'sent_to_supplier', 'Restock request sent to supplier.', 1, '2026-08-08 19:46:06'),
(120, 1, 24, 'delivered', 'Restock delivered and stock updated.', 1, '2026-08-08 19:46:06'),
(121, 1, 26, 'requested', '1 restock requests submitted: Frozen Mandu Dumplings 1kg', 1, '2026-08-08 20:02:59'),
(122, 1, 26, 'requested', '1 new restock requests submitted by a Admin: Frozen Mandu Dumplings 1kg', 1, '2026-08-08 20:02:59'),
(123, 1, 26, 'reviewed', 'Restock request reviewed.', 1, '2026-08-08 20:03:07'),
(124, 1, 26, 'sent_to_supplier', 'Restock request sent to supplier.', 1, '2026-08-08 20:03:08'),
(125, 1, 26, 'delivered', 'Restock delivered and stock updated.', 1, '2026-08-08 20:03:09'),
(126, 1, 25, 'declined', 'Restock request declined. Reason: No reason given.', 0, '2026-08-09 00:03:43');

-- --------------------------------------------------------

--
-- Table structure for table `sales`
--

CREATE TABLE `sales` (
  `id` int(11) NOT NULL,
  `receipt_no` varchar(30) NOT NULL,
  `cashier_id` int(11) DEFAULT NULL,
  `cashier_email` varchar(255) DEFAULT NULL,
  `subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `promotion_id` int(11) DEFAULT NULL,
  `promotion_name` varchar(150) DEFAULT NULL COMMENT 'snapshotted so receipts stay accurate if the promo is later edited/deleted',
  `vatable_sales` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'total net of 12% VAT (total / 1.12) — BIR-style breakdown, prices are VAT-inclusive',
  `vat_amount` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT '12% Philippine standard VAT, backed out of total',
  `total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `amount_received` decimal(10,2) NOT NULL DEFAULT 0.00,
  `change_due` decimal(10,2) NOT NULL DEFAULT 0.00,
  `payment_method` enum('cash','gcash','card') NOT NULL DEFAULT 'cash',
  `item_count` int(11) NOT NULL DEFAULT 0,
  `status` enum('completed','voided') NOT NULL DEFAULT 'completed',
  `void_reason` varchar(255) DEFAULT NULL,
  `voided_by` int(11) DEFAULT NULL,
  `void_approved_by_id` int(11) DEFAULT NULL COMMENT 'Manager/admin who confirmed a cashier-initiated void (see supervisor-verify.php). NULL when the voider was already a manager/admin — no approval needed in that case.',
  `voided_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sales`
--

INSERT INTO `sales` (`id`, `receipt_no`, `cashier_id`, `cashier_email`, `subtotal`, `discount`, `promotion_id`, `promotion_name`, `vatable_sales`, `vat_amount`, `total`, `amount_received`, `change_due`, `payment_method`, `item_count`, `status`, `void_reason`, `voided_by`, `void_approved_by_id`, `voided_at`, `created_at`) VALUES
(1, 'RY-DEMO-00001', NULL, 'cj@gmail.com', 260.00, 0.00, NULL, NULL, 0.00, 0.00, 260.00, 300.00, 40.00, 'cash', 4, 'completed', NULL, NULL, NULL, NULL, '2026-07-25 11:24:53'),
(2, 'RY-DEMO-00002', NULL, 'cj@gmail.com', 143.00, 0.00, NULL, NULL, 0.00, 0.00, 143.00, 200.00, 57.00, 'cash', 3, 'completed', NULL, NULL, NULL, NULL, '2026-07-26 11:24:53'),
(3, 'RY-DEMO-00003', NULL, 'cj@gmail.com', 425.00, 0.00, NULL, NULL, 0.00, 0.00, 425.00, 500.00, 75.00, 'cash', 7, 'completed', NULL, NULL, NULL, NULL, '2026-07-27 11:24:53'),
(4, 'RY20260727-00004', 1, 'cj@gmail.com', 390.40, 39.04, NULL, 'Storewide Sale', 313.71, 37.65, 351.36, 555.00, 203.64, 'cash', 3, 'completed', NULL, NULL, NULL, NULL, '2026-07-27 11:32:59'),
(5, 'RY20260727-00005', 1, 'cj@gmail.com', 94.50, 9.45, NULL, 'Storewide Sale', 75.94, 9.11, 85.05, 800.00, 714.95, 'cash', 1, 'completed', NULL, NULL, NULL, NULL, '2026-07-27 11:44:01'),
(6, 'RY20260727-00006', 1, 'cj@gmail.com', 94.50, 9.45, NULL, 'Storewide Sale', 75.94, 9.11, 85.05, 600.00, 514.95, 'cash', 1, 'completed', NULL, NULL, NULL, NULL, '2026-07-27 11:45:16'),
(7, 'RY20260727-00007', 1, 'cj@gmail.com', 94.50, 9.45, NULL, 'Storewide Sale', 75.94, 9.11, 85.05, 555.00, 469.95, 'cash', 1, 'completed', NULL, NULL, NULL, NULL, '2026-07-27 11:54:19'),
(8, 'RY20260727-00008', 1, 'cj@gmail.com', 110.00, 11.00, NULL, 'Storewide Sale', 0.00, 0.00, 99.00, 444.00, 345.00, 'cash', 2, 'completed', NULL, NULL, NULL, NULL, '2026-07-27 14:11:09'),
(9, 'RY20260727-00009', 1, 'cj@gmail.com', 115.00, 22.50, NULL, 'Multiple promotions', 0.00, 0.00, 92.50, 421.00, 328.50, 'cash', 2, 'completed', NULL, NULL, NULL, NULL, '2026-07-27 14:11:56'),
(10, 'RY20260730-00010', 1, 'cj@gmail.com', 707.00, 176.75, NULL, 'kahit ano', 473.44, 56.81, 530.25, 5000.00, 4469.75, 'cash', 4, 'completed', NULL, NULL, NULL, NULL, '2026-07-30 15:34:30'),
(11, 'RY20260731-00011', 2, 'cj2@gmail.com', 352.00, 88.00, NULL, 'cc', 235.71, 28.29, 264.00, 555.00, 291.00, 'cash', 4, 'completed', NULL, NULL, NULL, NULL, '2026-07-31 09:34:34'),
(12, 'RY20260731-00012', 2, 'cj2@gmail.com', 262.00, 40.60, NULL, 'Multiple promotions', 0.00, 0.00, 221.40, 555.00, 333.60, 'cash', 2, 'completed', NULL, NULL, NULL, NULL, '2026-07-31 10:18:02'),
(13, 'RY20260731-00013', 1, 'cj@gmail.com', 415.00, 0.00, NULL, NULL, 370.54, 44.46, 415.00, 2555.00, 2140.00, 'cash', 2, 'completed', NULL, NULL, NULL, NULL, '2026-07-31 13:58:40'),
(14, 'RY20260731-00014', 1, 'cj@gmail.com', 470.00, 0.00, NULL, NULL, 419.64, 50.36, 470.00, 2555.00, 2085.00, 'cash', 2, 'completed', NULL, NULL, NULL, NULL, '2026-07-31 13:59:37'),
(15, 'RY20260801-00015', 1, 'cj@gmail.com', 415.00, 0.00, NULL, NULL, 370.54, 44.46, 415.00, 500.00, 85.00, 'cash', 2, 'completed', NULL, NULL, NULL, NULL, '2026-08-01 07:22:42'),
(16, 'RY20260801-00016', 1, 'cj@gmail.com', 262.00, 40.60, NULL, 'Multiple promotions', 0.00, 0.00, 221.40, 500.00, 278.60, 'cash', 2, 'completed', NULL, NULL, NULL, NULL, '2026-08-01 07:32:00'),
(17, 'RY20260801-00017', 1, 'cj@gmail.com', 340.00, 0.00, NULL, NULL, 0.00, 0.00, 340.00, 500.00, 160.00, 'cash', 2, 'completed', NULL, NULL, NULL, NULL, '2026-08-01 07:35:58'),
(18, 'RY20260802-00018', 1, 'cj@gmail.com', 430.00, 0.00, NULL, NULL, 0.00, 0.00, 430.00, 500.00, 70.00, 'cash', 2, 'completed', NULL, NULL, NULL, NULL, '2026-08-01 18:02:26'),
(19, 'RY20260802-00019', 1, 'cj@gmail.com', 315.00, 0.00, NULL, NULL, 0.00, 0.00, 315.00, 555.00, 240.00, 'cash', 2, 'completed', NULL, NULL, NULL, NULL, '2026-08-02 14:03:02'),
(20, 'RY20260803-00020', 1, 'cj@gmail.com', 262.00, 21.60, NULL, 'Near Expiration Clearance', 0.00, 0.00, 240.40, 555.00, 314.60, 'cash', 2, 'completed', NULL, NULL, NULL, NULL, '2026-08-02 16:17:45'),
(21, 'RY20260803-00021', 1, 'cj@gmail.com', 340.00, 0.00, NULL, NULL, 0.00, 0.00, 340.00, 555.00, 215.00, 'cash', 2, 'completed', NULL, NULL, NULL, NULL, '2026-08-02 16:18:56'),
(22, 'RY20260803-00022', 1, 'cj@gmail.com', 315.00, 0.00, NULL, NULL, 0.00, 0.00, 315.00, 555.00, 240.00, 'cash', 2, 'completed', NULL, NULL, NULL, NULL, '2026-08-02 16:20:05'),
(23, 'RY20260803-00023', 1, 'cj@gmail.com', 262.00, 36.00, NULL, 'Clearance Deal — Buldak Hot Chicken Ramen', 0.00, 0.00, 226.00, 232.00, 6.00, 'cash', 2, 'completed', NULL, NULL, NULL, NULL, '2026-08-02 16:20:35'),
(24, 'RY20260803-00024', 1, 'cj@gmail.com', 445.00, 0.00, NULL, NULL, 0.00, 0.00, 445.00, 1234.00, 789.00, 'cash', 2, 'completed', NULL, NULL, NULL, NULL, '2026-08-02 16:27:32'),
(25, 'RY20260803-00025', 1, 'cj@gmail.com', 262.00, 40.60, NULL, 'Multiple promotions', 0.00, 0.00, 221.40, 300.00, 78.60, 'cash', 2, 'completed', NULL, NULL, NULL, NULL, '2026-08-02 16:31:30'),
(26, 'RY20260803-00026', 1, 'cj@gmail.com', 315.00, 0.00, NULL, NULL, 0.00, 0.00, 315.00, 555.00, 240.00, 'cash', 2, 'completed', NULL, NULL, NULL, NULL, '2026-08-02 16:33:57'),
(27, 'RY20260803-00027', 1, 'cj@gmail.com', 445.00, 0.00, NULL, NULL, 0.00, 0.00, 445.00, 555.00, 110.00, 'cash', 2, 'completed', NULL, NULL, NULL, NULL, '2026-08-02 16:34:55'),
(28, 'RY20260803-00028', 1, 'cj@gmail.com', 595.00, 0.00, NULL, NULL, 0.00, 0.00, 595.00, 690.00, 95.00, 'cash', 3, 'completed', NULL, NULL, NULL, NULL, '2026-08-02 16:35:56'),
(29, 'RY20260803-00029', 1, 'cj@gmail.com', 415.00, 0.00, NULL, NULL, 0.00, 0.00, 415.00, 555.00, 140.00, 'cash', 2, 'completed', NULL, NULL, NULL, NULL, '2026-08-02 16:37:07'),
(30, 'RY20260803-00030', 1, 'cj@gmail.com', 165.00, 0.00, NULL, NULL, 0.00, 0.00, 165.00, 200.00, 35.00, 'cash', 1, 'completed', NULL, NULL, NULL, NULL, '2026-08-02 16:39:36'),
(31, 'RY20260803-00031', 1, 'cj@gmail.com', 470.00, 0.00, NULL, NULL, 419.64, 50.36, 470.00, 555.00, 85.00, 'cash', 2, 'completed', NULL, NULL, NULL, NULL, '2026-08-02 16:43:19'),
(32, 'RY20260803-00032', 1, 'cj@gmail.com', 315.00, 0.00, NULL, NULL, 0.00, 0.00, 315.00, 400.00, 85.00, 'cash', 2, 'completed', NULL, NULL, NULL, NULL, '2026-08-02 16:44:33'),
(33, 'RY20260803-00033', 1, 'cj@gmail.com', 315.00, 0.00, NULL, NULL, 0.00, 0.00, 315.00, 444.00, 129.00, 'cash', 2, 'completed', NULL, NULL, NULL, NULL, '2026-08-02 16:45:39'),
(34, 'RY20260803-00034', 1, 'cj@gmail.com', 315.00, 0.00, NULL, NULL, 281.25, 33.75, 315.00, 444.00, 129.00, 'cash', 2, 'completed', NULL, NULL, NULL, NULL, '2026-08-02 16:50:36'),
(35, 'RY20260803-00035', 1, 'cj@gmail.com', 300.00, 0.00, NULL, NULL, 267.86, 32.14, 300.00, 444.00, 144.00, 'cash', 2, 'completed', NULL, NULL, NULL, NULL, '2026-08-02 16:52:49'),
(36, 'RY20260803-00036', 1, 'cj@gmail.com', 315.00, 0.00, NULL, NULL, 281.25, 33.75, 315.00, 444.00, 129.00, 'cash', 2, 'completed', NULL, NULL, NULL, NULL, '2026-08-02 16:56:24'),
(37, 'RY20260803-00037', 1, 'cj@gmail.com', 315.00, 0.00, NULL, NULL, 281.25, 33.75, 315.00, 444.00, 129.00, 'cash', 2, 'completed', NULL, NULL, NULL, NULL, '2026-08-02 16:58:42'),
(38, 'RY20260803-00038', 1, 'cj@gmail.com', 315.00, 0.00, NULL, NULL, 281.25, 33.75, 315.00, 424.00, 109.00, 'cash', 2, 'completed', NULL, NULL, NULL, NULL, '2026-08-02 17:03:12'),
(39, 'RY20260803-00039', 1, 'cj@gmail.com', 355.00, 0.00, NULL, NULL, 316.96, 38.04, 355.00, 444.00, 89.00, 'cash', 2, 'completed', NULL, NULL, NULL, NULL, '2026-08-02 17:08:01'),
(40, 'RY20260803-00040', 1, 'cj@gmail.com', 495.00, 0.00, NULL, NULL, 441.96, 53.04, 495.00, 500.00, 5.00, 'cash', 3, 'completed', NULL, NULL, NULL, NULL, '2026-08-02 17:09:36'),
(41, 'RY20260803-00041', 1, 'cj@gmail.com', 243.00, 0.00, NULL, NULL, 216.96, 26.04, 243.00, 444.00, 201.00, 'cash', 3, 'completed', NULL, NULL, NULL, NULL, '2026-08-02 17:11:50'),
(42, 'RY20260803-00042', 1, 'cj@gmail.com', 203.00, 0.00, NULL, NULL, 181.25, 21.75, 203.00, 444.00, 241.00, 'cash', 2, 'completed', NULL, NULL, NULL, NULL, '2026-08-02 17:12:31'),
(43, 'RY20260803-00043', 1, 'cj@gmail.com', 80.00, 0.00, NULL, NULL, 71.43, 8.57, 80.00, 444.00, 364.00, 'cash', 2, 'completed', NULL, NULL, NULL, NULL, '2026-08-02 17:12:45'),
(44, 'RY20260803-00044', 1, 'cj@gmail.com', 116.00, 0.00, NULL, NULL, 103.57, 12.43, 116.00, 555.00, 439.00, 'cash', 2, 'completed', NULL, NULL, NULL, NULL, '2026-08-02 17:13:48'),
(45, 'RY20260803-00045', 1, 'cj@gmail.com', 290.00, 0.00, NULL, NULL, 258.93, 31.07, 290.00, 444.00, 154.00, 'cash', 2, 'voided', 'Customer canceled order', 1, NULL, '2026-08-08 19:37:00', '2026-08-02 17:14:46'),
(46, 'RY20260803-00046', 1, 'cj@gmail.com', 230.00, 0.00, NULL, NULL, 0.00, 0.00, 230.00, 444.00, 214.00, 'cash', 2, 'voided', 'Customer canceled order', 1, NULL, '2026-08-08 19:36:45', '2026-08-02 17:16:34'),
(47, 'RY20260803-00047', 1, 'cj@gmail.com', 230.00, 0.00, NULL, NULL, 205.36, 24.64, 230.00, 444.00, 214.00, 'cash', 2, 'voided', 'Customer canceled order', 1, NULL, '2026-08-08 19:19:44', '2026-08-02 17:20:01'),
(48, 'RY20260803-00048', 1, 'cj@gmail.com', 295.00, 0.00, NULL, NULL, 0.00, 0.00, 295.00, 444.00, 149.00, 'cash', 2, 'voided', 'Customer canceled order', 1, NULL, '2026-08-08 01:42:43', '2026-08-02 17:20:50'),
(49, 'RY20260808-00049', 1, 'cj@gmail.com', 85.00, 0.00, NULL, NULL, 75.89, 9.11, 85.00, 500.00, 415.00, 'cash', 1, 'completed', NULL, NULL, NULL, NULL, '2026-08-07 17:44:31'),
(50, 'RY20260808-00050', 1, 'cj@gmail.com', 280.00, 0.00, NULL, NULL, 250.00, 30.00, 280.00, 444.00, 164.00, 'cash', 1, 'voided', 'Customer wants to change items', 1, NULL, '2026-08-09 17:41:25', '2026-08-08 13:35:07'),
(51, 'RY20260809-00051', 1, 'cj@gmail.com', 48.00, 0.00, NULL, NULL, 42.86, 5.14, 48.00, 55.00, 7.00, 'cash', 1, 'completed', NULL, NULL, NULL, NULL, '2026-08-08 16:29:11'),
(52, 'RY20260813-00052', 1, 'cj@gmail.com', 370.00, 0.00, NULL, NULL, 330.36, 39.64, 370.00, 500.00, 130.00, 'cash', 3, 'voided', 'Customer wants to change items', 1, NULL, '2026-08-13 19:48:54', '2026-08-13 11:43:20');

-- --------------------------------------------------------

--
-- Table structure for table `sale_items`
--

CREATE TABLE `sale_items` (
  `id` int(11) NOT NULL,
  `sale_id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `promotion_id` int(11) DEFAULT NULL,
  `product_name` varchar(150) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `promotion_name` varchar(150) DEFAULT NULL,
  `quantity` int(11) NOT NULL,
  `discount_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `line_total` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sale_items`
--

INSERT INTO `sale_items` (`id`, `sale_id`, `product_id`, `promotion_id`, `product_name`, `unit_price`, `promotion_name`, `quantity`, `discount_amount`, `line_total`) VALUES
(1, 1, 1, NULL, 'Shin Ramyun Spicy Cup', 65.00, NULL, 2, 0.00, 130.00),
(2, 1, 9, NULL, 'Milkis Soda Can', 50.00, NULL, 1, 0.00, 50.00),
(3, 1, 24, NULL, 'Seasoned Seaweed (Gim) 20pk', 80.00, NULL, 1, 0.00, 80.00),
(4, 2, 5, NULL, 'Honey Butter Chips', 85.00, NULL, 1, 0.00, 85.00),
(5, 2, 9, NULL, 'Milkis Soda Can', 50.00, NULL, 1, 0.00, 50.00),
(6, 2, 23, NULL, 'Pickled Radish (Danmuji) 300g', 8.00, NULL, 1, 0.00, 8.00),
(7, 3, 1, NULL, 'Shin Ramyun Spicy Cup', 65.00, NULL, 4, 0.00, 260.00),
(8, 3, 9, NULL, 'Milkis Soda Can', 50.00, NULL, 1, 0.00, 50.00),
(9, 3, 6, NULL, 'Pocky Chocolate Sticks', 55.00, NULL, 1, 0.00, 55.00),
(10, 3, 4, NULL, 'Nissin Yakisoba Noodles', 60.00, NULL, 1, 0.00, 60.00),
(11, 4, 21, NULL, 'Cabbage Kimchi 500g', 190.00, NULL, 1, 0.00, 190.00),
(12, 4, 2, NULL, 'Buldak Hot Chicken Ramen', 72.00, 'Near Expiration Clearance', 1, 21.60, 50.40),
(13, 4, 8, NULL, 'Choco Pie 12pk', 150.00, NULL, 1, 0.00, 150.00),
(14, 5, 18, NULL, 'Frozen Tteokbokki Rice Cake', 135.00, 'Near Expiration Clearance', 1, 40.50, 94.50),
(15, 6, 18, NULL, 'Frozen Tteokbokki Rice Cake', 135.00, 'Near Expiration Clearance', 1, 40.50, 94.50),
(16, 7, 18, NULL, 'Frozen Tteokbokki Rice Cake', 135.00, 'Near Expiration Clearance', 1, 40.50, 94.50),
(17, 8, 4, NULL, 'Nissin Yakisoba Noodles', 60.00, NULL, 1, 0.00, 54.00),
(18, 8, 9, NULL, 'Milkis Soda Can', 50.00, NULL, 1, 0.00, 45.00),
(19, 9, 4, NULL, 'Nissin Yakisoba Noodles', 60.00, NULL, 1, 0.00, 54.00),
(20, 9, 6, NULL, 'Pocky Chocolate Sticks', 55.00, NULL, 1, 0.00, 38.50),
(21, 10, 2, NULL, 'Buldak Hot Chicken Ramen', 72.00, NULL, 1, 0.00, 72.00),
(22, 10, 21, NULL, 'Cabbage Kimchi 500g', 190.00, NULL, 1, 0.00, 190.00),
(23, 10, 19, NULL, 'Frozen Gyoza 500g', 165.00, NULL, 1, 0.00, 165.00),
(24, 10, 17, NULL, 'Frozen Mandu Dumplings 1kg', 280.00, NULL, 1, 0.00, 280.00),
(25, 11, 2, NULL, 'Buldak Hot Chicken Ramen', 72.00, NULL, 1, 0.00, 72.00),
(26, 11, 21, NULL, 'Cabbage Kimchi 500g', 190.00, NULL, 1, 0.00, 190.00),
(27, 11, 9, NULL, 'Milkis Soda Can', 50.00, NULL, 1, 0.00, 50.00),
(28, 11, 7, NULL, 'Melona Bar (Melon)', 40.00, NULL, 1, 0.00, 40.00),
(29, 12, 2, NULL, 'Buldak Hot Chicken Ramen', 72.00, NULL, 1, 0.00, 50.40),
(30, 12, 21, NULL, 'Cabbage Kimchi 500g', 190.00, NULL, 1, 0.00, 171.00),
(31, 13, 18, NULL, 'Frozen Tteokbokki Rice Cake', 135.00, NULL, 1, 0.00, 135.00),
(32, 13, 17, NULL, 'Frozen Mandu Dumplings 1kg', 280.00, NULL, 1, 0.00, 280.00),
(33, 14, 21, NULL, 'Cabbage Kimchi 500g', 190.00, NULL, 1, 0.00, 190.00),
(34, 14, 17, NULL, 'Frozen Mandu Dumplings 1kg', 280.00, NULL, 1, 0.00, 280.00),
(35, 15, 18, NULL, 'Frozen Tteokbokki Rice Cake', 135.00, NULL, 1, 0.00, 135.00),
(36, 15, 17, NULL, 'Frozen Mandu Dumplings 1kg', 280.00, NULL, 1, 0.00, 280.00),
(37, 16, 21, NULL, 'Cabbage Kimchi 500g', 190.00, NULL, 1, 0.00, 171.00),
(38, 16, 2, NULL, 'Buldak Hot Chicken Ramen', 72.00, NULL, 1, 0.00, 50.40),
(39, 17, 21, NULL, 'Cabbage Kimchi 500g', 190.00, NULL, 1, 0.00, 190.00),
(40, 17, 8, NULL, 'Choco Pie 12pk', 150.00, NULL, 1, 0.00, 150.00),
(41, 18, 8, NULL, 'Choco Pie 12pk', 150.00, NULL, 1, 0.00, 150.00),
(42, 18, 17, NULL, 'Frozen Mandu Dumplings 1kg', 280.00, NULL, 1, 0.00, 280.00),
(43, 19, 8, NULL, 'Choco Pie 12pk', 150.00, NULL, 1, 0.00, 150.00),
(44, 19, 19, NULL, 'Frozen Gyoza 500g', 165.00, NULL, 1, 0.00, 165.00),
(45, 20, 2, NULL, 'Buldak Hot Chicken Ramen', 72.00, NULL, 1, 0.00, 50.40),
(46, 20, 21, NULL, 'Cabbage Kimchi 500g', 190.00, NULL, 1, 0.00, 190.00),
(47, 21, 8, NULL, 'Choco Pie 12pk', 150.00, NULL, 1, 0.00, 150.00),
(48, 21, 21, NULL, 'Cabbage Kimchi 500g', 190.00, NULL, 1, 0.00, 190.00),
(49, 22, 8, NULL, 'Choco Pie 12pk', 150.00, NULL, 1, 0.00, 150.00),
(50, 22, 19, NULL, 'Frozen Gyoza 500g', 165.00, NULL, 1, 0.00, 165.00),
(51, 23, 21, NULL, 'Cabbage Kimchi 500g', 190.00, NULL, 1, 0.00, 190.00),
(52, 23, 2, NULL, 'Buldak Hot Chicken Ramen', 72.00, NULL, 1, 0.00, 36.00),
(53, 24, 19, NULL, 'Frozen Gyoza 500g', 165.00, NULL, 1, 0.00, 165.00),
(54, 24, 17, NULL, 'Frozen Mandu Dumplings 1kg', 280.00, NULL, 1, 0.00, 280.00),
(55, 25, 2, NULL, 'Buldak Hot Chicken Ramen', 72.00, NULL, 1, 0.00, 50.40),
(56, 25, 21, NULL, 'Cabbage Kimchi 500g', 190.00, NULL, 1, 0.00, 171.00),
(57, 26, 8, NULL, 'Choco Pie 12pk', 150.00, NULL, 1, 0.00, 150.00),
(58, 26, 19, NULL, 'Frozen Gyoza 500g', 165.00, NULL, 1, 0.00, 165.00),
(59, 27, 19, NULL, 'Frozen Gyoza 500g', 165.00, NULL, 1, 0.00, 165.00),
(60, 27, 17, NULL, 'Frozen Mandu Dumplings 1kg', 280.00, NULL, 1, 0.00, 280.00),
(61, 28, 8, NULL, 'Choco Pie 12pk', 150.00, NULL, 1, 0.00, 150.00),
(62, 28, 19, NULL, 'Frozen Gyoza 500g', 165.00, NULL, 1, 0.00, 165.00),
(63, 28, 17, NULL, 'Frozen Mandu Dumplings 1kg', 280.00, NULL, 1, 0.00, 280.00),
(64, 29, 17, NULL, 'Frozen Mandu Dumplings 1kg', 280.00, NULL, 1, 0.00, 280.00),
(65, 29, 18, NULL, 'Frozen Tteokbokki Rice Cake', 135.00, NULL, 1, 0.00, 135.00),
(66, 30, 19, NULL, 'Frozen Gyoza 500g', 165.00, NULL, 1, 0.00, 165.00),
(67, 31, 21, NULL, 'Cabbage Kimchi 500g', 190.00, NULL, 1, 0.00, 190.00),
(68, 31, 17, NULL, 'Frozen Mandu Dumplings 1kg', 280.00, NULL, 1, 0.00, 280.00),
(69, 32, 19, NULL, 'Frozen Gyoza 500g', 165.00, NULL, 1, 0.00, 165.00),
(70, 32, 8, NULL, 'Choco Pie 12pk', 150.00, NULL, 1, 0.00, 150.00),
(71, 33, 19, NULL, 'Frozen Gyoza 500g', 165.00, NULL, 1, 0.00, 165.00),
(72, 33, 8, NULL, 'Choco Pie 12pk', 150.00, NULL, 1, 0.00, 150.00),
(73, 34, 19, NULL, 'Frozen Gyoza 500g', 165.00, NULL, 1, 0.00, 165.00),
(74, 34, 8, NULL, 'Choco Pie 12pk', 150.00, NULL, 1, 0.00, 150.00),
(75, 35, 19, NULL, 'Frozen Gyoza 500g', 165.00, NULL, 1, 0.00, 165.00),
(76, 35, 18, NULL, 'Frozen Tteokbokki Rice Cake', 135.00, NULL, 1, 0.00, 135.00),
(77, 36, 19, NULL, 'Frozen Gyoza 500g', 165.00, NULL, 1, 0.00, 165.00),
(78, 36, 8, NULL, 'Choco Pie 12pk', 150.00, NULL, 1, 0.00, 150.00),
(79, 37, 19, NULL, 'Frozen Gyoza 500g', 165.00, NULL, 1, 0.00, 165.00),
(80, 37, 8, NULL, 'Choco Pie 12pk', 150.00, NULL, 1, 0.00, 150.00),
(81, 38, 19, NULL, 'Frozen Gyoza 500g', 165.00, NULL, 1, 0.00, 165.00),
(82, 38, 8, NULL, 'Choco Pie 12pk', 150.00, NULL, 1, 0.00, 150.00),
(83, 39, 19, NULL, 'Frozen Gyoza 500g', 165.00, NULL, 1, 0.00, 165.00),
(84, 39, 21, NULL, 'Cabbage Kimchi 500g', 190.00, NULL, 1, 0.00, 190.00),
(85, 40, 19, NULL, 'Frozen Gyoza 500g', 165.00, NULL, 3, 0.00, 495.00),
(86, 41, 3, NULL, 'Jin Ramen Mild', 58.00, NULL, 1, 0.00, 58.00),
(87, 41, 20, NULL, 'Instant Japchae Kit', 145.00, NULL, 1, 0.00, 145.00),
(88, 41, 7, NULL, 'Melona Bar (Melon)', 40.00, NULL, 1, 0.00, 40.00),
(89, 42, 3, NULL, 'Jin Ramen Mild', 58.00, NULL, 1, 0.00, 58.00),
(90, 42, 20, NULL, 'Instant Japchae Kit', 145.00, NULL, 1, 0.00, 145.00),
(91, 43, 7, NULL, 'Melona Bar (Melon)', 40.00, NULL, 2, 0.00, 80.00),
(92, 44, 3, NULL, 'Jin Ramen Mild', 58.00, NULL, 2, 0.00, 116.00),
(93, 45, 20, NULL, 'Instant Japchae Kit', 145.00, NULL, 2, 0.00, 290.00),
(94, 46, 5, NULL, 'Honey Butter Chips', 85.00, NULL, 1, 0.00, 85.00),
(95, 46, 20, NULL, 'Instant Japchae Kit', 145.00, NULL, 1, 0.00, 145.00),
(96, 47, 5, NULL, 'Honey Butter Chips', 85.00, NULL, 1, 0.00, 85.00),
(97, 47, 20, NULL, 'Instant Japchae Kit', 145.00, NULL, 1, 0.00, 145.00),
(98, 48, 5, NULL, 'Honey Butter Chips', 85.00, NULL, 1, 0.00, 85.00),
(99, 48, 13, NULL, 'Gochujang Paste 500g', 210.00, NULL, 1, 0.00, 210.00),
(100, 49, 5, NULL, 'Honey Butter Chips', 85.00, NULL, 1, 0.00, 85.00),
(101, 50, 17, NULL, 'Frozen Mandu Dumplings 1kg', 280.00, NULL, 1, 0.00, 280.00),
(102, 51, 11, NULL, 'Barley Tea (Boricha)', 48.00, NULL, 1, 0.00, 48.00),
(103, 52, 17, NULL, 'Frozen Mandu Dumplings 1kg', 280.00, NULL, 1, 0.00, 280.00),
(104, 52, 7, NULL, 'Melona Bar (Melon)', 40.00, NULL, 1, 0.00, 40.00),
(105, 52, 9, NULL, 'Milkis Soda Can', 50.00, NULL, 1, 0.00, 50.00);

-- --------------------------------------------------------

--
-- Table structure for table `staff_concerns`
--

CREATE TABLE `staff_concerns` (
  `id` int(11) NOT NULL,
  `submitted_by` int(11) DEFAULT NULL,
  `submitted_by_email` varchar(255) NOT NULL,
  `subject` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `status` enum('open','in_review','resolved') NOT NULL DEFAULT 'open',
  `resolved_by` int(11) DEFAULT NULL,
  `resolution_notes` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `resolved_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `staff_concerns`
--

INSERT INTO `staff_concerns` (`id`, `submitted_by`, `submitted_by_email`, `subject`, `message`, `status`, `resolved_by`, `resolution_notes`, `created_at`, `resolved_at`) VALUES
(1, 2, 'cj2@gmail.com', 'Failed to retrieve pause status', 'naamo', 'resolved', 1, 'ok na buang', '2026-07-18 19:13:29', '2026-07-20 00:54:13'),
(2, 2, 'cj2@gmail.com', 'Other — nothing', 'hello, sir!', 'in_review', 1, 'Thanks for bringing this up — we are reviewing it and will follow up with you soon.', '2026-07-19 18:58:31', '2026-07-20 03:31:48');

-- --------------------------------------------------------

--
-- Table structure for table `staff_warnings`
--

CREATE TABLE `staff_warnings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `sent_by` int(11) DEFAULT NULL,
  `read_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `staff_warnings`
--

INSERT INTO `staff_warnings` (`id`, `user_id`, `message`, `sent_by`, `read_at`, `created_at`) VALUES
(1, 2, 'you miss a shift', 1, '2026-07-18 22:13:12', '2026-07-18 14:06:44'),
(2, 2, 'don\'t let this happen again', 1, '2026-07-24 23:49:27', '2026-07-20 18:54:29');

-- --------------------------------------------------------

--
-- Table structure for table `stock_movements`
--

CREATE TABLE `stock_movements` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `change_qty` int(11) NOT NULL COMMENT 'negative for sales/deductions, positive for restocks',
  `reason` enum('sale','restock','adjustment','void') NOT NULL,
  `reference_id` int(11) DEFAULT NULL COMMENT 'e.g. sale_id when reason = sale/void',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stock_movements`
--

INSERT INTO `stock_movements` (`id`, `product_id`, `change_qty`, `reason`, `reference_id`, `created_at`) VALUES
(1, 21, -1, 'sale', 4, '2026-07-27 11:32:59'),
(2, 2, -1, 'sale', 4, '2026-07-27 11:32:59'),
(3, 8, -1, 'sale', 4, '2026-07-27 11:32:59'),
(4, 10, 191, 'restock', 11, '2026-07-27 11:36:57'),
(5, 12, 180, 'restock', 12, '2026-07-27 11:36:58'),
(6, 18, -1, 'sale', 5, '2026-07-27 11:44:01'),
(7, 18, -1, 'sale', 6, '2026-07-27 11:45:16'),
(8, 18, -1, 'sale', 7, '2026-07-27 11:54:19'),
(9, 4, -1, '', 1, '2026-07-27 14:10:42'),
(10, 9, -1, '', 1, '2026-07-27 14:10:42'),
(11, 4, -1, '', 1, '2026-07-27 14:11:39'),
(12, 6, -1, '', 1, '2026-07-27 14:11:39'),
(13, 2, -1, '', 2, '2026-07-27 14:54:13'),
(14, 21, -1, '', 2, '2026-07-27 14:54:13'),
(15, 2, -1, '', 2, '2026-07-27 15:57:08'),
(16, 21, -1, '', 2, '2026-07-27 15:57:08'),
(17, 21, -1, '', 3, '2026-07-27 15:58:12'),
(18, 2, -1, '', 3, '2026-07-27 15:58:12'),
(19, 2, -1, 'sale', 10, '2026-07-30 15:34:30'),
(20, 21, -1, 'sale', 10, '2026-07-30 15:34:30'),
(21, 19, -1, 'sale', 10, '2026-07-30 15:34:30'),
(22, 17, -1, 'sale', 10, '2026-07-30 15:34:30'),
(23, 11, 174, 'restock', 13, '2026-07-30 16:09:58'),
(24, 9, 161, 'restock', 14, '2026-07-30 16:19:47'),
(25, 10, 1, 'restock', 15, '2026-07-30 16:19:48'),
(26, 12, 1, 'restock', 16, '2026-07-30 16:19:49'),
(27, 2, -1, 'sale', 11, '2026-07-31 09:34:34'),
(28, 21, -1, 'sale', 11, '2026-07-31 09:34:34'),
(29, 9, -1, 'sale', 11, '2026-07-31 09:34:34'),
(30, 7, -1, 'sale', 11, '2026-07-31 09:34:34'),
(31, 18, -1, 'sale', 13, '2026-07-31 13:58:40'),
(32, 17, -1, 'sale', 13, '2026-07-31 13:58:40'),
(33, 21, -1, 'sale', 14, '2026-07-31 13:59:37'),
(34, 17, -1, 'sale', 14, '2026-07-31 13:59:37'),
(35, 9, 1, 'restock', 21, '2026-07-31 14:01:22'),
(36, 8, -1, '', 4, '2026-07-31 16:21:05'),
(37, 21, -1, '', 4, '2026-07-31 16:21:05'),
(38, 8, -1, '', 5, '2026-07-31 16:52:04'),
(39, 17, -1, '', 5, '2026-07-31 16:52:04'),
(40, 8, -1, '', 6, '2026-07-31 17:03:20'),
(41, 17, -1, '', 6, '2026-07-31 17:03:20'),
(42, 2, -1, '', 7, '2026-07-31 17:05:10'),
(43, 21, -1, '', 7, '2026-07-31 17:05:10'),
(44, 8, -1, '', 8, '2026-08-01 05:53:02'),
(45, 21, -1, '', 8, '2026-08-01 05:53:02'),
(46, 18, -1, 'sale', 15, '2026-08-01 07:22:42'),
(47, 17, -1, 'sale', 15, '2026-08-01 07:22:42'),
(48, 9, 1, 'restock', 23, '2026-08-01 07:26:34'),
(49, 21, -1, '', 9, '2026-08-01 07:29:13'),
(50, 8, -1, '', 9, '2026-08-01 07:29:13'),
(51, 8, 1, 'void', 4, '2026-08-01 18:03:07'),
(52, 21, 1, 'void', 4, '2026-08-01 18:03:07'),
(53, 8, 1, 'void', 5, '2026-08-01 18:03:22'),
(54, 17, 1, 'void', 5, '2026-08-01 18:03:22'),
(55, 8, -1, '', 10, '2026-08-02 14:00:31'),
(56, 19, -1, '', 10, '2026-08-02 14:00:31'),
(57, 8, -1, '', 11, '2026-08-02 14:06:41'),
(58, 19, -1, '', 11, '2026-08-02 14:06:41'),
(59, 21, -1, '', 12, '2026-08-02 14:13:07'),
(60, 2, -1, '', 12, '2026-08-02 14:13:07'),
(61, 19, -1, '', 13, '2026-08-02 15:55:18'),
(62, 17, -1, '', 13, '2026-08-02 15:55:18'),
(63, 8, -1, '', 14, '2026-08-02 16:32:57'),
(64, 19, -1, '', 14, '2026-08-02 16:32:57'),
(65, 19, -1, '', 15, '2026-08-02 16:34:25'),
(66, 17, -1, '', 15, '2026-08-02 16:34:25'),
(67, 8, -1, '', 16, '2026-08-02 16:35:28'),
(68, 19, -1, '', 16, '2026-08-02 16:35:28'),
(69, 17, -1, '', 16, '2026-08-02 16:35:28'),
(70, 17, -1, '', 17, '2026-08-02 16:36:39'),
(71, 18, -1, '', 17, '2026-08-02 16:36:39'),
(72, 19, -1, '', 18, '2026-08-02 16:39:13'),
(73, 21, -1, 'sale', 31, '2026-08-02 16:43:19'),
(74, 17, -1, 'sale', 31, '2026-08-02 16:43:19'),
(75, 19, -1, '', 19, '2026-08-02 16:44:13'),
(76, 8, -1, '', 19, '2026-08-02 16:44:13'),
(77, 19, -1, '', 20, '2026-08-02 16:45:19'),
(78, 8, -1, '', 20, '2026-08-02 16:45:19'),
(79, 19, -1, 'sale', 34, '2026-08-02 16:50:36'),
(80, 8, -1, 'sale', 34, '2026-08-02 16:50:36'),
(81, 19, -1, 'sale', 35, '2026-08-02 16:52:49'),
(82, 18, -1, 'sale', 35, '2026-08-02 16:52:49'),
(83, 19, -1, 'sale', 36, '2026-08-02 16:56:24'),
(84, 8, -1, 'sale', 36, '2026-08-02 16:56:24'),
(85, 19, -1, 'sale', 37, '2026-08-02 16:58:42'),
(86, 8, -1, 'sale', 37, '2026-08-02 16:58:42'),
(87, 19, -1, 'sale', 38, '2026-08-02 17:03:12'),
(88, 8, -1, 'sale', 38, '2026-08-02 17:03:12'),
(89, 19, -1, 'sale', 39, '2026-08-02 17:08:01'),
(90, 21, -1, 'sale', 39, '2026-08-02 17:08:01'),
(91, 19, -3, 'sale', 40, '2026-08-02 17:09:36'),
(92, 3, -1, 'sale', 41, '2026-08-02 17:11:50'),
(93, 20, -1, 'sale', 41, '2026-08-02 17:11:50'),
(94, 7, -1, 'sale', 41, '2026-08-02 17:11:50'),
(95, 3, -1, 'sale', 42, '2026-08-02 17:12:31'),
(96, 20, -1, 'sale', 42, '2026-08-02 17:12:31'),
(97, 7, -2, 'sale', 43, '2026-08-02 17:12:45'),
(98, 3, -2, 'sale', 44, '2026-08-02 17:13:48'),
(99, 20, -2, 'sale', 45, '2026-08-02 17:14:46'),
(100, 5, -1, '', 21, '2026-08-02 17:16:11'),
(101, 20, -1, '', 21, '2026-08-02 17:16:11'),
(102, 5, -1, 'sale', 47, '2026-08-02 17:20:01'),
(103, 20, -1, 'sale', 47, '2026-08-02 17:20:01'),
(104, 5, -1, '', 22, '2026-08-02 17:20:33'),
(105, 13, -1, '', 22, '2026-08-02 17:20:33'),
(106, 5, 1, 'void', 48, '2026-08-07 17:42:43'),
(107, 13, 1, 'void', 48, '2026-08-07 17:42:43'),
(108, 5, -1, 'sale', 49, '2026-08-07 17:44:31'),
(109, 5, 1, 'void', 47, '2026-08-08 11:19:44'),
(110, 20, 1, 'void', 47, '2026-08-08 11:19:44'),
(111, 5, 1, 'void', 46, '2026-08-08 11:36:45'),
(112, 20, 1, 'void', 46, '2026-08-08 11:36:45'),
(113, 20, 2, 'void', 45, '2026-08-08 11:37:00'),
(114, 11, 1, 'restock', 22, '2026-08-08 11:46:05'),
(115, 11, 1, 'restock', 24, '2026-08-08 11:46:06'),
(116, 17, 200, 'restock', 26, '2026-08-08 12:03:09'),
(117, 17, -1, 'sale', 50, '2026-08-08 13:35:07'),
(118, 11, -1, 'sale', 51, '2026-08-08 16:29:11'),
(119, 17, 1, 'void', 50, '2026-08-09 09:41:25'),
(120, 13, -1, '', 23, '2026-08-09 16:57:51'),
(121, 5, -1, '', 23, '2026-08-09 16:57:51'),
(122, 13, 1, 'void', 23, '2026-08-09 17:25:00'),
(123, 5, 1, 'void', 23, '2026-08-09 17:25:00'),
(124, 16, -1, '', 24, '2026-08-09 17:37:39'),
(125, 13, -1, '', 24, '2026-08-09 17:37:39'),
(126, 16, 1, 'void', 24, '2026-08-09 17:38:35'),
(127, 13, 1, 'void', 24, '2026-08-09 17:38:35'),
(128, 17, -1, 'sale', 52, '2026-08-13 11:43:20'),
(129, 7, -1, 'sale', 52, '2026-08-13 11:43:20'),
(130, 9, -1, 'sale', 52, '2026-08-13 11:43:20'),
(131, 17, 1, 'void', 52, '2026-08-13 11:48:54'),
(132, 7, 1, 'void', 52, '2026-08-13 11:48:54'),
(133, 9, 1, 'void', 52, '2026-08-13 11:48:54');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `full_name` varchar(150) DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `shift_start` time DEFAULT NULL,
  `shift_end` time DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','manager','cashier') NOT NULL DEFAULT 'cashier',
  `failed_attempts` int(11) NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `last_seen` datetime DEFAULT NULL COMMENT 'Heartbeat — refreshed on every authenticated page load, used to tell if someone is really active right now vs. just logged in earlier today',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `email`, `full_name`, `birth_date`, `phone`, `address`, `shift_start`, `shift_end`, `password_hash`, `role`, `failed_attempts`, `locked_until`, `last_seen`, `created_at`) VALUES
(1, 'christianjaymamaril25@gmail.com', 'Chris Harvard', NULL, NULL, NULL, NULL, NULL, '$2b$10$hk.8sWnqskzHmy0GQiuhHuXIeIOk2MSBaMi.2Py4itLd16VJi/b0i', 'admin', 0, NULL, '2026-08-14 21:46:06', '2026-07-17 14:10:59'),
(2, 'cj2@gmail.com', 'Andrew', NULL, NULL, NULL, '00:00:00', '12:00:00', '$2b$10$iGmx8ypqPQOYsal/1Auqae4MM1v8U318shgdSGhja1q8YFnqu5jkK', 'cashier', 0, NULL, '2026-08-13 19:47:55', '2026-07-17 14:10:59'),
(3, 'cj3@gmail.com', 'penny', NULL, NULL, NULL, '16:00:00', '18:00:00', '$2y$10$xFL3ukEve6QyPh2A3UaNBuQv/tFpok0E.U0Y0YA6ZkcKEjYcPfBq.', 'cashier', 0, NULL, '2026-08-10 23:54:11', '2026-07-17 17:09:14'),
(17, 'christianmamaril002@gmail.com', 'juan', '1991-06-12', '09075815484', 'dito lang', '13:41:00', '01:41:00', '$2y$10$qqcbAWhlabfiDlIqK2aPeua8Q1Or03AlMndcK.QgB5HfobzesScda', 'cashier', 0, NULL, NULL, '2026-08-01 05:41:40'),
(18, 'christianmamaril025@gmail.com', 'james', '1999-06-12', '09075815484', 'dito lang', '16:00:00', '18:00:00', '$2y$10$lYf3jeKtOhwWvHYGC4vZfuHWRdhGKQhIrzATorlqMVoS4CXJbFMJ.', 'cashier', 1, NULL, NULL, '2026-08-01 07:54:38'),
(20, 'christiannmamaril004@gmail.com', 'kesh', '1987-05-14', '09214123123', 'dito lang', '13:00:00', '01:00:00', '$2y$10$TSHk6dYVdiv6X9RL4qvgHeE5zr.f9Vmvq5UdOh1sunn8l1tNt2XH2', 'cashier', 0, NULL, NULL, '2026-08-14 05:58:30');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_categories_name` (`name`);

--
-- Indexes for table `login_audit`
--
ALTER TABLE `login_audit`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_email_created` (`email`,`created_at`),
  ADD KEY `idx_success_created` (`success`,`created_at`);

--
-- Indexes for table `pending_orders`
--
ALTER TABLE `pending_orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_pending_orders_order_no` (`order_no`),
  ADD KEY `idx_pending_orders_status` (`status`);

--
-- Indexes for table `pending_order_items`
--
ALTER TABLE `pending_order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_poi_order` (`pending_order_id`),
  ADD KEY `idx_poi_product` (`product_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_products_sku` (`sku`),
  ADD KEY `idx_products_category` (`category_id`),
  ADD KEY `idx_products_stock` (`stock_qty`),
  ADD KEY `idx_products_expiry` (`expiry_date`);

--
-- Indexes for table `promotions`
--
ALTER TABLE `promotions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_promotions_active_window` (`is_active`,`starts_at`,`ends_at`);

--
-- Indexes for table `promotion_products`
--
ALTER TABLE `promotion_products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_promo_product` (`promotion_id`,`product_id`),
  ADD KEY `idx_promo_products_product` (`product_id`);

--
-- Indexes for table `purchase_requests`
--
ALTER TABLE `purchase_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pr_batch` (`batch_id`),
  ADD KEY `idx_pr_stage` (`stage`,`created_at`),
  ADD KEY `fk_pr_requester` (`requested_by_id`),
  ADD KEY `fk_pr_product` (`product_id`),
  ADD KEY `fk_pr_reviewer` (`reviewed_by_id`),
  ADD KEY `fk_pr_last_actioned_by` (`last_actioned_by_id`);

--
-- Indexes for table `reservations`
--
ALTER TABLE `reservations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_reservations_no` (`reservation_no`),
  ADD KEY `idx_reservations_status` (`status`),
  ADD KEY `idx_reservations_created` (`created_at`),
  ADD KEY `fk_reservations_promotion` (`promotion_id`),
  ADD KEY `fk_reservations_sale` (`fulfilled_sale_id`);

--
-- Indexes for table `reservation_items`
--
ALTER TABLE `reservation_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_reservation_items_reservation` (`reservation_id`),
  ADD KEY `idx_reservation_items_product` (`product_id`);

--
-- Indexes for table `restock_notifications`
--
ALTER TABLE `restock_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_rn_request` (`request_id`),
  ADD KEY `idx_rn_user_unread` (`user_id`,`is_read`,`created_at`);

--
-- Indexes for table `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_sales_receipt_no` (`receipt_no`),
  ADD KEY `idx_sales_created` (`created_at`),
  ADD KEY `idx_sales_cashier` (`cashier_id`),
  ADD KEY `idx_sales_promotion` (`promotion_id`),
  ADD KEY `fk_sales_voided_by` (`voided_by`),
  ADD KEY `fk_sales_void_approved_by` (`void_approved_by_id`);

--
-- Indexes for table `sale_items`
--
ALTER TABLE `sale_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sale_items_sale` (`sale_id`),
  ADD KEY `idx_sale_items_product` (`product_id`),
  ADD KEY `idx_sale_items_promotion` (`promotion_id`);

--
-- Indexes for table `staff_concerns`
--
ALTER TABLE `staff_concerns`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_concerns_status_created` (`status`,`created_at`),
  ADD KEY `idx_concerns_submitted_by` (`submitted_by`),
  ADD KEY `fk_concerns_resolved_by` (`resolved_by`);

--
-- Indexes for table `staff_warnings`
--
ALTER TABLE `staff_warnings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_created` (`user_id`,`created_at`),
  ADD KEY `fk_warnings_sent_by` (`sent_by`);

--
-- Indexes for table `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_stock_movements_product` (`product_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_email` (`email`),
  ADD KEY `idx_users_last_seen` (`last_seen`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `login_audit`
--
ALTER TABLE `login_audit`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=590;

--
-- AUTO_INCREMENT for table `pending_orders`
--
ALTER TABLE `pending_orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `pending_order_items`
--
ALTER TABLE `pending_order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `promotions`
--
ALTER TABLE `promotions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `promotion_products`
--
ALTER TABLE `promotion_products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT for table `purchase_requests`
--
ALTER TABLE `purchase_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `reservations`
--
ALTER TABLE `reservations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `reservation_items`
--
ALTER TABLE `reservation_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `restock_notifications`
--
ALTER TABLE `restock_notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=127;

--
-- AUTO_INCREMENT for table `sales`
--
ALTER TABLE `sales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=53;

--
-- AUTO_INCREMENT for table `sale_items`
--
ALTER TABLE `sale_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=106;

--
-- AUTO_INCREMENT for table `staff_concerns`
--
ALTER TABLE `staff_concerns`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `staff_warnings`
--
ALTER TABLE `staff_warnings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `stock_movements`
--
ALTER TABLE `stock_movements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=134;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `pending_order_items`
--
ALTER TABLE `pending_order_items`
  ADD CONSTRAINT `fk_poi_order` FOREIGN KEY (`pending_order_id`) REFERENCES `pending_orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_poi_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);

--
-- Constraints for table `promotion_products`
--
ALTER TABLE `promotion_products`
  ADD CONSTRAINT `fk_promo_products_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_promo_products_promotion` FOREIGN KEY (`promotion_id`) REFERENCES `promotions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `purchase_requests`
--
ALTER TABLE `purchase_requests`
  ADD CONSTRAINT `fk_pr_last_actioned_by` FOREIGN KEY (`last_actioned_by_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_pr_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `fk_pr_requester` FOREIGN KEY (`requested_by_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_pr_reviewer` FOREIGN KEY (`reviewed_by_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `reservations`
--
ALTER TABLE `reservations`
  ADD CONSTRAINT `fk_reservations_promotion` FOREIGN KEY (`promotion_id`) REFERENCES `promotions` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_reservations_sale` FOREIGN KEY (`fulfilled_sale_id`) REFERENCES `sales` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `reservation_items`
--
ALTER TABLE `reservation_items`
  ADD CONSTRAINT `fk_reservation_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_reservation_items_reservation` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `restock_notifications`
--
ALTER TABLE `restock_notifications`
  ADD CONSTRAINT `fk_rn_request` FOREIGN KEY (`request_id`) REFERENCES `purchase_requests` (`id`),
  ADD CONSTRAINT `fk_rn_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `sales`
--
ALTER TABLE `sales`
  ADD CONSTRAINT `fk_sales_promotion` FOREIGN KEY (`promotion_id`) REFERENCES `promotions` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sales_void_approved_by` FOREIGN KEY (`void_approved_by_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_sales_voided_by` FOREIGN KEY (`voided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `sale_items`
--
ALTER TABLE `sale_items`
  ADD CONSTRAINT `fk_sale_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sale_items_promotion` FOREIGN KEY (`promotion_id`) REFERENCES `promotions` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sale_items_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `staff_concerns`
--
ALTER TABLE `staff_concerns`
  ADD CONSTRAINT `fk_concerns_resolved_by` FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_concerns_submitted_by` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `staff_warnings`
--
ALTER TABLE `staff_warnings`
  ADD CONSTRAINT `fk_warnings_sent_by` FOREIGN KEY (`sent_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_warnings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD CONSTRAINT `fk_stock_movements_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
