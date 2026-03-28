-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1:3306
-- Généré le : ven. 27 mars 2026 à 13:29
-- Version du serveur : 9.1.0
-- Version de PHP : 8.3.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `gestionentrepot`
--

-- --------------------------------------------------------

--
-- Structure de la table `alertes`
--

DROP TABLE IF EXISTS `alertes`;
CREATE TABLE IF NOT EXISTS `alertes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `produit_id` int NOT NULL,
  `entrepot_id` int NOT NULL,
  `type_alerte` enum('stock_faible','stock_critique','rupture') NOT NULL,
  `message` text,
  `niveau` enum('info','warning','critique') DEFAULT 'warning',
  `statut` enum('active','traitee') DEFAULT 'active',
  `date_creation` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `produit_id` (`produit_id`),
  KEY `entrepot_id` (`entrepot_id`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `alertes`
--

INSERT INTO `alertes` (`id`, `produit_id`, `entrepot_id`, `type_alerte`, `message`, `niveau`, `statut`, `date_creation`) VALUES
(1, 1, 1, 'stock_faible', 'Stock faible pour Ordinateur Portable (12 unités restantes)', 'warning', 'active', '2026-03-26 07:37:33'),
(2, 2, 2, 'stock_critique', 'Stock critique pour Souris Sans Fil (3 unités restantes)', 'critique', 'active', '2026-03-26 07:37:33'),
(3, 4, 2, 'rupture', 'Rupture de stock pour Écran 24 pouces', 'critique', 'active', '2026-03-26 07:37:33');

-- --------------------------------------------------------

--
-- Structure de la table `categories`
--

DROP TABLE IF EXISTS `categories`;
CREATE TABLE IF NOT EXISTS `categories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `description` text,
  `actif` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Structure de la table `clients`
--

DROP TABLE IF EXISTS `clients`;
CREATE TABLE IF NOT EXISTS `clients` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `adresse` text,
  `ville` varchar(100) DEFAULT NULL,
  `code_postal` varchar(10) DEFAULT NULL,
  `date_naissance` date DEFAULT NULL,
  `actif` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=MyISAM AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `clients`
--

INSERT INTO `clients` (`id`, `nom`, `prenom`, `email`, `telephone`, `adresse`, `ville`, `code_postal`, `date_naissance`, `actif`, `created_at`, `updated_at`) VALUES
(1, 'Dupont', 'Jean', 'jean.dupont@email.com', '06 12 34 56 78', '15 rue de Paris', 'Paris', '75001', NULL, 1, '2026-03-26 07:32:05', '2026-03-26 07:32:05'),
(2, 'Martin', 'Sophie', 'sophie.martin@email.com', '06 23 45 67 89', '23 avenue de Lyon', 'Lyon', '69001', NULL, 1, '2026-03-26 07:32:05', '2026-03-26 07:32:05'),
(3, 'Bernard', 'Pierre', 'pierre.bernard@email.com', '06 34 56 78 90', '45 boulevard Marseille', 'Marseille', '13001', NULL, 1, '2026-03-26 07:32:05', '2026-03-26 07:32:05'),
(4, 'Petit', 'Marie', 'marie.petit@email.com', '06 45 67 89 01', '78 rue de Bordeaux', 'Bordeaux', '33000', NULL, 1, '2026-03-26 07:32:05', '2026-03-26 07:32:05'),
(5, 'Robert', 'Nicolas', 'nicolas.robert@email.com', '06 56 78 90 12', '12 avenue de Lille', 'Lille', '59000', NULL, 1, '2026-03-26 07:32:05', '2026-03-26 07:32:05');

-- --------------------------------------------------------

--
-- Structure de la table `commandes`
--

DROP TABLE IF EXISTS `commandes`;
CREATE TABLE IF NOT EXISTS `commandes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `reference` varchar(50) NOT NULL,
  `client_id` int DEFAULT NULL,
  `entrepot_id` int NOT NULL,
  `date_commande` date NOT NULL,
  `statut` enum('brouillon','confirmee','preparation','expediee','livree','annulee') DEFAULT 'brouillon',
  `total_ht` decimal(10,2) DEFAULT '0.00',
  `total_ttc` decimal(10,2) DEFAULT '0.00',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reference` (`reference`),
  KEY `entrepot_id` (`entrepot_id`),
  KEY `created_by` (`created_by`)
) ENGINE=MyISAM AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `commandes`
--

