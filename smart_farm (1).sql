-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 04, 2025 at 05:33 AM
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
-- Database: `smart_farm`
--

-- --------------------------------------------------------

--
-- Table structure for table `tb_control`
--

CREATE TABLE `tb_control` (
  `id` int(11) NOT NULL,
  `pump_status` tinyint(4) DEFAULT 0,
  `start_time` time DEFAULT '06:00:00',
  `end_time` time DEFAULT '18:00:00',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tb_control`
--

INSERT INTO `tb_control` (`id`, `pump_status`, `start_time`, `end_time`, `created_at`, `updated_at`) VALUES
(1, 0, '10:00:00', '10:55:00', '2025-12-03 10:34:29', '2025-12-03 10:55:00');

-- --------------------------------------------------------

--
-- Table structure for table `tb_log`
--

CREATE TABLE `tb_log` (
  `id` int(11) NOT NULL,
  `temperature` decimal(5,2) DEFAULT NULL,
  `humidity` decimal(5,2) DEFAULT NULL,
  `ph` decimal(4,2) DEFAULT NULL,
  `ec` decimal(5,2) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tb_log`
--

INSERT INTO `tb_log` (`id`, `temperature`, `humidity`, `ph`, `ec`, `created_at`) VALUES
(1, NULL, NULL, NULL, NULL, '2025-12-03 10:34:58'),
(2, NULL, NULL, NULL, NULL, '2025-12-03 10:35:05'),
(3, NULL, NULL, NULL, NULL, '2025-12-03 10:35:08'),
(4, NULL, NULL, NULL, NULL, '2025-12-03 10:35:19'),
(5, NULL, NULL, NULL, NULL, '2025-12-03 10:35:39'),
(6, NULL, NULL, NULL, NULL, '2025-12-03 10:35:54'),
(7, NULL, NULL, NULL, NULL, '2025-12-03 10:36:01'),
(8, NULL, NULL, NULL, NULL, '2025-12-03 10:46:41'),
(9, 40.00, 32.00, 50.00, 40.00, NULL),
(10, 50.00, 60.00, 70.00, 40.00, '2025-12-03 10:55:24');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `tb_control`
--
ALTER TABLE `tb_control`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tb_log`
--
ALTER TABLE `tb_log`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `tb_log`
--
ALTER TABLE `tb_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
