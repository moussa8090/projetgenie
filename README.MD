# WarehousePro - Gestion de Stock d'Entrepôt

## 📌 Description du projet

WarehousePro est une application web complète de gestion d'entrepôt développée dans le cadre d'un projet de **Licence 3 Informatique**. L'application permet de gérer de manière proactive les stocks, les réceptions de marchandises, les inventaires tournants et la préparation de commandes.

L'objectif principal est de **minimiser les ruptures de stock** en offrant une vision en temps réel des niveaux de stock et en alertant automatiquement les gestionnaires lorsque les seuils critiques sont atteints.

Le système propose trois interfaces distinctes selon le rôle de l'utilisateur :
- **Administrateur** : gestion complète du système
- **Gestionnaire** : gestion opérationnelle (produits, stocks, commandes)
- **Magasinier** : exécution des tâches (préparation, inventaire)

---

## 🎯 Objectifs

| Objectif | Description |
|----------|-------------|
| **Minimiser les ruptures de stock** | Alertes automatiques lorsque le stock atteint le seuil critique |
| **Centraliser la gestion** | Toutes les données (produits, stocks, commandes) dans une seule plateforme |
| **Automatiser les alertes** | Notifications en temps réel pour les stocks faibles et critiques |
| **Faciliter la traçabilité** | Historique complet des mouvements de stock |
| **Adapter l'interface** | Expérience utilisateur différenciée selon le rôle (admin, gestionnaire, magasinier) |
| **Proposer un catalogue public** | Consultation des produits sans authentification |

---


## 👥 Présentation de l'équipe

| Rôle | Nom | Responsabilités |
|------|-----|-----------------|
| **Chef de projet / Développeur** | Ihsan Ali Omar | Développement de l'application, rédaction du rapport, coordination |
| **Développeur / Rédacteur** | Hamze Moussa Ali | Développement de l'application, rédaction du rapport, base de données |
| **Développeur Frontend** | Ismael Djama Robleh | Développement des interfaces utilisateur, intégration Bootstrap |
| **Développeur Frontend** | Dayib Moussa Hassan | Développement des interfaces, tests, assistance |

### Contributions

- **Ihsan Ali Omar** : Développement backend/frontend + rédaction du rapport
- **Hamze Moussa Ali** : Développement backend + rédaction du rapport
- **Ismael Djama Robleh** : Développement frontend
- **Dayib Moussa Hassan** : Développement frontend et tests

*Projet réalisé dans le cadre de la **Licence 3 Informatique** - Année académique 2025-2026*

---

## ⚙️ Technologies utilisées

| Technologie | Version | Utilisation |
|-------------|---------|-------------|
| **PHP** | 8.3 | Backend, logique métier, authentification |
| **MySQL** | 9.1 | Base de données relationnelle |
| **HTML5** | - | Structure des pages web |
| **CSS3** | - | Mise en forme et animations |
| **Bootstrap** | 5.1.3 | Framework CSS responsive |
| **JavaScript** | ES6 | Interactions dynamiques, AJAX, modales |
| **Font Awesome** | 6.0 | Icônes vectorielles |
| **Apache** | 2.4 | Serveur web local |
| **Git / GitHub** | - | Gestion de versions et collaboration |

---

## 🚀 Fonctionnalités

### 🔐 Gestion des utilisateurs
- Authentification sécurisée (email / mot de passe)
- Trois rôles distincts : Administrateur, Gestionnaire, Magasinier
- Inscription avec choix du rôle
- Gestion des comptes par l'administrateur

### 👑 Administrateur (`admin/`)
| Page | Fonctionnalités |
|------|-----------------|
| `dashboard.php` | Vue d'ensemble du système, statistiques globales |
| `utilisateurs.php` | CRUD complet des utilisateurs, attribution des rôles |
| `entrepots.php` | Gestion des entrepôts (création, modification, suppression) |
| `parametres.php` | Configuration globale de l'application |