INSERT INTO `commandes` (`id`, `reference`, `client_id`, `entrepot_id`, `date_commande`, `statut`, `total_ht`, `total_ttc`, `created_by`, `created_at`) VALUES
(1, 'CMD-20260325-0001', 1, 1, '2025-03-20', 'livree', 1049.97, 1049.97, 2, '2026-03-26 07:32:37'),
(2, 'CMD-20260325-0002', 2, 1, '2025-03-22', 'livree', 299.98, 299.98, 2, '2026-03-26 07:32:37'),
(3, 'CMD-20260325-0003', 3, 2, '2025-03-23', 'preparation', 799.98, 799.98, 2, '2026-03-26 07:32:37'),
(4, 'CMD-20260325-0004', 1, 1, '2025-03-24', 'confirmee', 149.99, 149.99, 2, '2026-03-26 07:32:37'),
(5, 'CMD-20260325-0005', 4, 2, '2025-03-25', 'brouillon', 399.98, 399.98, 2, '2026-03-26 07:32:37');

-- --------------------------------------------------------

--
-- Structure de la table `emplacements`
--

DROP TABLE IF EXISTS `emplacements`;
CREATE TABLE IF NOT EXISTS `emplacements` (
  `id` int NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `nom` varchar(100) DEFAULT NULL,
  `zone_id` int NOT NULL,
  `type_emplacement` enum('palette','casier','etagere','sol') DEFAULT 'etagere',
  `largeur` decimal(10,2) DEFAULT NULL,
  `profondeur` decimal(10,2) DEFAULT NULL,
  `hauteur` decimal(10,2) DEFAULT NULL,
  `capacite_max` int DEFAULT '0',
  `capacite_utilisee` int DEFAULT '0',
  `statut` enum('libre','occupe','reserve','maintenance') DEFAULT 'libre',
  `code_barre` varchar(100) DEFAULT NULL,
  `coord_x` int DEFAULT NULL,
  `coord_y` int DEFAULT NULL,
  `coord_z` int DEFAULT NULL,
  `actif` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  KEY `idx_code` (`code`),
  KEY `idx_statut` (`statut`),
  KEY `idx_zone` (`zone_id`)
) ENGINE=MyISAM AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `emplacements`
--

INSERT INTO `emplacements` (`id`, `code`, `nom`, `zone_id`, `type_emplacement`, `largeur`, `profondeur`, `hauteur`, `capacite_max`, `capacite_utilisee`, `statut`, `code_barre`, `coord_x`, `coord_y`, `coord_z`, `actif`, `created_at`, `updated_at`) VALUES
(1, 'A-01-01', 'Allée A - Étagère 1', 2, 'etagere', NULL, NULL, NULL, 50, 0, 'libre', NULL, 1, 1, 1, 1, '2026-03-26 06:11:31', '2026-03-26 06:36:03'),
(2, 'A-01-02', 'Allée A - Étagère 2', 2, 'etagere', NULL, NULL, NULL, 50, 0, 'libre', NULL, 1, 2, 1, 1, '2026-03-26 06:11:31', '2026-03-26 06:11:31'),
(3, 'A-01-03', 'Allée A - Étagère 3', 2, 'etagere', NULL, NULL, NULL, 50, 0, 'libre', NULL, 1, 3, 1, 1, '2026-03-26 06:11:31', '2026-03-26 06:11:31'),
(4, 'B-01-01', 'Allée B - Palette 1', 2, 'palette', NULL, NULL, NULL, 100, 0, 'libre', NULL, 2, 1, 1, 1, '2026-03-26 06:11:31', '2026-03-26 06:11:31'),
(5, 'B-01-02', 'Allée B - Palette 2', 2, 'palette', NULL, NULL, NULL, 100, 0, 'libre', NULL, 2, 2, 1, 1, '2026-03-26 06:11:31', '2026-03-26 06:11:31');

-- --------------------------------------------------------

--
-- Structure de la table `entrepots`
--

DROP TABLE IF EXISTS `entrepots`;
CREATE TABLE IF NOT EXISTS `entrepots` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `code` varchar(20) DEFAULT NULL,
  `localisation` varchar(255) DEFAULT NULL,
  `capacite` int DEFAULT NULL,
  `statut` varchar(20) DEFAULT 'Actif',
  `actif` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `entrepots`
