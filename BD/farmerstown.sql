-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Hôte : localhost
-- Généré le : mar. 30 déc. 2025 à 17:01
-- Version du serveur : 10.11.13-MariaDB-0ubuntu0.24.04.1-log
-- Version de PHP : 8.3.6

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `farmerstown`
--

-- --------------------------------------------------------

--
-- Structure de la table `culture`
--

CREATE TABLE `culture` (
  `cultureid` int(11) NOT NULL,
  `culturename` varchar(45) NOT NULL,
  `culturecultivetime` time NOT NULL,
  `culturemin` int(11) NOT NULL,
  `culturemax` int(11) NOT NULL,
  `culturesaison` int(11) NOT NULL,
  `cultureprix` int(11) NOT NULL,
  `qte_vendue` int(11) DEFAULT NULL,
  `prix_vente` decimal(5,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

--
-- Déchargement des données de la table `culture`
--

INSERT INTO `culture` (`cultureid`, `culturename`, `culturecultivetime`, `culturemin`, `culturemax`, `culturesaison`, `cultureprix`, `qte_vendue`, `prix_vente`) VALUES
(1, 'blé', '00:01:00', 1, 3, 3, 1, 206, 2.00),
(2, 'maïs', '00:01:00', 1, 3, 2, 2, 353, 3.00),
(3, 'patate', '00:01:00', 1, 3, 1, 3, 523, 4.00),
(4, 'oignon', '00:01:00', 1, 3, 4, 4, 312, 5.00),
(5, 'carotte', '00:01:00', 1, 3, 1, 5, 115, 6.00),
(6, 'salade', '00:01:00', 1, 3, 3, 6, 80, 7.00),
(7, 'tomate', '00:01:00', 1, 3, 2, 7, 66, 8.00),
(8, 'betterave', '00:01:00', 1, 3, 4, 8, 124, 9.00),
(9, 'tournesol', '00:01:00', 1, 3, 2, 9, 416, 10.00),
(110, 'oeuf', '00:00:00', 0, 0, 0, 0, 100, 1.00),
(111, 'plume', '00:00:00', 0, 0, 0, 0, 100, 1.00),
(112, 'cuisse', '00:00:00', 0, 0, 0, 0, 100, 1.00),
(130, 'lait de vache', '00:00:00', 0, 0, 0, 0, 100, 1.00),
(131, 'steack', '00:00:00', 0, 0, 0, 0, 100, 1.00),
(150, 'laine', '00:00:00', 0, 0, 0, 0, 100, 1.00),
(151, 'cote', '00:00:00', 0, 0, 0, 0, 100, 1.00),
(170, 'bacon', '00:00:00', 0, 0, 0, 0, 100, 1.00),
(190, 'lait de chevre', '00:00:00', 0, 0, 0, 0, 100, 1.00),
(1001, 'poulet', '00:01:00', 2, 7, 0, 1, 0, 0.00),
(1003, 'vache', '00:01:00', 2, 7, 0, 1, 0, 0.00),
(1005, 'mouton', '00:01:00', 2, 7, 0, 1, 0, 0.00),
(1007, 'cochon', '00:01:00', 2, 7, 0, 1, 0, 0.00),
(1009, 'chevre', '00:01:00', 2, 7, 0, 1, 0, 0.00);

-- --------------------------------------------------------

--
-- Structure de la table `estami`
--

CREATE TABLE `estami` (
  `estamiid` int(11) NOT NULL,
  `playerid1` int(11) NOT NULL,
  `playerid2` int(11) NOT NULL
) ;

-- --------------------------------------------------------

--
-- Structure de la table `estcultive`
--

CREATE TABLE `estcultive` (
  `estcultiveid` int(11) NOT NULL,
  `estcultivecultureid` int(11) NOT NULL,
  `estcultiveterrainid` int(11) NOT NULL,
  `dateplante` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `estpossede`
--

CREATE TABLE `estpossede` (
  `estpossedeid` int(11) NOT NULL,
  `estpossedeidchamp` int(11) NOT NULL,
  `estpossedeidplayer` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `message`
--

CREATE TABLE `message` (
  `messageid` int(11) NOT NULL,
  `messageauthorid` int(11) NOT NULL,
  `messagereceiverid` int(11) NOT NULL,
  `messagecontent` text NOT NULL,
  `messagetime` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `notifications`
--

CREATE TABLE `notifications` (
  `notifid` int(11) NOT NULL,
  `playerid` int(11) NOT NULL,
  `notiforigin` int(11) NOT NULL,
  `notiftype` int(11) NOT NULL,
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `password_reset`
--

CREATE TABLE `password_reset` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expiry` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `player`
--

CREATE TABLE `player` (
  `playerid` int(11) NOT NULL,
  `playerpseudo` varchar(45) NOT NULL,
  `playeremail` varchar(45) NOT NULL,
  `playermdp` varchar(255) NOT NULL,
  `playersolde` int(11) NOT NULL,
  `playerindiceeco` decimal(4,2) NOT NULL,
  `playerstockmax` int(11) NOT NULL,
  `playerxp` int(11) NOT NULL,
  `playercreationdate` date NOT NULL,
  `playersignalement` int(11) DEFAULT NULL,
  `playerplayingtime` time DEFAULT NULL,
  `playerlastonline` datetime NOT NULL,
  `playeradmin` tinyint(4) DEFAULT NULL,
  `banned` tinyint(1) DEFAULT 0,
  `playerbanneduntil` datetime DEFAULT NULL,
  `playerbanreason` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `saison`
--

CREATE TABLE `saison` (
  `saisonid` int(11) NOT NULL,
  `saisondateref` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

--
-- Déchargement des données de la table `saison`
--

INSERT INTO `saison` (`saisonid`, `saisondateref`) VALUES
(1, '2025-12-01 00:00:01');

-- --------------------------------------------------------

--
-- Structure de la table `stock`
--

CREATE TABLE `stock` (
  `stockid` int(11) NOT NULL,
  `playerid` int(11) NOT NULL,
  `cultureid` int(11) NOT NULL,
  `quantite` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `succes`
--

CREATE TABLE `succes` (
  `succesid` int(11) NOT NULL,
  `succesname` varchar(45) NOT NULL,
  `succeslabel` text DEFAULT NULL,
  `succesquantite` int(11) NOT NULL,
  `succesunite` varchar(45) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `terrain`
--

CREATE TABLE `terrain` (
  `terrainid` int(11) NOT NULL,
  `terrainboost` int(11) NOT NULL,
  `terrainarrose` datetime DEFAULT NULL,
  `terrainarrosageauto` tinyint(1) NOT NULL DEFAULT 0,
  `terrainemployeniv` int(1) NOT NULL DEFAULT 0,
  `terraintype` int(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `culture`
--
ALTER TABLE `culture`
  ADD PRIMARY KEY (`cultureid`);

--
-- Index pour la table `estami`
--
ALTER TABLE `estami`
  ADD PRIMARY KEY (`estamiid`),
  ADD KEY `idx_estami_p1` (`playerid1`),
  ADD KEY `idx_estami_p2` (`playerid2`);

--
-- Index pour la table `estcultive`
--
ALTER TABLE `estcultive`
  ADD PRIMARY KEY (`estcultiveid`),
  ADD KEY `idx_estcultive_culture` (`estcultivecultureid`),
  ADD KEY `idx_estcultive_terrain` (`estcultiveterrainid`);

--
-- Index pour la table `estpossede`
--
ALTER TABLE `estpossede`
  ADD PRIMARY KEY (`estpossedeid`),
  ADD KEY `idx_estpossede_player` (`estpossedeidplayer`),
  ADD KEY `idx_estpossede_terrain` (`estpossedeidchamp`);

--
-- Index pour la table `message`
--
ALTER TABLE `message`
  ADD PRIMARY KEY (`messageid`),
  ADD KEY `idx_message_author` (`messageauthorid`),
  ADD KEY `idx_message_receiver` (`messagereceiverid`);

--
-- Index pour la table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notifid`);

--
-- Index pour la table `password_reset`
--
ALTER TABLE `password_reset`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token` (`token`);

--
-- Index pour la table `player`
--
ALTER TABLE `player`
  ADD UNIQUE KEY `playerid_UNIQUE` (`playerid`),
  ADD UNIQUE KEY `playeremail_UNIQUE` (`playeremail`),
  ADD KEY `idx_banned` (`banned`),
  ADD KEY `idx_money` (`playersolde`);

--
-- Index pour la table `saison`
--
ALTER TABLE `saison`
  ADD PRIMARY KEY (`saisonid`);

--
-- Index pour la table `stock`
--
ALTER TABLE `stock`
  ADD PRIMARY KEY (`stockid`),
  ADD KEY `fk_stock_player` (`playerid`),
  ADD KEY `fk_stock_culture` (`cultureid`);

--
-- Index pour la table `succes`
--
ALTER TABLE `succes`
  ADD PRIMARY KEY (`succesid`);

--
-- Index pour la table `terrain`
--
ALTER TABLE `terrain`
  ADD PRIMARY KEY (`terrainid`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `culture`
--
ALTER TABLE `culture`
  MODIFY `cultureid` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2006;

--
-- AUTO_INCREMENT pour la table `estami`
--
ALTER TABLE `estami`
  MODIFY `estamiid` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `estcultive`
--
ALTER TABLE `estcultive`
  MODIFY `estcultiveid` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=981;

--
-- AUTO_INCREMENT pour la table `estpossede`
--
ALTER TABLE `estpossede`
  MODIFY `estpossedeid` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=124;

--
-- AUTO_INCREMENT pour la table `message`
--
ALTER TABLE `message`
  MODIFY `messageid` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=60;

--
-- AUTO_INCREMENT pour la table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notifid` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT pour la table `password_reset`
--
ALTER TABLE `password_reset`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT pour la table `player`
--
ALTER TABLE `player`
  MODIFY `playerid` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT pour la table `saison`
--
ALTER TABLE `saison`
  MODIFY `saisonid` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `stock`
--
ALTER TABLE `stock`
  MODIFY `stockid` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=284;

--
-- AUTO_INCREMENT pour la table `succes`
--
ALTER TABLE `succes`
  MODIFY `succesid` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `terrain`
--
ALTER TABLE `terrain`
  MODIFY `terrainid` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=135;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `estami`
--
ALTER TABLE `estami`
  ADD CONSTRAINT `fk_estami_player1` FOREIGN KEY (`playerid1`) REFERENCES `player` (`playerid`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_estami_player2` FOREIGN KEY (`playerid2`) REFERENCES `player` (`playerid`) ON DELETE CASCADE;

--
-- Contraintes pour la table `estcultive`
--
ALTER TABLE `estcultive`
  ADD CONSTRAINT `fk_estcultive_culture` FOREIGN KEY (`estcultivecultureid`) REFERENCES `culture` (`cultureid`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_estcultive_terrain` FOREIGN KEY (`estcultiveterrainid`) REFERENCES `terrain` (`terrainid`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `estpossede`
--
ALTER TABLE `estpossede`
  ADD CONSTRAINT `fk_estpossede_player` FOREIGN KEY (`estpossedeidplayer`) REFERENCES `player` (`playerid`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_estpossede_terrain` FOREIGN KEY (`estpossedeidchamp`) REFERENCES `terrain` (`terrainid`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `message`
--
ALTER TABLE `message`
  ADD CONSTRAINT `fk_message_author` FOREIGN KEY (`messageauthorid`) REFERENCES `player` (`playerid`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_message_receiver` FOREIGN KEY (`messagereceiverid`) REFERENCES `player` (`playerid`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `stock`
--
ALTER TABLE `stock`
  ADD CONSTRAINT `fk_stock_culture` FOREIGN KEY (`cultureid`) REFERENCES `culture` (`cultureid`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_stock_player` FOREIGN KEY (`playerid`) REFERENCES `player` (`playerid`) ON DELETE CASCADE ON UPDATE CASCADE;

DELIMITER $$
--
-- Évènements
--
CREATE DEFINER=`farmer`@`%` EVENT `cleanup_old_notifications` ON SCHEDULE EVERY 1 DAY STARTS '2025-12-09 14:07:47' ON COMPLETION NOT PRESERVE ENABLE DO DELETE FROM notifications WHERE notifread = 1$$

DELIMITER ;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
