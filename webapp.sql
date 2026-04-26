-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 24, 2026 at 11:28 PM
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
-- Database: `webapp`
--

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `logintest`
--

CREATE TABLE `logintest` (
  `username` varchar(64) NOT NULL,
  `password` varchar(500) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `messagedata`
--

CREATE TABLE `messagedata` (
  `fname` text NOT NULL,
  `lname` text NOT NULL,
  `mail` varchar(255) NOT NULL,
  `subject` varchar(50) NOT NULL,
  `message` varchar(500) NOT NULL,
  `msgID` int(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `payment_status` varchar(20) NOT NULL DEFAULT 'pending',
  `stripe_checkout_session_id` varchar(255) DEFAULT NULL,
  `stripe_payment_intent_id` varchar(255) DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `line_total` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `model_year` int(11) DEFAULT NULL,
  `brand` varchar(100) DEFAULT NULL,
  `mileage_km` int(11) DEFAULT NULL,
  `fuel_type` varchar(50) DEFAULT NULL,
  `transmission` varchar(50) DEFAULT NULL,
  `exterior_color` varchar(50) DEFAULT NULL,
  `condition_status` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock` int(11) DEFAULT 0,
  `image_url` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `model_year`, `brand`, `mileage_km`, `fuel_type`, `transmission`, `exterior_color`, `condition_status`, `description`, `price`, `stock`, `image_url`, `created_at`) VALUES
(1, 'Mitsubishi Lancer GLX', 1998, 'Mitsubishi', 230000, 'Petrol', 'Manual', 'Burgundy Red', 'Certified Pre-Owned', 'A Masterpiece of Simplicity. A Legend of Performance.', 12500.00, 1, 'Images/Vehicles/lancer.jpeg', '2026-04-23 17:38:00'),
(2, 'Volkswagen Beetle', 1971, 'Volkswagen', NULL, 'Petrol', 'Manual', 'Mclaren Orange', 'Certified Pre-Owned', 'If you sold your soul in the \'80s, here\'s your chance to buy it back.', 10500.00, 1, 'Images/Vehicles/vw.jpeg', '2026-04-23 17:38:00'),
(3, 'Renault Logan', 2016, 'Renault ', 31000, 'Petrol', 'Automatic', 'Fridge White', 'Like New', 'Compact sedan known for its focus on affordability, reliability, and spaciousness.', 14600.00, 1, 'Images/Vehicles/logan.jpg', '2026-04-23 17:38:00'),
(4, 'Renault Kadjar', 2019, 'Renault', 65000, 'Petrol', 'Automatic', 'Dune Beige', 'Certified Pre-Owned', 'Versatile compact crossover that strikes a balance between rugged SUV styling and refined urban comfort.', 21950.00, 0, 'Images/Vehicles/kadjar.jpeg', '2026-04-23 17:38:00'),
(5, 'Adham Pro Max', 2004, 'Adham', 100000, 'Food', 'Automatic', 'White', 'Like New', 'Ragel Gada3', 100000.00, 1, 'Images/Vehicles/adham.jpeg', '2026-04-23 17:38:00'),
(6, 'MG 7 Luxury', 2025, 'MG', 9800, 'Petrol', 'Automatic', 'Pearl White', 'Certified Pre-Owned', 'MG7 introduces an unmatched equilibrium with its perfectioned mixture of sporty performance and elegance.', 42300.00, 1, 'Images/Vehicles/mg.jpg', '2026-04-23 17:38:00'),
(7, 'Chevrolet Optra LT ', 2026, 'Chevrolet ', 0, 'Petrol', 'Automatic', 'Ming Blue', 'New', 'Reliable every-day car, where convenience meets modernization. Experience the future of driving, the perfect blend of comfort and practicality.', 24230.00, 1, 'Images/Vehicles/optra.jpg', '2026-04-23 17:38:00'),
(8, 'BAJAJ RE 4S', 2026, 'Bajaj', 0, 'Petrol', NULL, 'Red/Beige', 'New', 'three-wheeler known for its reliability in urban transport and cargo delivery. ', 4230.00, 3, 'Images/Vehicles/tuktuk.jpg', '2026-04-23 17:38:00');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(500) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `display_name` varchar(255) DEFAULT NULL,
  `oauth_provider` varchar(50) DEFAULT NULL,
  `oauth_subject` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `email`, `display_name`, `oauth_provider`, `oauth_subject`) VALUES
(1, 'admin', '$2y$10$ph/QffhVNBi57eLszBdEI.LJVNYNXDpTRodoRrHKp7S74lKTyxuJa', 'admin@zms.local', 'ZMS Admin', NULL, NULL),
(6, 'Aly', '$2y$10$7GiwAkauVswTn1FMlFmLweOjU0UG6XXaSXQtOk6F5BZxLsbhXAS2q', NULL, NULL, NULL, NULL),
(8, 'midooosama311', '$2y$10$t8EatxDRVs/qf6mMidk8ruZr1No9fWsT6yZCWxumD1XhWsT18xoUK', 'midooosama311@gmail.com', 'Mohamed Osama', 'google', '106215309394322135591');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_cart_item` (`user_id`,`product_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `messagedata`
--
ALTER TABLE `messagedata`
  ADD PRIMARY KEY (`msgID`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_orders_user` (`user_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_order_items_order` (`order_id`),
  ADD KEY `fk_order_items_product` (`product_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `messagedata`
--
ALTER TABLE `messagedata`
  MODIFY `msgID` int(50) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cart`
--
ALTER TABLE `cart`
  ADD CONSTRAINT `cart_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cart_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