--

INSERT INTO `entrepots` (`id`, `nom`, `code`, `localisation`, `capacite`, `statut`, `actif`, `created_at`) VALUES
(1, 'Entrepôt Principal', 'WH001', 'Paris', 5000, 'Actif', 1, '2026-03-25 15:25:57'),
(2, 'Entrepôt Secondaire', 'WH002', 'Lyon', 3000, 'Actif', 1, '2026-03-25 15:25:57');

-- --------------------------------------------------------

--
-- Structure de la table `fournisseurs`
--

DROP TABLE IF EXISTS `fournisseurs`;
CREATE TABLE IF NOT EXISTS `fournisseurs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `code` varchar(50) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `adresse` text,
  `ville` varchar(100) DEFAULT NULL,
  `siret` varchar(14) DEFAULT NULL,
  `delai_livraison` int DEFAULT '7',
  `actif` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=MyISAM AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `fournisseurs`
--

INSERT INTO `fournisseurs` (`id`, `nom`, `code`, `email`, `telephone`, `adresse`, `ville`, `siret`, `delai_livraison`, `actif`, `created_at`, `updated_at`) VALUES
(1, 'TechDistribution', 'FOUR-001', 'contact@techdistri.com', '01 23 45 67 89', '123 avenue de la Tech', 'Paris', '12345678901234', 5, 1, '2026-03-26 07:31:37', '2026-03-26 07:31:37'),
(2, 'OfficePro', 'FOUR-002', 'commercial@officepro.com', '01 98 76 54 32', '45 rue du Bureau', 'Lyon', '23456789012345', 7, 1, '2026-03-26 07:31:37', '2026-03-26 07:31:37'),
(3, 'ElectroShop', 'FOUR-003', 'info@electroshop.com', '02 34 56 78 90', '78 boulevard Electronique', 'Marseille', '34567890123456', 3, 1, '2026-03-26 07:31:37', '2026-03-26 07:31:37'),
(4, 'MobilierExpert', 'FOUR-004', 'ventes@mobilierexpert.com', '03 45 67 89 01', '12 rue des Meubles', 'Bordeaux', '45678901234567', 10, 1, '2026-03-26 07:31:37', '2026-03-26 07:31:37'),
(5, 'wassel', 'FOUR-005', 'service@informatiqueplus.com', '04 56 78 90 12', 'place pk12', 'Lille', '56789012345678', 4, 1, '2026-03-26 07:31:37', '2026-03-27 05:55:06');

-- --------------------------------------------------------

--
-- Structure de la table `inventaires`
--

DROP TABLE IF EXISTS `inventaires`;
CREATE TABLE IF NOT EXISTS `inventaires` (
  `id` int NOT NULL AUTO_INCREMENT,
  `entrepot_id` int NOT NULL,
  `type` enum('tournant','global') NOT NULL,
  `date_debut` date NOT NULL,
  `date_fin` date DEFAULT NULL,
  `statut` enum('planifie','en_cours','termine') DEFAULT 'planifie',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `entrepot_id` (`entrepot_id`),
  KEY `created_by` (`created_by`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `inventaires`
--

INSERT INTO `inventaires` (`id`, `entrepot_id`, `type`, `date_debut`, `date_fin`, `statut`, `created_by`, `created_at`) VALUES
(1, 1, 'tournant', '2025-03-20', NULL, 'termine', 2, '2026-03-26 07:36:00'),
(2, 2, 'tournant', '2025-03-22', NULL, 'termine', 2, '2026-03-26 07:36:00'),
(3, 1, 'global', '2025-03-25', NULL, 'en_cours', 2, '2026-03-26 07:36:00');

-- --------------------------------------------------------

--
-- Structure de la table `lignes_commande`
--

DROP TABLE IF EXISTS `lignes_commande`;
CREATE TABLE IF NOT EXISTS `lignes_commande` (
  `id` int NOT NULL AUTO_INCREMENT,
  `commande_id` int NOT NULL,
  `produit_id` int NOT NULL,
  `quantite` int NOT NULL,
  `quantite_preparee` int DEFAULT '0',
  `prix_unitaire` decimal(10,2) NOT NULL,
  `total_ligne` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `commande_id` (`commande_id`),
  KEY `produit_id` (`produit_id`)
) ENGINE=MyISAM AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `lignes_commande`
--

INSERT INTO `lignes_commande` (`id`, `commande_id`, `produit_id`, `quantite`, `quantite_preparee`, `prix_unitaire`, `total_ligne`) VALUES
(1, 1, 1, 1, 0, 899.99, 899.99),
(2, 1, 2, 5, 0, 29.99, 149.95),
(3, 2, 3, 2, 0, 79.99, 159.98),
(4, 2, 4, 1, 0, 199.99, 199.99),
(5, 3, 5, 2, 0, 149.99, 299.98),
(6, 3, 3, 2, 0, 79.99, 159.98),
(7, 4, 5, 1, 0, 149.99, 149.99),
(8, 5, 2, 3, 0, 29.99, 89.97),
(9, 5, 3, 2, 0, 79.99, 159.98);

-- --------------------------------------------------------

--
-- Structure de la table `lignes_inventaire`
--

DROP TABLE IF EXISTS `lignes_inventaire`;
CREATE TABLE IF NOT EXISTS `lignes_inventaire` (
  `id` int NOT NULL AUTO_INCREMENT,
  `inventaire_id` int NOT NULL,
  `produit_id` int NOT NULL,
  `emplacement_id` int DEFAULT NULL,
  `quantite_theorique` int NOT NULL,
  `quantite_reelle` int DEFAULT NULL,
  `ecart` int DEFAULT NULL,
  `statut` enum('a_compter','compte') DEFAULT 'a_compter',
  `counted_by` int DEFAULT NULL,
  `counted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `inventaire_id` (`inventaire_id`),
  KEY `produit_id` (`produit_id`),
  KEY `counted_by` (`counted_by`),
  KEY `emplacement_id` (`emplacement_id`)
) ENGINE=MyISAM AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `lignes_inventaire`
--

