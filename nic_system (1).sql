-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 01, 2026 at 10:25 PM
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
-- Database: `nic_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `admin_id` int(11) NOT NULL,
  `username` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `date_deleted` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`admin_id`, `username`, `email`, `password`, `created_at`, `updated_at`, `date_deleted`) VALUES
(1, 'abdirahman mohamed', 'abdirahmanmohamed@gmail.com', '$2y$10$ZGfw8iXrjs/uXXK2tyk/OOJjyrehNHe0PeVpYrmrze4clSop8O6ta', '2026-01-20 20:47:01', '2026-01-20 20:47:01', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `nic_records`
--

CREATE TABLE `nic_records` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `dob` date NOT NULL,
  `gender` varchar(10) NOT NULL,
  `marital_status` varchar(20) NOT NULL,
  `citizenship` varchar(20) NOT NULL,
  `mother_name` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `phone_number` varchar(15) DEFAULT NULL,
  `occupation` varchar(100) DEFAULT NULL,
  `additional_info` text DEFAULT NULL,
  `nic_number` varchar(20) NOT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `date_created` timestamp NOT NULL DEFAULT current_timestamp(),
  `date_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `status` varchar(20) DEFAULT 'pending',
  `remarks` text DEFAULT NULL,
  `status_updated` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `nic_records`
--

INSERT INTO `nic_records` (`id`, `full_name`, `dob`, `gender`, `marital_status`, `citizenship`, `mother_name`, `address`, `phone_number`, `occupation`, `additional_info`, `nic_number`, `photo_path`, `date_created`, `date_updated`, `status`, `remarks`, `status_updated`) VALUES
(1, 'abdirahman mohamed', '2021-01-19', 'Male', 'Single', 'Citizen', 'nimco abdulle', 'Garasbaleey', '6172272728', 'mamuule', '', 'SOM000001', 'uploads/6970ba2a71f43_retouch_2025040416230052.jpg', '2026-01-20 21:15:24', '2026-01-23 09:12:54', 'approved', 'same name', '2026-01-22 23:22:16'),
(2, 'abdirahman mohamed abdulle', '2007-10-20', 'Male', 'Single', 'Citizen', 'nimco abdulle', 'Hodan', '+252619655335', 'Arday', 'Muwaadin somaliyeed ', 'SOM000002', 'uploads/69708293b6a1b_IMG-20240822-WA0003.jpg', '2026-01-21 05:38:59', '2026-01-23 10:38:27', 'rejected', '', '2026-01-23 13:38:27');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `nic_records`
--
ALTER TABLE `nic_records`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nic_number` (`nic_number`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `admin_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `nic_records`
--
ALTER TABLE `nic_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
