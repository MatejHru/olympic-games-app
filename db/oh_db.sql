-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Hostiteľ: db
-- Čas generovania: Št 12.Mar 2026, 22:20
-- Verzia serveru: 11.8.6-MariaDB-ubu2404
-- Verzia PHP: 8.3.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Databáza: `app_db`
--

-- --------------------------------------------------------

--
-- Štruktúra tabuľky pre tabuľku `city`
--

CREATE TABLE `city` (
  `city_id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `country_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Štruktúra tabuľky pre tabuľku `country`
--

CREATE TABLE `country` (
  `country_id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `code` varchar(3) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Štruktúra tabuľky pre tabuľku `discipline`
--

CREATE TABLE `discipline` (
  `discipline_id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Štruktúra tabuľky pre tabuľku `login_history`
--

CREATE TABLE `login_history` (
  `login_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `login_type` enum('LOCAL','OAUTH') NOT NULL,
  `logged_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Štruktúra tabuľky pre tabuľku `olympic_games`
--

CREATE TABLE `olympic_games` (
  `oh_id` int(11) NOT NULL,
  `year` int(11) NOT NULL,
  `oh_order` int(11) DEFAULT NULL,
  `type` enum('LOH','ZOH') NOT NULL,
  `city_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Štruktúra tabuľky pre tabuľku `person`
--

CREATE TABLE `person` (
  `person_id` int(11) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `birth_day` date NOT NULL,
  `birth_city_id` int(11) NOT NULL,
  `death_day` date DEFAULT NULL,
  `death_city_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Štruktúra tabuľky pre tabuľku `result`
--

CREATE TABLE `result` (
  `result_id` int(11) NOT NULL,
  `placement` int(11) NOT NULL,
  `person_id` int(11) NOT NULL,
  `olympics_id` int(11) NOT NULL,
  `discipline_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Štruktúra tabuľky pre tabuľku `user_account`
--

CREATE TABLE `user_account` (
  `account_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `tfa_secret` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Kľúče pre exportované tabuľky
--

--
-- Indexy pre tabuľku `city`
--
ALTER TABLE `city`
  ADD PRIMARY KEY (`city_id`),
  ADD UNIQUE KEY `uq_city_name_country` (`name`,`country_id`),
  ADD KEY `city_country` (`country_id`);

--
-- Indexy pre tabuľku `country`
--
ALTER TABLE `country`
  ADD PRIMARY KEY (`country_id`),
  ADD UNIQUE KEY `uq_country_name` (`name`),
  ADD UNIQUE KEY `uq_country_code` (`code`);

--
-- Indexy pre tabuľku `discipline`
--
ALTER TABLE `discipline`
  ADD PRIMARY KEY (`discipline_id`),
  ADD UNIQUE KEY `uq_discipline_name` (`name`);

--
-- Indexy pre tabuľku `login_history`
--
ALTER TABLE `login_history`
  ADD PRIMARY KEY (`login_id`),
  ADD KEY `fk_lh_user` (`user_id`);

--
-- Indexy pre tabuľku `olympic_games`
--
ALTER TABLE `olympic_games`
  ADD PRIMARY KEY (`oh_id`),
  ADD UNIQUE KEY `uq_olympics_type_year` (`type`,`year`),
  ADD KEY `host_country` (`city_id`);

--
-- Indexy pre tabuľku `person`
--
ALTER TABLE `person`
  ADD PRIMARY KEY (`person_id`),
  ADD KEY `birth_city` (`birth_city_id`),
  ADD KEY `death_city` (`death_city_id`);

--
-- Indexy pre tabuľku `result`
--
ALTER TABLE `result`
  ADD PRIMARY KEY (`result_id`),
  ADD UNIQUE KEY `uq_result_triplet` (`person_id`,`olympics_id`,`discipline_id`),
  ADD KEY `result_olympics` (`olympics_id`),
  ADD KEY `result_discipline` (`discipline_id`);

--
-- Indexy pre tabuľku `user_account`
--
ALTER TABLE `user_account`
  ADD PRIMARY KEY (`account_id`),
  ADD UNIQUE KEY `uq_email` (`email`);

--
-- AUTO_INCREMENT pre exportované tabuľky
--

--
-- AUTO_INCREMENT pre tabuľku `city`
--
ALTER TABLE `city`
  MODIFY `city_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pre tabuľku `country`
--
ALTER TABLE `country`
  MODIFY `country_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pre tabuľku `discipline`
--
ALTER TABLE `discipline`
  MODIFY `discipline_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pre tabuľku `login_history`
--
ALTER TABLE `login_history`
  MODIFY `login_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pre tabuľku `olympic_games`
--
ALTER TABLE `olympic_games`
  MODIFY `oh_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pre tabuľku `person`
--
ALTER TABLE `person`
  MODIFY `person_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pre tabuľku `result`
--
ALTER TABLE `result`
  MODIFY `result_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pre tabuľku `user_account`
--
ALTER TABLE `user_account`
  MODIFY `account_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Obmedzenie pre exportované tabuľky
--

--
-- Obmedzenie pre tabuľku `city`
--
ALTER TABLE `city`
  ADD CONSTRAINT `city_country` FOREIGN KEY (`country_id`) REFERENCES `country` (`country_id`);

--
-- Obmedzenie pre tabuľku `login_history`
--
ALTER TABLE `login_history`
  ADD CONSTRAINT `fk_lh_user` FOREIGN KEY (`user_id`) REFERENCES `user_account` (`account_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Obmedzenie pre tabuľku `olympic_games`
--
ALTER TABLE `olympic_games`
  ADD CONSTRAINT `host_country` FOREIGN KEY (`city_id`) REFERENCES `city` (`city_id`);

--
-- Obmedzenie pre tabuľku `person`
--
ALTER TABLE `person`
  ADD CONSTRAINT `birth_city` FOREIGN KEY (`birth_city_id`) REFERENCES `city` (`city_id`),
  ADD CONSTRAINT `death_city` FOREIGN KEY (`death_city_id`) REFERENCES `city` (`city_id`);

--
-- Obmedzenie pre tabuľku `result`
--
ALTER TABLE `result`
  ADD CONSTRAINT `result_discipline` FOREIGN KEY (`discipline_id`) REFERENCES `discipline` (`discipline_id`),
  ADD CONSTRAINT `result_olympics` FOREIGN KEY (`olympics_id`) REFERENCES `olympic_games` (`oh_id`),
  ADD CONSTRAINT `result_person` FOREIGN KEY (`person_id`) REFERENCES `person` (`person_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