INSERT INTO `lignes_inventaire` (`id`, `inventaire_id`, `produit_id`, `emplacement_id`, `quantite_theorique`, `quantite_reelle`, `ecart`, `statut`, `counted_by`, `counted_at`) VALUES
(1, 1, 1, 1, 25, 25, 0, 'compte', 2, '2026-03-26 07:36:24'),
(2, 1, 2, 2, 50, 48, -2, 'compte', 2, '2026-03-26 07:36:24'),
(3, 1, 3, 4, 30, 30, 0, 'compte', 2, '2026-03-26 07:36:24'),
(4, 2, 4, 1, 5, 5, 0, 'compte', 2, '2026-03-26 07:36:24'),
(5, 3, 1, 1, 20, 20, 0, 'compte', 3, '2026-03-27 05:18:06'),
(6, 3, 2, 2, 40, 40, 0, 'compte', 3, '2026-03-27 05:18:06');

-- --------------------------------------------------------

--
-- Structure de la table `lignes_reception`
--

DROP TABLE IF EXISTS `lignes_reception`;
CREATE TABLE IF NOT EXISTS `lignes_reception` (
  `id` int NOT NULL AUTO_INCREMENT,
  `reception_id` int NOT NULL,
  `produit_id` int NOT NULL,
  `quantite_attendue` int NOT NULL,
  `quantite_recue` int DEFAULT '0',
  `lot` varchar(100) DEFAULT NULL,
  `emplacement` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `reception_id` (`reception_id`),
  KEY `produit_id` (`produit_id`)
) ENGINE=MyISAM AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `lignes_reception`
--