### 📊 Gestionnaire (`gestionnaire/`)
| Page | Fonctionnalités |
|------|-----------------|
| `dashboard.php` | KPIs, alertes de stock, activités récentes |
| `produits.php` | CRUD complet avec téléchargement automatique d'images |
| `categories.php` | Gestion des catégories de produits |
| `stocks.php` | État des stocks en temps réel, filtres par entrepôt/catégorie |
| `commandes.php` | Création, validation, suivi des commandes |
| `clients.php` | Gestion des clients |
| `fournisseurs.php` | Gestion des fournisseurs |
| `receptions.php` | Réception de marchandises, mise à jour automatique des stocks |
| `retours.php` | Gestion des retours clients (approbation, refus, remboursement) |
| `transferts.php` | Transferts entre entrepôts |
| `mouvements.php` | Historique complet des mouvements de stock |
| `zones.php` | Gestion des zones d'entrepôt |
| `emplacements.php` | Gestion des emplacements physiques |
| `alertes.php` | Visualisation et gestion des alertes |
| `inventaire.php` | Gestion des inventaires tournants |

### 📦 Magasinier (`magasinier/`)
| Page | Fonctionnalités |
|------|-----------------|
| `dashboard.php` | Tâches prioritaires, indicateurs simplifiés |
| `receptions.php` | Validation des réceptions de marchandises |
| `preparer_commandes.php` | Liste des commandes à préparer, génération de picking |
| `inventaire.php` | Comptage physique des stocks, correction des écarts |
| `consulter_stocks.php` | Consultation simplifiée des stocks |
| `transferts.php` | Gestion des transferts (préparation, validation) |

### 🌐 Espace public
| Page | Fonctionnalités |
|------|-----------------|
| `index.php` | Page d'accueil, statistiques, produits disponibles, meilleures ventes |
| `catalogue.php` | Catalogue public, filtres par catégorie, recherche, modal détails |

---

## 🗂️ Structure du projet
projetgenie/
│
├── index.php # Page d'accueil publique
├── catalogue.php # Catalogue public des produits
├── login.php # Connexion utilisateur
├── register.php # Inscription
├── a_propos.php # Page À propos
├── contact.php # Page Contact
│
├── config/
│ ├── database.php # Configuration connexion MySQL
│ └── auth.php # Vérification authentification et rôles
│
├── admin/ # Interface Administrateur
│ ├── dashboard.php # Tableau de bord admin
│ ├── utilisateurs.php # Gestion des utilisateurs
│ ├── entrepots.php # Gestion des entrepôts
│ └── parametres.php # Paramètres système
│
├── gestionnaire/ # Interface Gestionnaire
│ ├── dashboard.php # Tableau de bord
│ ├── produits.php # Gestion des produits
│ ├── categories.php # Gestion des catégories
│ ├── stocks.php # État des stocks
│ ├── commandes.php # Gestion des commandes
│ ├── clients.php # Gestion des clients
│ ├── fournisseurs.php # Gestion des fournisseurs
│ ├── receptions.php # Gestion des réceptions
│ ├── retours.php # Gestion des retours
│ ├── transferts.php # Gestion des transferts
│ ├── mouvements.php # Historique mouvements
│ ├── zones.php # Gestion des zones
│ ├── emplacements.php # Gestion des emplacements
│ ├── alertes.php # Gestion des alertes
│ └── inventaire.php # Gestion inventaire
│
├── magasinier/ # Interface Magasinier
│ ├── dashboard.php # Tableau de bord
│ ├── receptions.php # Validation réceptions
│ ├── preparer_commandes.php # Préparation de commandes
│ ├── inventaire.php # Inventaire tournant
│ ├── consulter_stocks.php # Consultation stocks
│ └── transferts.php # Gestion transferts
│
├── uploads/
│ └── produits/ # Images des produits (stockage local)
│
├── gestionentrepot.sql # Script complet de création de la BDD
│
└── README.md # Documentation du projet


