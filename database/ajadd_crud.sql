-- Création de la base de données
CREATE DATABASE IF NOT EXISTS ajadd_crud CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ajadd_crud;

-- Table administrateurs
CREATE TABLE administrateurs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom_utilisateur VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    nom_complet VARCHAR(100) NOT NULL,
    role ENUM('superadmin', 'admin', 'editeur') DEFAULT 'admin',
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    derniere_connexion DATETIME,
    statut ENUM('actif', 'inactif') DEFAULT 'actif'
);

-- Table membres (adhérents)
CREATE TABLE membres (
    id INT PRIMARY KEY AUTO_INCREMENT,
    prenom VARCHAR(100) NOT NULL,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    telephone VARCHAR(20),
    date_naissance DATE,
    profession VARCHAR(100),
    adresse TEXT,
    type_adhesion ENUM('actif', 'bienfaiteur', 'honneur_info') NOT NULL,
    contribution TEXT,
    motivation TEXT,
    competences TEXT,
    accepte_statuts BOOLEAN DEFAULT FALSE,
    newsletter BOOLEAN DEFAULT FALSE,
    date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP,
    statut ENUM('en_attente', 'approuve', 'rejete', 'inactif') DEFAULT 'en_attente',
    notes_admin TEXT
);

-- Table articles de blog
CREATE TABLE articles_blog (
    id INT PRIMARY KEY AUTO_INCREMENT,
    titre VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    contenu LONGTEXT NOT NULL,
    excerpt TEXT,
    image_couverture VARCHAR(255),
    auteur_id INT,
    categorie VARCHAR(100),
    tags JSON,
    date_publication DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_modification DATETIME ON UPDATE CURRENT_TIMESTAMP,
    statut ENUM('brouillon', 'publie', 'archive') DEFAULT 'brouillon',
    vues INT DEFAULT 0,
    popular BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (auteur_id) REFERENCES administrateurs(id)
);

-- Table projets
CREATE TABLE projets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    titre VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    categorie ENUM('education', 'environnement', 'sport', 'droits', 'entrepreneuriat', 'culture', 'sante', 'agriculture') NOT NULL,
    image_url VARCHAR(255),
    beneficiaires INT DEFAULT 0,
    duree VARCHAR(50),
    statut_projet ENUM('a_venir', 'en_cours', 'termine', 'suspendu') DEFAULT 'a_venir',
    budget_estime DECIMAL(10,2),
    date_debut DATE,
    date_fin DATE,
    responsable_id INT,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_modification DATETIME ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (responsable_id) REFERENCES administrateurs(id)
);

-- Table galerie
CREATE TABLE galerie (
    id INT PRIMARY KEY AUTO_INCREMENT,
    projet_id INT,
    nom_fichier VARCHAR(255) NOT NULL,
    titre VARCHAR(255),
    description TEXT,
    categorie ENUM('formations', 'evenements', 'projets', 'communauté') NOT NULL,
    date_upload DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (projet_id) REFERENCES projets(id)
);

-- Insertion admin par défaut (mot de passe : admin123)
INSERT INTO administrateurs (nom_utilisateur, email, mot_de_passe, nom_complet, role) 
VALUES ('admin', 'admin@ajadd.tg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrateur AJADD', 'superadmin');

-- Données de test pour les membres
INSERT INTO membres (prenom, nom, email, telephone, type_adhesion, motivation, accepte_statuts, statut) VALUES
('Koffi', 'Mensah', 'koffi.mensah@example.com', '+228 90 12 34 56', 'actif', 'Je souhaite contribuer au développement de ma communauté', TRUE, 'approuve'),
('Afi', 'Johnson', 'afi.johnson@example.com', '+228 91 23 45 67', 'bienfaiteur', 'Je veux soutenir financièrement vos actions', TRUE, 'approuve'),
('Jean', 'Akakpo', 'jean.akakpo@example.com', '+228 92 34 56 78', 'actif', 'Motivé par vos programmes éducatifs', TRUE, 'en_attente');

-- Données de test pour les articles
INSERT INTO articles_blog (titre, slug, contenu, excerpt, auteur_id, categorie, statut, popular) VALUES
('Notre campagne de reboisement 2023', 'campagne-reboisement-2023', '<p>Notre campagne de reboisement 2023 a été un véritable succès...</p>', 'Retour sur notre dernière initiative de reboisement', 1, 'Environnement', 'publie', TRUE),
('Formation en entrepreneuriat vert', 'formation-entrepreneuriat-vert', '<p>Notre programme de formation en entrepreneuriat vert...</p>', 'Découvrez comment notre programme a permis de lancer 15 projets', 1, 'Entrepreneuriat', 'publie', TRUE);

-- Données de test pour les projets
INSERT INTO projets (titre, description, categorie, beneficiaires, duree, statut_projet, budget_estime) VALUES
('Bibliothèque Mobile', 'Une bibliothèque itinérante qui visite les villages reculés', 'education', 1200, '12 mois', 'en_cours', 500000.00),
('Campagne de Reboisement', 'Plantation darbres dans les zones déboisées', 'environnement', 500, '3 mois', 'termine', 250000.00);