INSERT INTO `lignes_reception` (`id`, `reception_id`, `produit_id`, `quantite_attendue`, `quantite_recue`, `lot`, `emplacement`) VALUES
(1, 1, 1, 20, 20, 'LOT-001', 'A-01-01'),
(2, 1, 2, 50, 50, 'LOT-002', 'A-01-02'),
(3, 2, 3, 30, 30, 'LOT-003', 'B-01-01'),
(4, 3, 4, 15, 0, NULL, NULL),
(5, 4, 5, 25, 0, NULL, NULL),
(6, 6, 5, 2, 0, NULL, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `lignes_retour`
--

DROP TABLE IF EXISTS `lignes_retour`;
CREATE TABLE IF NOT EXISTS `lignes_retour` (
  `id` int NOT NULL AUTO_INCREMENT,
  `retour_id` int NOT NULL,
  `produit_id` int NOT NULL,
  `quantite` int NOT NULL,
  `etat` enum('bon','abime','usage') DEFAULT 'bon',
  `remboursement` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `retour_id` (`retour_id`),
  KEY `produit_id` (`produit_id`)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `lignes_retour`
--

INSERT INTO `lignes_retour` (`id`, `retour_id`, `produit_id`, `quantite`, `etat`, `remboursement`) VALUES
(1, 1, 1, 1, 'bon', 899.99),
(2, 2, 3, 2, 'bon', 159.98);

-- --------------------------------------------------------

--
-- Structure de la table `mouvements_stock`
--

DROP TABLE IF EXISTS `mouvements_stock`;
CREATE TABLE IF NOT EXISTS `mouvements_stock` (
  `id` int NOT NULL AUTO_INCREMENT,
  `produit_id` int NOT NULL,
  `entrepot_id` int NOT NULL,
  `type` enum('entree','sortie','transfert','inventaire') NOT NULL,
  `quantite` int NOT NULL,
  `date_mvt` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `utilisateur_id` int NOT NULL,
  `reference_doc` varchar(50) DEFAULT NULL,
  `commentaire` text,
  PRIMARY KEY (`id`),
  KEY `produit_id` (`produit_id`),
  KEY `entrepot_id` (`entrepot_id`),
  KEY `utilisateur_id` (`utilisateur_id`)
) ENGINE=MyISAM AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `mouvements_stock`
--

INSERT INTO `mouvements_stock` (`id`, `produit_id`, `entrepot_id`, `type`, `quantite`, `date_mvt`, `utilisateur_id`, `reference_doc`, `commentaire`) VALUES
(1, 1, 1, 'entree', 20, '2026-03-19 07:38:03', 2, 'REC-20260325-0001', 'Réception fournisseur'),
(2, 2, 1, 'entree', 50, '2026-03-19 07:38:03', 2, 'REC-20260325-0001', 'Réception fournisseur'),
(3, 1, 1, 'sortie', 5, '2026-03-21 07:38:03', 2, 'TRF-20260325-0001', 'Transfert vers WH002'),
(4, 1, 2, 'entree', 5, '2026-03-21 07:38:03', 2, 'TRF-20260325-0001', 'Réception transfert'),
(5, 2, 1, 'sortie', 10, '2026-03-23 07:38:03', 2, 'TRF-20260325-0002', 'Transfert vers WH002'),
(6, 2, 2, 'entree', 10, '2026-03-23 07:38:03', 2, 'TRF-20260325-0002', 'Réception transfert'),
(7, 1, 1, 'sortie', 1, '2026-03-24 07:38:03', 2, 'CMD-20260325-0001', 'Commande client'),
(8, 2, 1, 'sortie', 5, '2026-03-24 07:38:03', 2, 'CMD-20260325-0001', 'Commande client');

-- --------------------------------------------------------

--
-- Structure de la table `parametres`
--

DROP TABLE IF EXISTS `parametres`;
CREATE TABLE IF NOT EXISTS `parametres` (
  `cle` varchar(50) NOT NULL,
  `valeur` text,
  `updated_by` int DEFAULT NULL,
  `description` text,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`cle`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `parametres`
--

INSERT INTO `parametres` (`cle`, `valeur`, `updated_by`, `description`, `updated_at`) VALUES
('delai_retour', '3', 1, NULL, '2026-03-25 21:11:12'),
('nom_entreprise', 'WarehousePro', 1, 'Nom de l\'entreprise', '2026-03-26 07:38:55'),
('devise', '€', 1, 'Devise utilisée', '2026-03-26 07:38:55'),
('langue', 'fr', 1, 'Langue par défaut', '2026-03-26 07:38:55'),
('format_date', 'd/m/Y', 1, 'Format d\'affichage des dates', '2026-03-26 07:38:55'),
('logo_url', '', 1, 'URL du logo', '2026-03-26 07:38:55');

-- --------------------------------------------------------

--
-- Structure de la table `produits`
--

DROP TABLE IF EXISTS `produits`;
CREATE TABLE IF NOT EXISTS `produits` (
  `id` int NOT NULL AUTO_INCREMENT,
  `reference` varchar(50) NOT NULL,
  `libelle` varchar(200) NOT NULL,
  `description` text,
  `prix_unitaire` decimal(10,2) DEFAULT NULL,
  `seuil_alerte` int DEFAULT '5',
  `categorie_id` int DEFAULT NULL,
  `actif` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reference` (`reference`)
) ENGINE=MyISAM AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `produits`
--

INSERT INTO `produits` (`id`, `reference`, `libelle`, `description`, `prix_unitaire`, `seuil_alerte`, `categorie_id`, `actif`, `created_at`) VALUES
(1, 'PROD001', 'Ordinateur Portable', NULL, 899.99, 5, NULL, 1, '2026-03-25 15:25:57'),
(2, 'PROD002', 'Souris Sans Fil', NULL, 29.99, 10, NULL, 1, '2026-03-25 15:25:57'),
(3, 'PROD003', 'Clavier Mécanique', NULL, 79.99, 8, NULL, 1, '2026-03-25 15:25:57'),
(4, 'PROD004', 'Écran 24 pouces', NULL, 199.99, 4, NULL, 1, '2026-03-25 15:25:57'),
(5, 'PROD005', 'Chaise de Bureau', NULL, 149.99, 6, NULL, 1, '2026-03-25 15:25:57');

-- --------------------------------------------------------

--
-- Structure de la table `receptions`
--

DROP TABLE IF EXISTS `receptions`;
CREATE TABLE IF NOT EXISTS `receptions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `reference` varchar(50) NOT NULL,
  `fournisseur_id` int DEFAULT NULL,
  `entrepot_id` int NOT NULL,
  `date_reception` date NOT NULL,
  `notes` text,
  `statut` enum('brouillon','partielle','complete') DEFAULT 'brouillon',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reference` (`reference`),
  KEY `entrepot_id` (`entrepot_id`),
  KEY `created_by` (`created_by`)
) ENGINE=MyISAM AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `receptions`
--

INSERT INTO `receptions` (`id`, `reference`, `fournisseur_id`, `entrepot_id`, `date_reception`, `notes`, `statut`, `created_by`, `created_at`) VALUES
(1, 'REC-20260325-0001', 1, 1, '2025-03-18', NULL, 'complete', 2, '2026-03-26 07:33:30'),
(2, 'REC-20260325-0002', 2, 1, '2025-03-20', NULL, 'complete', 2, '2026-03-26 07:33:30'),
(3, 'REC-20260325-0003', 3, 2, '2025-03-22', NULL, 'brouillon', 2, '2026-03-26 07:33:30'),
(4, 'REC-20260325-0004', 4, 1, '2025-03-24', NULL, 'brouillon', 2, '2026-03-26 07:33:30'),
(5, 'REC-20260325-0005', 5, 2, '2025-03-25', NULL, 'brouillon', 2, '2026-03-26 07:33:30'),
(6, 'REC-20260327-7678', 5, 1, '2026-04-04', NULL, 'brouillon', 2, '2026-03-27 05:35:23');

-- --------------------------------------------------------

--
-- Structure de la table `remises`
--

DROP TABLE IF EXISTS `remises`;
CREATE TABLE IF NOT EXISTS `remises` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `type` enum('pourcentage','fixe') NOT NULL,
  `valeur` decimal(10,2) NOT NULL,
  `quantite_minimale` int DEFAULT '1',
  `quantite_maximale` int DEFAULT NULL,
  `date_debut` date DEFAULT NULL,
  `date_fin` date DEFAULT NULL,
  `actif` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `remises`
--

INSERT INTO `remises` (`id`, `nom`, `type`, `valeur`, `quantite_minimale`, `quantite_maximale`, `date_debut`, `date_fin`, `actif`, `created_at`) VALUES
(1, 'Remise Quantité 10%', 'pourcentage', 10.00, 5, 20, NULL, NULL, 1, '2026-03-26 07:38:28'),
(2, 'Remise Quantité 15%', 'pourcentage', 15.00, 21, 50, NULL, NULL, 1, '2026-03-26 07:38:28'),
(3, 'Remise Fidélité', 'fixe', 20.00, 3, 10, '2025-01-01', '2025-12-31', 1, '2026-03-26 07:38:28');

-- --------------------------------------------------------

--
-- Structure de la table `retours`
--

DROP TABLE IF EXISTS `retours`;
CREATE TABLE IF NOT EXISTS `retours` (
  `id` int NOT NULL AUTO_INCREMENT,
  `reference` varchar(50) NOT NULL,
  `commande_id` int NOT NULL,
  `client_id` int NOT NULL,
  `date_retour` date NOT NULL,
  `type` enum('retour','echange') DEFAULT 'retour',
  `motif` text,
  `statut` enum('en_attente','approuve','refuse','traite') DEFAULT 'en_attente',
  `montant_remboursement` decimal(10,2) DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `traite_le` timestamp NULL DEFAULT NULL,
  `traite_par` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reference` (`reference`),
  KEY `commande_id` (`commande_id`),
  KEY `client_id` (`client_id`),
  KEY `created_by` (`created_by`),
  KEY `traite_par` (`traite_par`)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `retours`
--

INSERT INTO `retours` (`id`, `reference`, `commande_id`, `client_id`, `date_retour`, `type`, `motif`, `statut`, `montant_remboursement`, `created_by`, `created_at`, `traite_le`, `traite_par`) VALUES
(1, 'RET-20260325-0001', 1, 1, '2025-03-22', 'retour', 'Produit défectueux', 'approuve', 899.99, 2, '2026-03-26 07:36:48', NULL, NULL),
(2, 'RET-20260325-0002', 2, 2, '2025-03-24', 'echange', 'Produit ne correspond pas', 'en_attente', 159.98, 2, '2026-03-26 07:36:48', NULL, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `stocks`
--

DROP TABLE IF EXISTS `stocks`;
CREATE TABLE IF NOT EXISTS `stocks` (
  `id` int NOT NULL AUTO_INCREMENT,
  `produit_id` int NOT NULL,
  `entrepot_id` int NOT NULL,
  `emplacement_id` int DEFAULT NULL,
  `quantite_disponible` int DEFAULT '0',
  `quantite_reservee` int DEFAULT '0',
  `emplacement` varchar(50) DEFAULT NULL,
  `lot` varchar(100) DEFAULT NULL,
  `dernier_mouvement` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_stock` (`produit_id`,`entrepot_id`),
  KEY `entrepot_id` (`entrepot_id`),
  KEY `emplacement_id` (`emplacement_id`)
) ENGINE=MyISAM AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `stocks`
--

INSERT INTO `stocks` (`id`, `produit_id`, `entrepot_id`, `emplacement_id`, `quantite_disponible`, `quantite_reservee`, `emplacement`, `lot`, `dernier_mouvement`) VALUES
(1, 1, 1, NULL, 25, 0, NULL, NULL, NULL),
(2, 1, 2, NULL, 10, 0, NULL, NULL, NULL),
(3, 2, 1, NULL, 50, 0, NULL, NULL, NULL),
(4, 2, 2, NULL, 20, 0, NULL, NULL, NULL),
(5, 3, 1, NULL, 30, 0, NULL, NULL, NULL),
(6, 3, 2, NULL, 12, 0, NULL, NULL, NULL),
(7, 4, 1, NULL, 15, 0, NULL, NULL, NULL),
(8, 4, 2, NULL, 5, 0, NULL, NULL, NULL),
(9, 5, 1, NULL, 20, 0, NULL, NULL, NULL),
(10, 5, 2, NULL, 8, 0, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `transferts`
--

DROP TABLE IF EXISTS `transferts`;
CREATE TABLE IF NOT EXISTS `transferts` (
  `id` int NOT NULL AUTO_INCREMENT,
  `reference` varchar(50) NOT NULL,
  `produit_id` int NOT NULL,
  `entrepot_source` int NOT NULL,
  `entrepot_destination` int NOT NULL,
  `quantite` int NOT NULL,
  `statut` enum('en_attente','en_cours','complete') DEFAULT 'en_attente',
  `motif` text,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reference` (`reference`),
  KEY `produit_id` (`produit_id`),
  KEY `entrepot_source` (`entrepot_source`),
  KEY `entrepot_destination` (`entrepot_destination`),
  KEY `created_by` (`created_by`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `transferts`
--

INSERT INTO `transferts` (`id`, `reference`, `produit_id`, `entrepot_source`, `entrepot_destination`, `quantite`, `statut`, `motif`, `created_by`, `created_at`) VALUES
(1, 'TRF-20260325-0001', 1, 1, 2, 5, 'complete', 'Réapprovisionnement entrepôt secondaire', 2, '2026-03-26 07:35:38'),
(2, 'TRF-20260325-0002', 2, 1, 2, 10, 'complete', 'Transfert routine', 2, '2026-03-26 07:35:38'),
(3, 'TRF-20260325-0003', 3, 2, 1, 5, 'en_attente', 'Besoin urgent stock principal', 2, '2026-03-26 07:35:38');

-- --------------------------------------------------------

--
-- Structure de la table `utilisateurs`
--

DROP TABLE IF EXISTS `utilisateurs`;
CREATE TABLE IF NOT EXISTS `utilisateurs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) DEFAULT NULL,
  `email` varchar(150) NOT NULL,
  `mdp_hash` varchar(255) NOT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'magasinier',
  `actif` tinyint(1) DEFAULT '1',
  `telephone` varchar(20) DEFAULT NULL,
  `adresse` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=MyISAM AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `utilisateurs`
--

INSERT INTO `utilisateurs` (`id`, `nom`, `prenom`, `email`, `mdp_hash`, `role`, `actif`, `telephone`, `adresse`, `created_at`, `updated_at`) VALUES
(1, 'Administrateur', NULL, 'admin@warehouse.com', 'admin123', 'admin', 1, NULL, NULL, '2026-03-25 15:25:56', '2026-03-25 15:25:56'),
(2, 'Gestionnaire', NULL, 'gestionnaire@warehouse.com', 'gest123', 'gestionnaire', 1, NULL, NULL, '2026-03-25 15:25:56', '2026-03-25 15:25:56'),
(3, 'Magasinier', 'hall', 'magasinier@warehouse.com', 'mag123', 'magasinier', 1, '77452536', NULL, '2026-03-25 15:25:56', '2026-03-25 19:14:04'),
(4, 'moussa', 'hassan', 'moussa@gmail.com', '582665', 'gestionnaire', 1, '77452536', NULL, '2026-03-25 19:16:15', '2026-03-25 20:47:18');

-- --------------------------------------------------------

--
-- Structure de la table `zones`
--

DROP TABLE IF EXISTS `zones`;
CREATE TABLE IF NOT EXISTS `zones` (
  `id` int NOT NULL AUTO_INCREMENT,
  `code` varchar(20) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `description` text,
  `type_zone` enum('reception','stockage','preparation','expedition','retour') DEFAULT 'stockage',
  `entrepot_id` int NOT NULL,
  `responsable_id` int DEFAULT NULL,
  `capacite` int DEFAULT '0',
  `occupation_actuelle` int DEFAULT '0',
  `actif` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  KEY `entrepot_id` (`entrepot_id`),
  KEY `responsable_id` (`responsable_id`),
  KEY `idx_code` (`code`),
  KEY `idx_type` (`type_zone`)
) ENGINE=MyISAM AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `zones`
--

INSERT INTO `zones` (`id`, `code`, `nom`, `description`, `type_zone`, `entrepot_id`, `responsable_id`, `capacite`, `occupation_actuelle`, `actif`, `created_at`, `updated_at`) VALUES
(1, 'ZONE-REC', 'Zone Réception', '', 'reception', 1, NULL, 5000, 0, 1, '2026-03-26 06:11:31', '2026-03-27 06:41:53'),
(2, 'ZONE-STA-01', 'Zone Stockage Principal', '', 'stockage', 1, NULL, 2000, 0, 1, '2026-03-26 06:11:31', '2026-03-26 08:15:50'),
(3, 'ZONE-STA-02', 'Zone Stockage Secondaire', NULL, 'stockage', 1, NULL, 0, 0, 1, '2026-03-26 06:11:31', '2026-03-26 06:11:31'),
(4, 'ZONE-PREP', 'Zone Préparation', NULL, 'preparation', 1, NULL, 0, 0, 1, '2026-03-26 06:11:31', '2026-03-26 06:11:31'),
(5, 'ZONE-EXP', 'Zone Expédition', NULL, 'expedition', 1, NULL, 0, 0, 1, '2026-03-26 06:11:31', '2026-03-26 06:11:31');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
