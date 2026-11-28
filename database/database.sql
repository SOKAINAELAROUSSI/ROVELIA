CREATE DATABASE IF NOT EXISTS rovelia_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE rovelia_db;

CREATE TABLE IF NOT EXISTS admins (
    id_admin INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    actif BOOLEAN DEFAULT TRUE,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS clients (
    id_client INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    telephone VARCHAR(20),
    mot_de_passe VARCHAR(255) NOT NULL,
    date_inscription TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    actif BOOLEAN DEFAULT TRUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
    id_categorie INT AUTO_INCREMENT PRIMARY KEY,
    nom_categorie VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    image VARCHAR(255),
    actif BOOLEAN DEFAULT TRUE,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cities (
    id_ville INT AUTO_INCREMENT PRIMARY KEY,
    nom_ville VARCHAR(100) NOT NULL UNIQUE,
    frais_livraison DECIMAL(10,2) NOT NULL DEFAULT 0,
    active BOOLEAN DEFAULT TRUE,
    CONSTRAINT chk_shipping_fee CHECK (frais_livraison >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS client_addresses (
    id_adresse INT AUTO_INCREMENT PRIMARY KEY,
    id_client INT NOT NULL,
    nom_adresse VARCHAR(100),
    adresse_complete TEXT NOT NULL,
    id_ville INT,
    telephone VARCHAR(20),
    adresse_principale BOOLEAN DEFAULT FALSE,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_address_client FOREIGN KEY (id_client)
        REFERENCES clients(id_client) ON DELETE CASCADE,
    CONSTRAINT fk_address_city FOREIGN KEY (id_ville)
        REFERENCES cities(id_ville) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
    id_produit INT AUTO_INCREMENT PRIMARY KEY,
    id_categorie INT NOT NULL,
    nom_produit VARCHAR(200) NOT NULL,
    slug VARCHAR(220) NOT NULL UNIQUE,
    description TEXT,
    prix DECIMAL(10,2) NOT NULL,
    utilise_tailles BOOLEAN DEFAULT FALSE,
    utilise_couleurs BOOLEAN DEFAULT FALSE,
    statut ENUM('brouillon','actif','inactif') DEFAULT 'brouillon',
    produit_populaire BOOLEAN DEFAULT FALSE,
    date_ajout TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_modification TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_product_price CHECK (prix >= 0),
    CONSTRAINT fk_product_category FOREIGN KEY (id_categorie)
        REFERENCES categories(id_categorie) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS product_images (
    id_image INT AUTO_INCREMENT PRIMARY KEY,
    id_produit INT NOT NULL,
    chemin_image VARCHAR(255) NOT NULL,
    image_principale BOOLEAN DEFAULT FALSE,
    ordre_affichage INT DEFAULT 0,
    CONSTRAINT fk_image_product FOREIGN KEY (id_produit)
        REFERENCES products(id_produit) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sizes (
    id_taille INT AUTO_INCREMENT PRIMARY KEY,
    nom_taille VARCHAR(50) NOT NULL UNIQUE,
    actif BOOLEAN DEFAULT TRUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS colors (
    id_couleur INT AUTO_INCREMENT PRIMARY KEY,
    nom_couleur VARCHAR(80) NOT NULL UNIQUE,
    code_hex VARCHAR(7),
    actif BOOLEAN DEFAULT TRUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS product_variants (
    id_variante INT AUTO_INCREMENT PRIMARY KEY,
    id_produit INT NOT NULL,
    id_taille INT NULL,
    id_couleur INT NULL,
    reference VARCHAR(100) NOT NULL UNIQUE,
    stock INT NOT NULL DEFAULT 0,
    prix_specifique DECIMAL(10,2) NULL,
    actif BOOLEAN DEFAULT TRUE,
    CONSTRAINT chk_variant_stock CHECK (stock >= 0),
    CONSTRAINT chk_variant_price CHECK (prix_specifique IS NULL OR prix_specifique >= 0),
    CONSTRAINT fk_variant_product FOREIGN KEY (id_produit)
        REFERENCES products(id_produit) ON DELETE CASCADE,
    CONSTRAINT fk_variant_size FOREIGN KEY (id_taille)
        REFERENCES sizes(id_taille) ON DELETE RESTRICT,
    CONSTRAINT fk_variant_color FOREIGN KEY (id_couleur)
        REFERENCES colors(id_couleur) ON DELETE RESTRICT,
    INDEX idx_variant_product (id_produit)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS carts (
    id_panier INT AUTO_INCREMENT PRIMARY KEY,
    id_client INT NULL,
    guest_token CHAR(64) NULL UNIQUE,
    code_recuperation_hash VARCHAR(255) NULL,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_expiration DATETIME NULL,
    statut ENUM('actif','converti','abandonne') DEFAULT 'actif',
    CONSTRAINT fk_cart_client FOREIGN KEY (id_client)
        REFERENCES clients(id_client) ON DELETE SET NULL,
    INDEX idx_cart_client (id_client),
    INDEX idx_cart_status (statut)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cart_items (
    id_ligne_panier INT AUTO_INCREMENT PRIMARY KEY,
    id_panier INT NOT NULL,
    id_variante INT NOT NULL,
    quantite INT NOT NULL DEFAULT 1,
    prix_ajoute DECIMAL(10,2) NOT NULL,
    date_ajout TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_cart_quantity CHECK (quantite > 0),
    CONSTRAINT chk_cart_price CHECK (prix_ajoute >= 0),
    CONSTRAINT fk_cart_item_cart FOREIGN KEY (id_panier)
        REFERENCES carts(id_panier) ON DELETE CASCADE,
    CONSTRAINT fk_cart_item_variant FOREIGN KEY (id_variante)
        REFERENCES product_variants(id_variante) ON DELETE RESTRICT,
    UNIQUE KEY uk_cart_variant (id_panier, id_variante)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
    id_commande INT AUTO_INCREMENT PRIMARY KEY,
    numero_commande VARCHAR(50) NOT NULL UNIQUE,
    id_client INT NULL,
    id_ville INT NOT NULL,
    nom_client VARCHAR(150) NOT NULL,
    telephone VARCHAR(20) NOT NULL,
    ville_snapshot VARCHAR(100) NOT NULL,
    adresse_complete TEXT NOT NULL,
    informations_complementaires TEXT,
    sous_total DECIMAL(10,2) NOT NULL,
    reduction_totale DECIMAL(10,2) DEFAULT 0,
    frais_livraison DECIMAL(10,2) NOT NULL,
    total_commande DECIMAL(10,2) NOT NULL,
    mode_paiement ENUM('cash_on_delivery') DEFAULT 'cash_on_delivery',
    statut ENUM('en_attente','confirmee','en_preparation','expediee','livree','annulee')
        DEFAULT 'en_attente',
    statut_paiement ENUM('non_paye','paye') DEFAULT 'non_paye',
    date_commande TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_modification TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_order_subtotal CHECK (sous_total >= 0),
    CONSTRAINT chk_order_shipping CHECK (frais_livraison >= 0),
    CONSTRAINT chk_order_total CHECK (total_commande >= 0),
    CONSTRAINT fk_order_client FOREIGN KEY (id_client)
        REFERENCES clients(id_client) ON DELETE SET NULL,
    CONSTRAINT fk_order_city FOREIGN KEY (id_ville)
        REFERENCES cities(id_ville) ON DELETE RESTRICT,
    INDEX idx_order_status (statut),
    INDEX idx_order_date (date_commande),
    INDEX idx_order_client (id_client)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
    id_ligne_commande INT AUTO_INCREMENT PRIMARY KEY,
    id_commande INT NOT NULL,
    id_produit INT NULL,
    id_variante INT NULL,
    nom_produit_snapshot VARCHAR(200) NOT NULL,
    reference_snapshot VARCHAR(100),
    taille_snapshot VARCHAR(50),
    couleur_snapshot VARCHAR(80),
    prix_unitaire DECIMAL(10,2) NOT NULL,
    quantite INT NOT NULL,
    sous_total DECIMAL(10,2) NOT NULL,
    CONSTRAINT chk_order_item_quantity CHECK (quantite > 0),
    CONSTRAINT chk_order_item_price CHECK (prix_unitaire >= 0),
    CONSTRAINT fk_order_item_order FOREIGN KEY (id_commande)
        REFERENCES orders(id_commande) ON DELETE CASCADE,
    CONSTRAINT fk_order_item_product FOREIGN KEY (id_produit)
        REFERENCES products(id_produit) ON DELETE SET NULL,
    CONSTRAINT fk_order_item_variant FOREIGN KEY (id_variante)
        REFERENCES product_variants(id_variante) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS promotions (
    id_promotion INT AUTO_INCREMENT PRIMARY KEY,
    nom_promotion VARCHAR(150) NOT NULL,
    type_reduction ENUM('pourcentage','montant_fixe') DEFAULT 'pourcentage',
    valeur_reduction DECIMAL(10,2) NOT NULL,
    date_debut DATETIME NOT NULL,
    date_fin DATETIME NOT NULL,
    active BOOLEAN DEFAULT TRUE,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_promotion_value CHECK (valeur_reduction > 0),
    CONSTRAINT chk_promotion_dates CHECK (date_fin > date_debut)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS product_promotions (
    id_produit INT NOT NULL,
    id_promotion INT NOT NULL,
    PRIMARY KEY (id_produit, id_promotion),
    CONSTRAINT fk_pp_product FOREIGN KEY (id_produit)
        REFERENCES products(id_produit) ON DELETE CASCADE,
    CONSTRAINT fk_pp_promotion FOREIGN KEY (id_promotion)
        REFERENCES promotions(id_promotion) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS contact_messages (
    id_message INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    lu BOOLEAN DEFAULT FALSE,
    date_envoi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_contact_message_read (lu),
    INDEX idx_contact_message_date (date_envoi)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS site_settings (
    cle VARCHAR(100) PRIMARY KEY,
    valeur TEXT NULL,
    date_modification TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO site_settings (cle, valeur) VALUES
    ('country', 'Maroc'),
    ('contact_email', 'contact@rovelia.ma'),
    ('whatsapp_number', ''),
    ('instagram_url', ''),
    ('facebook_url', ''),
    ('tiktok_url', ''),
    ('footer_tagline', 'Une sélection pensée pour votre style, chaque jour.'),
    ('delivery_text', 'Livraison rapide partout au Maroc'),
    ('logo_url', 'assets/images/rovelia-logo.png'),
    ('announcement_offer', ''),
    ('phone_number', ''),
    ('whatsapp_message', 'Bonjour ROVELIA, je souhaite obtenir plus d’informations.'),
    ('contact_intro', 'Notre équipe vous répondra dès que possible.');

INSERT IGNORE INTO promotions
    (nom_promotion, type_reduction, valeur_reduction, date_debut, date_fin, active)
SELECT 'Première commande', 'pourcentage', 20.00, '2000-01-01 00:00:00', '2099-12-31 23:59:59', 1
WHERE NOT EXISTS (SELECT 1 FROM promotions WHERE nom_promotion = 'Première commande');

INSERT IGNORE INTO categories (nom_categorie, description) VALUES
    ('Vêtements', 'Collection de vêtements pour femmes'),
    ('Sacs', 'Collection de sacs pour femmes'),
    ('Accessoires', 'Accessoires de mode féminins');

INSERT IGNORE INTO sizes (nom_taille) VALUES
    ('XS'), ('S'), ('M'), ('L'), ('XL'), ('XXL'),
    ('36'), ('38'), ('40'), ('42'), ('44'), ('Taille unique');

INSERT IGNORE INTO colors (nom_couleur, code_hex) VALUES
    ('Noir', '#000000'), ('Blanc', '#FFFFFF'), ('Beige', '#F5F5DC'),
    ('Rose', '#D7A7B1'), ('Burgundy', '#722F37'), ('Marron', '#795548'),
    ('Gris', '#808080'), ('Bleu', '#0000FF');

INSERT IGNORE INTO cities (nom_ville, frais_livraison) VALUES
    ('Mohammedia', 0), ('Casablanca', 0), ('Rabat', 0);
