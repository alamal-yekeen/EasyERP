-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 03, 2026 at 10:20 AM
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
-- Database: `easy`
--

-- --------------------------------------------------------

--
-- Table structure for table `dynamic_forms`
--

CREATE TABLE `dynamic_forms` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `details` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`details`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `dynamic_forms`
--

INSERT INTO `dynamic_forms` (`id`, `name`, `title`, `description`, `details`, `created_at`, `updated_at`) VALUES
(1, 'moduledev', 'Module Definition', 'this is the module definition form', '{\r\n  \"table\": \"ModuleDefinition\",\r\n  \"fields\": [\r\n    {\r\n      \"id\": \"modName\",\r\n      \"name\": \"ModuleName\",\r\n      \"label\": \"Module Name\",\r\n      \"type\": \"text\",\r\n      \"col\": 12,\r\n      \"val\": \"required|maxlen:100\",\r\n      \"placeholder\": \"e.g. Human Resources\"\r\n    },\r\n    {\r\n      \"id\": \"modCode\",\r\n      \"name\": \"ModuleCode\",\r\n      \"label\": \"Module Code\",\r\n      \"type\": \"text\",\r\n      \"col\": 6,\r\n      \"val\": \"required|alphanum|maxlen:100\",\r\n      \"placeholder\": \"e.g. HR\"\r\n    },\r\n    {\r\n      \"id\": \"modIcon\",\r\n      \"name\": \"Icon\",\r\n      \"label\": \"Icon (FontAwesome Class)\",\r\n      \"type\": \"text\",\r\n      \"col\": 6,\r\n      \"val\": \"maxlen:100\",\r\n      \"placeholder\": \"e.g. fa-solid fa-users\"\r\n    },\r\n    {\r\n      \"id\": \"modDesc\",\r\n      \"name\": \"Description\",\r\n      \"label\": \"Description\",\r\n      \"type\": \"textarea\",\r\n      \"col\": 12,\r\n      \"val\": \"maxlen:256\",\r\n      \"placeholder\": \"Brief description of this module...\"\r\n    },\r\n    {\r\n      \"id\": \"modStatus\",\r\n      \"name\": \"Status\",\r\n      \"label\": \"Status\",\r\n      \"type\": \"select\",\r\n      \"col\": 12,\r\n      \"val\": \"required\",\r\n      \"options\": [\r\n        { \"value\": \"1\", \"label\": \"Active\" },\r\n        { \"value\": \"0\", \"label\": \"Inactive\" }\r\n      ]\r\n    }\r\n  ]\r\n}', '2026-11-19 17:44:08', '2026-11-19 17:44:08'),
(2, 'route_definition', 'Route Definition', 'This is the menu definition form', '{\r\n  \"table\": \"routedefinition\",\r\n  \"fields\": [\r\n    {\r\n      \"id\": \"menuName\",\r\n      \"name\": \"MenuName\",\r\n      \"label\": \"Menu Name\",\r\n      \"type\": \"text\",\r\n      \"col\": 6,\r\n      \"val\": \"required|maxlen:100\",\r\n      \"placeholder\": \"e.g. User Management\"\r\n    },\r\n    {\r\n      \"id\": \"menuIcon\",\r\n      \"name\": \"Icon\",\r\n      \"label\": \"Icon (FontAwesome)\",\r\n      \"type\": \"text\",\r\n      \"col\": 6,\r\n      \"val\": \"maxlen:100\",\r\n      \"placeholder\": \"e.g. fa-solid fa-users\"\r\n    },\r\n    {\r\n      \"id\": \"menuRoute\",\r\n      \"name\": \"Route\",\r\n      \"label\": \"Route Slug\",\r\n      \"type\": \"text\",\r\n      \"col\": 6,\r\n      \"val\": \"required|alphanum|maxlen:100\",\r\n      \"placeholder\": \"e.g. users\"\r\n    },\r\n    {\r\n      \"id\": \"menuPage\",\r\n      \"name\": \"Page\",\r\n      \"label\": \"Page Filename\",\r\n      \"type\": \"text\",\r\n      \"col\": 6,\r\n      \"val\": \"required|maxlen:100\",\r\n      \"placeholder\": \"e.g. user_management.php\"\r\n    },\r\n    {\r\n      \"id\": \"menuModule\",\r\n      \"name\": \"Module\",\r\n      \"label\": \"Assign to Module\",\r\n      \"type\": \"select\",\r\n      \"col\": 12,\r\n      \"val\": \"required\",\r\n      \"options\": []\r\n    },\r\n    {\r\n      \"id\": \"menuType\",\r\n      \"name\": \"Type\",\r\n      \"label\": \"Route Type\",\r\n      \"type\": \"select\",\r\n      \"col\": 6,\r\n      \"val\": \"required\",\r\n      \"options\": [\r\n        { \"value\": \"0\", \"label\": \"Backend Engine (engine/)\" },\r\n        { \"value\": \"1\", \"label\": \"Frontend Page (pages/)\" }\r\n      ]\r\n    },\r\n    {\r\n      \"id\": \"menuSideMenu\",\r\n      \"name\": \"SideMenu\",\r\n      \"label\": \"Show in Sidebar\",\r\n      \"type\": \"select\",\r\n      \"col\": 6,\r\n      \"val\": \"required\",\r\n      \"options\": [\r\n        { \"value\": \"1\", \"label\": \"Yes\" },\r\n        { \"value\": \"0\", \"label\": \"No\" }\r\n      ]\r\n    },\r\n    {\r\n      \"id\": \"menuStatus\",\r\n      \"name\": \"Status\",\r\n      \"label\": \"Status\",\r\n      \"type\": \"select\",\r\n      \"col\": 6,\r\n      \"val\": \"required\",\r\n      \"options\": [\r\n        { \"value\": \"1\", \"label\": \"Active\" },\r\n        { \"value\": \"0\", \"label\": \"Inactive\" }\r\n      ]\r\n    },\r\n    {\r\n      \"id\": \"menuDesc\",\r\n      \"name\": \"MenuDescription\",\r\n      \"label\": \"Description\",\r\n      \"type\": \"textarea\",\r\n      \"col\": 12,\r\n      \"val\": \"maxlen:255\",\r\n      \"placeholder\": \"Brief description of this route\"\r\n    }\r\n  ]\r\n}', '2026-11-20 10:31:15', '2026-11-20 10:31:15'),
(3, 'role_definition', 'Role Definition', 'this is the role definition form', '{\r\n  \"table\": \"roledefinition\",\r\n  \"fields\": [\r\n    { \"id\": \"roleName\", \"name\": \"rolename\", \"label\": \"Role Name\", \"type\": \"text\", \"col\": 6, \"val\": \"required|maxlen:100\" },\r\n    { \"id\": \"roleCode\", \"name\": \"rolecode\", \"label\": \"Role Code\", \"type\": \"text\", \"col\": 6, \"val\": \"required|alphanum|maxlen:50\" },\r\n    { \"id\": \"roleDesc\", \"name\": \"description\", \"label\": \"Description\", \"type\": \"textarea\", \"col\": 12, \"val\": \"maxlen:255\" },\r\n    { \"id\": \"roleMail\", \"name\": \"groupmail\", \"label\": \"Group Email\", \"type\": \"email\", \"col\": 12, \"val\": \"email|maxlen:100\" }\r\n\r\n  ]\r\n}', '2026-11-20 15:35:51', '2026-12-03 09:05:47'),
(4, 'staff_definition', 'Staff to role mapping', 'this is to map staff to a role', '{\r\n  \"table\": \"users\",\r\n  \"fields\": [\r\n    { \"id\": \"staffId\", \"name\": \"staffid\", \"label\": \"Staff ID\", \"type\": \"text\", \"col\": 6, \"val\": \"required|maxlen:50\" },\r\n    { \"id\": \"fullName\", \"name\": \"full_name\", \"label\": \"Full Name\", \"type\": \"text\", \"col\": 6, \"val\": \"required|maxlen:100\" },\r\n    { \"id\": \"email\", \"name\": \"email\", \"label\": \"Email\", \"type\": \"email\", \"col\": 12, \"val\": \"required|email|maxlen:100\" }\r\n  ]\r\n}', '2026-11-20 15:38:06', '2026-12-01 15:38:17');

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `email` varchar(255) NOT NULL,
  `ip` varbinary(16) NOT NULL,
  `user_agent` varchar(255) NOT NULL DEFAULT '',
  `success` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `login_attempts`