---

## 🧪 Tests réalisés

### Tests fonctionnels

| Module | Test effectué | Résultat |
|--------|---------------|----------|
| Authentification | Connexion avec 3 rôles différents | ✅ OK |
| Gestion des rôles | Redirection vers le bon dashboard | ✅ OK |
| Produits | CRUD complet + téléchargement images | ✅ OK |
| Catégories | CRUD avec vérification des doublons | ✅ OK |
| Stocks | Affichage temps réel, filtres | ✅ OK |
| Commandes | Création, validation, suivi | ✅ OK |
| Réceptions | Entrée en stock, mise à jour automatique | ✅ OK |
| Transferts | Mouvement entre entrepôts | ✅ OK |
| Retours | Approbation, refus, remboursement | ✅ OK |
| Mouvements | Traçabilité complète | ✅ OK |
| Inventaire | Comptage, correction des écarts | ✅ OK |
| Alertes | Déclenchement automatique | ✅ OK |
| Dashboard | Données synchronisées entre les rôles | ✅ OK |
| Catalogue | Filtres, recherche, modal | ✅ OK |

### Tests de performance
- Chargement des pages : **< 2 secondes**
- Requêtes SQL : **Optimisées avec indexes**
- Images : **Chargement optimisé avec cache**

### Tests de sécurité
- ✅ Protection contre les injections SQL (requêtes préparées)
- ✅ Gestion sécurisée des sessions
- ✅ Vérification des rôles sur chaque page
- ✅ Validation des formulaires côté serveur
- ✅ Échappement des caractères spéciaux (`htmlspecialchars`)


## 📊 Recommandations et perspectives d'évolution

### 🛒 Système d'achat / Vente en ligne
- **Espace client dédié** : Compte client avec historique des commandes
- **Panier d'achat** : Ajout/suppression de produits, gestion des quantités
- **Passage de commande** : Validation, choix du mode de livraison
- **Suivi de commande** : Statut en temps réel (en attente, préparée, expédiée, livrée)

### 💳 Système de paiement en ligne
- Intégration avec **Stripe** ou **PayPal**
- Paiement sécurisé par carte bancaire
- Facturation automatique
- Gestion des remboursements

### 🌐 Interface client
- **Inscription / Connexion** dédiée aux clients
- **Profil client** : informations personnelles, adresses de livraison
- **Historique des commandes** : détails et factures
- **Gestion des retours** : Demande de retour en ligne

### 📦 Interface fournisseur
- **Espace fournisseur** : connexion sécurisée
- **Gestion des produits** : ajout/modification des produits en stock
- **Suivi des commandes** : commandes passées par le gestionnaire
- **Gestion des stocks** : mise à jour des quantités disponibles

### 🚀 Autres évolutions possibles
- **API REST** : pour connecter une application mobile
- **Export PDF/Excel** : rapports de stock, commandes, inventaire
- **Notifications email** : alertes de stock, confirmation de commande
- **Graphiques avancés** : statistiques avec Chart.js
- **Codes-barres / QR Code** : scan pour le picking
- **Multi-langues** : français, anglais, arabe

---

## 📄 Licence

Ce projet est réalisé dans un cadre académique (Licence 3 Informatique).  
Tous droits réservés.

---

## 🙏 Remerciement

Nous tenons à exprimer notre profonde gratitude à **Dr. Moubarek Barreh** pour son encadrement exceptionnel, sa disponibilité et ses précieux conseils tout au long de ce projet. Son accompagnement nous a permis de mener à bien cette réalisation et d'acquérir des compétences précieuses.

*Merci pour votre engagement et votre pédagogie.*

---

**WarehousePro - Gestion de Stock d'Entrepôt**  
*Licence 3 Informatique - 2025/2026*

## 🚀 Installation et configuration

### Prérequis
- Apache 2.4+
- PHP 8.3+
- MySQL 9.1+
- phpMyAdmin (optionnel)