--

INSERT INTO `login_attempts` (`id`, `email`, `ip`, `user_agent`, `success`, `created_at`) VALUES
(1, 'admin@email.com', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 1, '2026-11-18 11:03:27'),
(2, 'admin@email.com', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', 1, '2026-11-18 12:56:17'),
(3, 'admin@email.com', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', 1, '2026-11-18 12:58:28'),
(4, 'admin@email.com', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 1, '2026-11-18 15:56:13'),
(5, 'admin@email.com', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', 1, '2026-11-18 16:43:25'),
(6, 'admin@email.com', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', 1, '2026-11-18 16:43:25'),
(7, 'admin@email.com', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 1, '2026-11-19 12:00:36'),
(8, 'admin@email.com', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 1, '2026-11-19 12:00:36'),
(9, 'admin@email.com', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 1, '2026-11-19 12:14:46'),
(10, 'admin@email.com', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 1, '2026-11-19 12:14:46'),
(11, 'admin@email.com', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 1, '2026-11-19 12:16:10'),
(12, 'admin@email.com', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 1, '2026-11-19 12:16:10'),
(13, 'admin@email.com', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 1, '2026-11-19 12:17:30'),
(14, 'admin@email.com', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 1, '2026-11-19 12:17:30'),
(15, 'misuser@edfs.d', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 0, '2026-11-19 12:23:33'),
(16, 'admin@email.com', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 0, '2026-11-19 12:25:00'),
(17, 'admin@email.com', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 1, '2026-11-19 12:25:11'),
(18, 'admin@email.com', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 1, '2026-11-19 12:33:36'),
(19, 'admin@email.com', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 0, '2026-11-19 12:41:19'),
(20, 'admin@email.com', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 1, '2026-11-19 12:41:25'),
(21, 'admin@email.com', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 1, '2026-11-19 13:01:04'),
(22, 'admin@email.com', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 1, '2026-11-19 13:09:43'),
(23, 'admin@email.com', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 1, '2026-11-19 13:29:12'),
(24, 'admin@email.com', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 0, '2026-11-19 13:45:17'),
(25, 'admin@email.com', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 1, '2026-11-19 13:45:26'),
(26, 'admin@email.com', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 1, '2026-11-19 13:54:25'),
(27, 'admin@email.com', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 1, '2026-11-19 13:56:23'),
(28, 'admin@email.com', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 1, '2026-11-20 09:55:37'),
(29, 'admin@email.com', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 1, '2026-11-20 09:58:55'),
(30, 'admin@email.com', 0x7f000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 1, '2026-11-20 10:42:32'),
(31, 'admin@email.com', 0x7f000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 1, '2026-11-20 14:52:22'),
(32, 'admin@email.com', 0x7f000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 1, '2026-11-20 15:31:30'),
(33, 'admin@email.com', 0x7f000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', 1, '2026-11-20 16:20:50'),
(34, 'admin@email.com', 0x7f000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 1, '2026-11-20 16:34:50'),
(35, 'admin@email.com', 0x7f000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 1, '2026-11-30 10:41:34'),
(36, 'admin@email.com', 0x7f000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 1, '2026-11-30 14:00:36'),
(37, 'admin@email.com', 0x7f000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 1, '2026-11-30 14:42:57'),
(38, 'admin@email.com', 0x7f000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 1, '2026-12-01 14:08:20'),
(39, 'admin@email.com', 0x7f000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 1, '2026-12-01 16:37:28'),
(40, 'admin@email.com', 0x7f000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 1, '2026-12-01 16:54:02'),
(41, 'admin@email.com', 0x7f000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 1, '2026-12-02 10:32:31'),
(42, 'admin@email.com', 0x7f000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 1, '2026-12-03 09:54:27');

-- --------------------------------------------------------

--
-- Table structure for table `menutorole`
--

CREATE TABLE `menutorole` (
  `id` int(11) NOT NULL,
  `rolecode` varchar(50) NOT NULL,
  `route` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `menutorole`
--

INSERT INTO `menutorole` (`id`, `rolecode`, `route`, `created_at`, `updated_at`) VALUES
(1, 'Admin', 'dynamicforms', '2026-11-30 10:43:50', '2026-11-30 10:43:50'),
(5, 'Admin', 'modulemenu', '2026-11-30 10:43:56', '2026-11-30 10:43:56'),
(13, 'Admin', 'rolemanagement', '2026-11-30 11:07:50', '2026-11-30 11:07:50'),
(14, 'Admin', 'loginbk', '2026-11-30 12:44:03', '2026-11-30 12:44:03'),
(21, 'Admin', 'logout', '2026-11-30 12:44:06', '2026-11-30 12:44:06'),
(29, 'Admin', 'modelpage', '2026-12-01 15:52:28', '2026-12-01 15:52:28');

-- --------------------------------------------------------

--
-- Table structure for table `moduledefinition`
--

CREATE TABLE `moduledefinition` (
  `Id` int(11) NOT NULL,
  `ModuleName` varchar(100) DEFAULT NULL,
  `ModuleCode` varchar(100) DEFAULT NULL,
  `Description` varchar(256) DEFAULT NULL,
  `Icon` varchar(100) DEFAULT NULL,
  `Status` int(10) NOT NULL,
  `Created_at` datetime DEFAULT current_timestamp(),
  `Updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `moduledefinition`
--

INSERT INTO `moduledefinition` (`Id`, `ModuleName`, `ModuleCode`, `Description`, `Icon`, `Status`, `Created_at`, `Updated_at`) VALUES
(1, 'System Settings', 'syssettings', 'all the configuration of the system is done here', 'fa fa-cog', 1, '2026-11-19 15:10:07', '2026-12-03 10:18:29'),
(5, 'App Settings', 'settings', 'this are the user settings module', 'fa fa-cog', 1, '2026-11-19 16:10:13', '2026-12-03 10:19:12'),
(6, 'Tasks Management', 'Tasks', 'fa-solid fa-list-check', 'fa-regular fa-list-check', 1, '2026-11-19 16:32:43', '2026-11-20 15:16:52');

-- --------------------------------------------------------

--
-- Table structure for table `roledefinition`
--

CREATE TABLE `roledefinition` (
  `id` int(11) NOT NULL,
  `rolename` varchar(100) NOT NULL,
  `rolecode` varchar(50) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `groupmail` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roledefinition`
--

INSERT INTO `roledefinition` (`id`, `rolename`, `rolecode`, `description`, `groupmail`, `created_at`, `updated_at`) VALUES
(1, 'Administrator', 'Admin', 'This is the administrator', 'admins@company.com', '2026-11-30 09:52:53', '2026-11-30 09:53:52'),
(2, 'App Support', 'Support', 'this is for the support staff', 'support@email.com', '2026-11-30 11:14:46', '2026-11-30 11:14:46');

-- --------------------------------------------------------

--
-- Table structure for table `roletousermapping`
--

CREATE TABLE `roletousermapping` (
  `id` int(11) NOT NULL,
  `rolecode` varchar(50) NOT NULL,
  `staffid` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roletousermapping`
--

INSERT INTO `roletousermapping` (`id`, `rolecode`, `staffid`, `created_at`) VALUES
(1, 'Admin', 'admin', '2026-11-30 12:43:15');

-- --------------------------------------------------------

--
-- Table structure for table `routedefinition`
--

CREATE TABLE `routedefinition` (
  `Id` int(11) NOT NULL,
  `MenuName` varchar(100) DEFAULT NULL,
  `MenuDescription` varchar(300) DEFAULT NULL,
  `Route` varchar(100) DEFAULT NULL,
  `Type` varchar(50) DEFAULT NULL,
  `Page` varchar(255) DEFAULT NULL,
  `Module` varchar(100) DEFAULT NULL,
  `Icon` varchar(100) DEFAULT NULL,
  `Created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `SideMenu` varchar(100) DEFAULT NULL,
  `Status` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `routedefinition`
--

INSERT INTO `routedefinition` (`Id`, `MenuName`, `MenuDescription`, `Route`, `Type`, `Page`, `Module`, `Icon`, `Created_at`, `updated_at`, `SideMenu`, `Status`) VALUES
(1, 'Modules and menu', 'module and menu definition', 'modulemenu', '1', 'modulemenu.php', 'syssettings', 'fa-solid fa-receipt', NULL, NULL, '1', '1'),
(3, 'Dynamic Forms', 'this is for the dynamic form', 'dynamicforms', '1', 'dynamicform.php', 'syssettings', 'fa-solid fa-sliders', NULL, NULL, '1', '1'),
(4, 'Role Management', 'Role Definition and mappings', 'rolemanagement', '1', 'rolemanagement.php', 'settings', 'fa-solid fa-user-shield', NULL, NULL, '1', '1'),
(5, 'Login BK', 'this is for the logins', 'loginbk', '0', 'loginbk.php', 'syssettings', 'fa fa-cog', NULL, NULL, '1', '1'),
(6, 'logout', 'this is the logout', 'logout', '0', 'loginbk.php', 'syssettings', 'fa fa-cog', NULL, NULL, '1', '1'),
(7, 'syssettingsbk', 'syssettingsbk', 'syssettingbk', '0', 'syssettingsbk.php', 'syssettings', 'fa fa-cog', NULL, NULL, '0', '1'),
(8, 'appsettingbk', 'appsettingsbk', 'appsettingbk', '0', 'appsettingsbk.php', 'settings', 'fa fa-cog', NULL, NULL, '0', '1'),
(9, 'Model Page', 'this is the model page', 'modelpage', '1', 'modelpage.php', 'syssettings', 'fa fa-cog', NULL, NULL, '1', '1');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `staffid` varchar(50) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(150) NOT NULL DEFAULT '',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `failed_attempts` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `last_login_ip` varbinary(16) DEFAULT NULL,
  `password_changed_at` datetime NOT NULL DEFAULT current_timestamp(),
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `staffid`, `email`, `password_hash`, `full_name`, `is_active`, `failed_attempts`, `locked_until`, `last_login_at`, `last_login_ip`, `password_changed_at`, `created_at`, `updated_at`) VALUES
(2, 'admin', 'admin@email.com', '$2y$12$fPbjJ/Zfif0CI/HrWoTqzuQgY2dLqVJilcxvB64ZK28MicW9NF1Du', 'Ridwan', 1, 0, NULL, '2026-12-03 09:54:27', 0x7f000001, '2026-11-18 10:37:53', '2026-11-18 10:37:53', '2026-12-03 09:54:27'),
(3, 'user1', 'user1@email.com', '$2y$12$pKOugQ1v3dYjtOdVa7rNBOJhh8XdWvbaYEiFxMp2ztCDIqhvu3Vqy', 'Alice Johnson', 1, 0, NULL, NULL, NULL, '2026-11-30 13:41:13', '2026-11-30 13:41:13', '2026-11-30 13:42:01'),
(4, 'user2', 'user2@email.com', '$2y$12$FJmbRgiqtYeMg6WHoULVje5eT/d294/lBtczv6EQT16pSznJ4Ug7G', 'Bob Mensah', 1, 0, NULL, NULL, NULL, '2026-11-30 13:41:13', '2026-11-30 13:41:13', '2026-11-30 13:42:06'),
(5, 'user3', 'carol@email.com', '$2y$12$F6qJ0aJ3vDzeIlavzu0jseGLFDDVRVca6gAXdx7SxFGUQ85LPCnHK', 'Carol Adeyemi', 1, 0, NULL, NULL, NULL, '2026-11-30 13:41:14', '2026-11-30 13:41:14', '2026-11-30 13:42:11');

-- --------------------------------------------------------

--
-- Table structure for table `user_sessions`
--

CREATE TABLE `user_sessions` (
  `id` char(64) NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `staffid` varchar(50) NOT NULL,
  `ip` varbinary(16) NOT NULL,
  `user_agent` varchar(255) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `last_seen_at` datetime NOT NULL DEFAULT current_timestamp(),
  `expires_at` datetime NOT NULL,
  `revoked_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_sessions`
--

INSERT INTO `user_sessions` (`id`, `user_id`, `staffid`, `ip`, `user_agent`, `created_at`, `last_seen_at`, `expires_at`, `revoked_at`) VALUES
('0c4ebdf06b4b74f5ba55cd448c3fbcb58cae0015d89fac3cb66936a392cc1ec5', 2, '', 0x7f000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 16:34:50', '2026-11-20 17:55:42', '2026-11-21 00:34:50', NULL),
('17c901407d9e55333bdb6faca3c22c9395e305c9bd81f461de5476d6bd5208f9', 2, '', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-19 13:09:43', '2026-11-19 13:12:12', '2026-11-19 21:09:43', '2026-11-19 13:12:31'),
('1c498d4f9068a914df3402e40ea86123ac9fbb6fd9ede087486136e2f6c5d75b', 2, '', 0x7f000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-11-20 16:20:50', '2026-11-20 16:20:52', '2026-11-21 00:20:50', NULL),
('233eedc27d5b35f313d483e1f1b2db8b351f3ec9ad2a0ffcd8912b2e86cc1852', 2, '', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 09:55:37', '2026-11-20 09:55:39', '2026-11-20 17:55:37', '2026-11-20 09:55:56'),
('2c85f7601050539a701050cf94dd4f732a213e618b356e4c0ee26971bac54115', 2, '', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-19 13:56:23', '2026-11-19 21:06:30', '2026-11-19 21:56:23', NULL),
('30227557fb9b428323e39002b0d7d051900791bd613b42336d37446a0ffb263c', 2, '', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-18 11:03:27', '2026-11-18 15:54:56', '2026-11-18 19:03:27', '2026-11-18 15:55:57'),
('35429a72e9f9b3a6e56c45ddd810770ea7dbfe72b025db602f833246f4a2caa4', 2, '', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-19 12:17:30', '2026-11-19 12:17:30', '2026-11-19 20:17:30', NULL),
('4cd6e15abaa7cea3e5f7c8a6676181f5831d7cfe789d5c6f46cff0613eb1af41', 2, '', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-19 12:14:46', '2026-11-19 12:14:46', '2026-11-19 20:14:46', NULL),
('4f0f680cccb5b8da4da37a82a0dd37a3d8c1c5a774570090dc08b5a00eb26263', 2, '', 0x7f000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-30 10:41:34', '2026-11-30 14:00:30', '2026-11-30 18:41:34', '2026-11-30 14:00:32'),
('4f88ae1fe367cdce7e98ea679e4ce16e41e70c08dd70b3bf08738f5235d8db91', 2, '', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-18 15:56:13', '2026-11-18 15:56:14', '2026-11-18 23:56:13', NULL),
('55c00288a89df5fffa686713d405b42fa037e1df3cc48ef4ad5ad4b76ea1c28b', 2, '', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-19 13:54:25', '2026-11-19 13:56:02', '2026-11-19 21:54:25', '2026-11-19 13:56:06'),
('5d384f0188081f8fc4e862f9191d6ca0dfa027f5b6ce32bfcf5cd1cf1dfc15ca', 2, '', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-19 12:25:11', '2026-11-19 12:25:11', '2026-11-19 20:25:11', '2026-11-19 12:31:45'),
('625c316a5ec89306a81a1ad6963819d9eea7ee43f9799c3bd6da834175364434', 2, 'admin', 0x7f000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 10:32:31', '2026-12-02 17:14:48', '2026-12-02 18:32:31', NULL),
('626ee8cdc004c3a44047f079ffe596f5c8a61807c04827cfa797cfe6c553802c', 2, 'admin', 0x7f000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-30 14:42:57', '2026-11-30 14:42:58', '2026-11-30 22:42:57', NULL),
('627546b9b043fc927d92375d40ffb806eb28afeb8647d65e439a629c68423c97', 2, '', 0x7f000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 14:52:22', '2026-11-20 15:29:46', '2026-11-20 22:52:22', '2026-11-20 15:31:26'),
('65be8da6497f3c3269bc6de0185eabbcb758cb3bc189647b299679c139a42dbc', 2, '', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-19 12:16:10', '2026-11-19 12:16:10', '2026-11-19 20:16:10', NULL),
('7ad4740b0e962b8104fac413d3a17374ab77f8c175dde00c151f79a7acd75c71', 2, '', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-19 12:33:36', '2026-11-19 12:39:08', '2026-11-19 20:33:36', '2026-11-19 12:39:12'),
('8885b0ce0756d473be68dd3f7ef8850d71dfc80f5c8a15b96ef6e5a66a8c482f', 2, '', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-19 12:17:30', '2026-11-19 12:17:30', '2026-11-19 20:17:30', '2026-11-19 12:18:02'),
('9305b55ffd577275ceac0e3f869764517e71d9985de581ebf7478aee67622a85', 2, '', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-19 12:00:36', '2026-11-19 12:00:36', '2026-11-19 20:00:36', '2026-11-19 12:13:12'),
('9e98e0a925a8111a22514db9911a5391a535ded79d0560b8a57369f7c4a898f3', 2, 'admin', 0x7f000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-03 09:54:27', '2026-12-03 10:19:57', '2026-12-03 17:54:27', '2026-12-03 10:20:12'),
('a1f718cecb392bcda6d1509b87f5bb12e488eee4fdb0c06439aea0f6abb6dc47', 2, '', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-11-18 12:58:29', '2026-11-18 12:58:29', '2026-11-18 20:58:29', '2026-11-18 12:59:03'),
('a627ca64e874f68b86d9bff7d30568d156fae04bde83f6e0d9b0eeb5839275cb', 2, '', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-19 12:41:25', '2026-11-19 12:54:42', '2026-11-19 20:41:25', '2026-11-19 12:54:46'),
('ad4fe4c75b56805e789ab890c22cfdf023026e52f555fc8c2667ba588e20e638', 2, '', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-11-18 16:43:25', '2026-11-18 16:43:25', '2026-11-19 00:43:25', NULL),
('b061e7de88b70072deadc6e85f599ddfb07c2bea252d9f3256d622f9f60e4f17', 2, '', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-11-18 16:43:25', '2026-11-18 16:43:25', '2026-11-19 00:43:25', NULL),
('b17dbbf8aa581e7e0f5c48f0b51b70325ba1d7bf0b93d5b2e0349a9b74d5b40a', 2, '', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-19 13:01:04', '2026-11-19 13:01:06', '2026-11-19 21:01:04', '2026-11-19 13:01:56'),
('b204652268882eaf5d0c0dfe9e56c50ca80803380e6ad7fd1073aeebbb5ca0ce', 2, 'admin', 0x7f000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-01 14:08:20', '2026-12-01 16:37:12', '2026-12-01 22:08:20', '2026-12-01 16:37:21'),
('bcb14420b3af9502629391c4b9dc05ecf14f384d5e10fd1826ff91d168c0f0c4', 2, 'admin', 0x7f000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-30 14:00:36', '2026-11-30 14:38:40', '2026-11-30 22:00:36', '2026-11-30 14:42:52'),
('c2be735efc2880aafe73a5c0264ecf1fd5dbdd2d62ba80464c7e47323c08ff69', 2, '', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-19 12:16:10', '2026-11-19 12:16:10', '2026-11-19 20:16:10', '2026-11-19 12:17:05'),
('d56ad94d89d8852dd967476c966220097d92ee7774d38a9fe40049d5f68008f8', 2, '', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 09:58:55', '2026-11-20 09:58:57', '2026-11-20 17:58:55', '2026-11-20 09:59:04'),
('dc229ba2504eb6ccbb4033efe311df2f46742085e309966254d759c33a48fece', 2, '', 0x7f000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 10:42:32', '2026-11-20 12:39:22', '2026-11-20 18:42:32', NULL),
('de3884ded2db8a45b748a6937a0fbe8860a891521535c3d977f6b5c53b8348d6', 2, '', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-19 12:00:36', '2026-11-19 12:00:36', '2026-11-19 20:00:36', NULL),
('dff6473b3d0d28c4c7a9d674a938f457cdc47c235c531888da882280780253f9', 2, '', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36 Edg/154.0.0.0', '2026-11-18 12:56:17', '2026-11-18 12:56:17', '2026-11-18 20:56:17', NULL),
('e13da577f81d1c37ec9ac54549a9aec848cb658617cdb3809a6edffaf2505269', 2, '', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-19 13:45:26', '2026-11-19 13:46:09', '2026-11-19 21:45:26', '2026-11-19 13:54:02'),
('ea42905674f13ba24c6000d2cd412566bb2bdc263aab7cf5664cc13ff435a789', 2, 'admin', 0x7f000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-01 16:54:02', '2026-12-01 16:54:04', '2026-12-02 00:54:02', NULL),
('f102e0d00ebb60f6b1f2e5f305781c4affea8860005c43bbd39919a254c2fd49', 2, '', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-19 13:29:12', '2026-11-19 13:29:13', '2026-11-19 21:29:12', '2026-11-19 13:29:54'),
('faf0ee16c5bbafa4c90ee26c4a6967c3809fdb12914d45712ef315506d750020', 2, '', 0x7f000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 15:31:30', '2026-11-20 15:31:32', '2026-11-20 23:31:30', NULL),
('fb0770fdb9ac43c00ca8ed25ba2916c27836cc9480781a6218ffbda8e8d19292', 2, '', 0x00000000000000000000000000000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-19 12:14:46', '2026-11-19 12:14:46', '2026-11-19 20:14:46', '2026-11-19 12:15:55'),
('ff63fb7f19ca5141310d57618566c5be1762e6d54380af618f69f68ed3dfefd7', 2, 'admin', 0x7f000001, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-01 16:37:28', '2026-12-01 16:53:46', '2026-12-02 00:37:28', '2026-12-01 16:53:58');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `dynamic_forms`
--
ALTER TABLE `dynamic_forms`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `dynamic_forms_name_key` (`name`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_email_time` (`email`,`created_at`),
  ADD KEY `idx_ip_time` (`ip`,`created_at`);

--
-- Indexes for table `menutorole`
--
ALTER TABLE `menutorole`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_role_route` (`rolecode`,`route`),
  ADD KEY `idx_rolecode` (`rolecode`);

--
-- Indexes for table `moduledefinition`
--
ALTER TABLE `moduledefinition`
  ADD PRIMARY KEY (`Id`);

--
-- Indexes for table `roledefinition`
--
ALTER TABLE `roledefinition`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_rolecode` (`rolecode`);

--
-- Indexes for table `roletousermapping`
--
ALTER TABLE `roletousermapping`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_role_staff` (`rolecode`,`staffid`),
  ADD KEY `idx_rolecode_staff` (`rolecode`),
  ADD KEY `idx_staffid` (`staffid`);

--
-- Indexes for table `routedefinition`
--
ALTER TABLE `routedefinition`
  ADD PRIMARY KEY (`Id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `idx_staffid` (`staffid`),
  ADD KEY `idx_email_active` (`email`,`is_active`);

--
-- Indexes for table `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_expires` (`expires_at`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `dynamic_forms`
--
ALTER TABLE `dynamic_forms`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- AUTO_INCREMENT for table `menutorole`
--
ALTER TABLE `menutorole`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `moduledefinition`
--
ALTER TABLE `moduledefinition`
  MODIFY `Id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `roledefinition`
--
ALTER TABLE `roledefinition`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `roletousermapping`
--
ALTER TABLE `roletousermapping`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `routedefinition`
--
ALTER TABLE `routedefinition`
  MODIFY `Id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD CONSTRAINT `user_sessions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
