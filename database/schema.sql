-- ============================================================
-- KasiMarket Database Schema
-- C2C E-Commerce Platform for the South African Informal Economy
-- ============================================================
-- Import this file into phpMyAdmin (or MySQL CLI) to set up
-- the full database. Includes seed data for immediate testing.
-- ============================================================

CREATE DATABASE IF NOT EXISTS kasimarket
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kasimarket;

-- ------------------------------------------------------------
-- Drop existing tables (for re-import)
-- ------------------------------------------------------------
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS reports;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS product_images;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- 1. USERS  (drives RBAC: buyer / seller / moderator / admin)
-- ------------------------------------------------------------
CREATE TABLE users (
    user_id            INT AUTO_INCREMENT PRIMARY KEY,
    email              VARCHAR(255) NOT NULL UNIQUE,
    password_hash      VARCHAR(255) NOT NULL,
    full_name          VARCHAR(150) NOT NULL,
    phone_number       VARCHAR(20)  UNIQUE,
    phone_verified     BOOLEAN      DEFAULT FALSE,
    role               ENUM('buyer','seller','moderator','admin') DEFAULT 'buyer',
    is_active          BOOLEAN      DEFAULT TRUE,
    is_suspended       BOOLEAN      DEFAULT FALSE,
    preferred_language ENUM('en','zu','xh','st','af') DEFAULT 'en',
    profile_image      VARCHAR(255),
    township           VARCHAR(100),
    city               VARCHAR(100),
    province           VARCHAR(50),
    created_at         TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at         TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login         TIMESTAMP NULL,
    INDEX idx_role (role),
    INDEX idx_active (is_active, is_suspended)
);

-- ------------------------------------------------------------
-- 2. CATEGORIES (self-referencing for sub-categories)
-- ------------------------------------------------------------
CREATE TABLE categories (
    category_id   INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    slug          VARCHAR(100) NOT NULL UNIQUE,
    parent_id     INT NULL,
    icon          VARCHAR(100),
    is_active     BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (parent_id) REFERENCES categories(category_id) ON DELETE SET NULL
);

-- ------------------------------------------------------------
-- 3. PRODUCTS (Listings)
-- ------------------------------------------------------------
CREATE TABLE products (
    product_id       INT AUTO_INCREMENT PRIMARY KEY,
    seller_id        INT NOT NULL,
    category_id      INT NOT NULL,
    title            VARCHAR(200) NOT NULL,
    description      TEXT,
    price            DECIMAL(10,2) NOT NULL,
    condition_status ENUM('new','like_new','good','fair') DEFAULT 'good',
    quantity         INT DEFAULT 1,
    status           ENUM('active','sold','removed','pending_review') DEFAULT 'active',
    location         VARCHAR(100),
    view_count       INT DEFAULT 0,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (seller_id)   REFERENCES users(user_id)        ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(category_id),
    INDEX idx_status (status),
    INDEX idx_seller (seller_id),
    FULLTEXT INDEX ft_search (title, description)
);

-- ------------------------------------------------------------
-- 4. PRODUCT IMAGES (multi-valued -> weak entity)
-- ------------------------------------------------------------
CREATE TABLE product_images (
    image_id      INT AUTO_INCREMENT PRIMARY KEY,
    product_id    INT NOT NULL,
    image_url     VARCHAR(500) NOT NULL,
    is_primary    BOOLEAN DEFAULT FALSE,
    display_order INT DEFAULT 0,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE
);

-- ------------------------------------------------------------
-- 5. ORDERS
-- ------------------------------------------------------------
CREATE TABLE orders (
    order_id          INT AUTO_INCREMENT PRIMARY KEY,
    buyer_id          INT NOT NULL,
    seller_id         INT NOT NULL,
    product_id        INT NOT NULL,
    quantity          INT NOT NULL DEFAULT 1,
    unit_price        DECIMAL(10,2) NOT NULL,
    total_amount      DECIMAL(10,2) NOT NULL,
    delivery_street   VARCHAR(150),
    delivery_suburb   VARCHAR(100),
    delivery_city     VARCHAR(100),
    delivery_postal   VARCHAR(10),
    delivery_method   ENUM('pickup','delivery') DEFAULT 'pickup',
    status            ENUM('pending','paid','shipped','delivered','cancelled','disputed') DEFAULT 'pending',
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (buyer_id)   REFERENCES users(user_id),
    FOREIGN KEY (seller_id)  REFERENCES users(user_id),
    FOREIGN KEY (product_id) REFERENCES products(product_id),
    INDEX idx_buyer (buyer_id),
    INDEX idx_seller (seller_id),
    INDEX idx_status (status)
);

-- ------------------------------------------------------------
-- 6. PAYMENTS (simulated for prototype)
-- ------------------------------------------------------------
CREATE TABLE payments (
    payment_id        INT AUTO_INCREMENT PRIMARY KEY,
    order_id          INT NOT NULL,
    amount            DECIMAL(10,2) NOT NULL,
    payment_method    ENUM('eft','mobile_money','card') NOT NULL,
    payment_reference VARCHAR(100) UNIQUE,
    status            ENUM('pending','completed','failed','refunded') DEFAULT 'pending',
    paid_at           TIMESTAMP NULL,
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE
);

-- ------------------------------------------------------------
-- 7. MESSAGES (secure buyer-seller communication)
-- ------------------------------------------------------------
CREATE TABLE messages (
    message_id   INT AUTO_INCREMENT PRIMARY KEY,
    sender_id    INT NOT NULL,
    receiver_id  INT NOT NULL,
    product_id   INT NULL,
    message_text TEXT NOT NULL,
    is_read      BOOLEAN DEFAULT FALSE,
    sent_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id)   REFERENCES users(user_id)    ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(user_id)    ON DELETE CASCADE,
    FOREIGN KEY (product_id)  REFERENCES products(product_id) ON DELETE SET NULL,
    INDEX idx_conversation (sender_id, receiver_id, sent_at)
);

-- ------------------------------------------------------------
-- 8. REVIEWS
-- ------------------------------------------------------------
CREATE TABLE reviews (
    review_id    INT AUTO_INCREMENT PRIMARY KEY,
    order_id     INT NOT NULL,
    reviewer_id  INT NOT NULL,
    reviewee_id  INT NOT NULL,
    rating       TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment      TEXT,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_review (order_id, reviewer_id),
    FOREIGN KEY (order_id)    REFERENCES orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (reviewer_id) REFERENCES users(user_id),
    FOREIGN KEY (reviewee_id) REFERENCES users(user_id)
);

-- ------------------------------------------------------------
-- 9. REPORTS (moderator queue)
-- ------------------------------------------------------------
CREATE TABLE reports (
    report_id           INT AUTO_INCREMENT PRIMARY KEY,
    reporter_id         INT NOT NULL,
    reported_product_id INT NULL,
    reported_user_id    INT NULL,
    reason              ENUM('spam','fraud','inappropriate','counterfeit','other') NOT NULL,
    description         TEXT,
    status              ENUM('pending','reviewed','dismissed','action_taken') DEFAULT 'pending',
    reviewed_by         INT NULL,
    reviewed_at         TIMESTAMP NULL,
    created_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reporter_id)         REFERENCES users(user_id),
    FOREIGN KEY (reported_product_id) REFERENCES products(product_id) ON DELETE SET NULL,
    FOREIGN KEY (reported_user_id)    REFERENCES users(user_id)       ON DELETE SET NULL,
    FOREIGN KEY (reviewed_by)         REFERENCES users(user_id)
);

-- ------------------------------------------------------------
-- 10. AUDIT LOGS (admin/moderator accountability)
-- ------------------------------------------------------------
CREATE TABLE audit_logs (
    log_id      INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    action      VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50)  NOT NULL,
    entity_id   INT NOT NULL,
    details     TEXT,
    ip_address  VARCHAR(45),
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);

-- ============================================================
-- SEED DATA
-- ============================================================
-- Default passwords for all seed accounts: "password123"
-- Hash generated with PHP: password_hash('password123', PASSWORD_DEFAULT)
-- (Change these immediately after first login.)
-- ============================================================

INSERT INTO users (email, password_hash, full_name, phone_number, phone_verified, role, township, city, province) VALUES
('admin@kasimarket.co.za',     '$2y$10$1RbdPHfG09m1kMAO2./8r.tEyX7MVerYIAOrOkB4OXM5ZrBSANjpq', 'System Administrator', '+27710000001', TRUE, 'admin',     'Sandton',     'Johannesburg', 'Gauteng'),
('moderator@kasimarket.co.za', '$2y$10$1RbdPHfG09m1kMAO2./8r.tEyX7MVerYIAOrOkB4OXM5ZrBSANjpq', 'Thandi Moderator',     '+27710000002', TRUE, 'moderator', 'Midrand',     'Johannesburg', 'Gauteng'),
('sipho@example.com',          '$2y$10$1RbdPHfG09m1kMAO2./8r.tEyX7MVerYIAOrOkB4OXM5ZrBSANjpq', 'Sipho Nkosi',          '+27710000003', TRUE, 'seller',    'Soweto',      'Johannesburg', 'Gauteng'),
('lerato@example.com',         '$2y$10$1RbdPHfG09m1kMAO2./8r.tEyX7MVerYIAOrOkB4OXM5ZrBSANjpq', 'Lerato Mokoena',       '+27710000004', TRUE, 'seller',    'Tembisa',     'Ekurhuleni',   'Gauteng'),
('busi@example.com',           '$2y$10$1RbdPHfG09m1kMAO2./8r.tEyX7MVerYIAOrOkB4OXM5ZrBSANjpq', 'Busi Dlamini',         '+27710000005', TRUE, 'buyer',     'Khayelitsha', 'Cape Town',    'Western Cape'),
('jabu@example.com',           '$2y$10$1RbdPHfG09m1kMAO2./8r.tEyX7MVerYIAOrOkB4OXM5ZrBSANjpq', 'Jabu Khumalo',         '+27710000006', FALSE,'buyer',     'Alexandra',   'Johannesburg', 'Gauteng');

INSERT INTO categories (name, slug, parent_id, icon) VALUES
('Electronics',         'electronics',         NULL, 'phone'),
('Fashion',             'fashion',             NULL, 'shirt'),
('Home & Living',       'home-living',         NULL, 'home'),
('Beauty & Health',     'beauty-health',       NULL, 'sparkles'),
('Sports & Outdoors',   'sports-outdoors',     NULL, 'bike'),
('Books & Education',   'books-education',     NULL, 'book'),
('Vehicles',            'vehicles',            NULL, 'car'),
('Food & Beverages',    'food-beverages',      NULL, 'utensils'),
('Smartphones',         'smartphones',         1,    NULL),
('Laptops',             'laptops',             1,    NULL),
('Mens Clothing',       'mens-clothing',       2,    NULL),
('Womens Clothing',     'womens-clothing',     2,    NULL),
('Furniture',           'furniture',           3,    NULL),
('Appliances',          'appliances',          3,    NULL);

INSERT INTO products (seller_id, category_id, title, description, price, condition_status, quantity, location) VALUES
(3, 9,  'Samsung Galaxy A14 - Excellent condition',           'Selling my Galaxy A14 in great condition. Original charger and box included. Battery health 95%.',                          3200.00, 'like_new', 1, 'Soweto'),
(3, 10, 'HP Laptop i5 8GB RAM',                                'HP Pavilion laptop, Intel i5 10th gen, 8GB RAM, 256GB SSD. Perfect for students and remote work.',                         6800.00, 'good',     1, 'Soweto'),
(4, 12, 'Traditional Shweshwe Dress (Size M)',                 'Beautiful handmade Shweshwe dress, size medium. Worn once for a ceremony. Cleaned and ready.',                              450.00,  'like_new', 1, 'Tembisa'),
(4, 13, 'Wooden coffee table',                                  'Solid wood coffee table, slight scratch on top but very sturdy. Buyer to collect from Tembisa.',                             850.00,  'good',     1, 'Tembisa'),
(3, 14, 'Defy washing machine 7kg',                             'Working washing machine, top loader, 7kg capacity. Selling because upgrading to bigger model.',                              2400.00, 'good',     1, 'Soweto'),
(4, 11, 'Mens Carvela leather shoes size 9',                    'Genuine leather Carvela shoes, size 9 UK, dark brown. Worn twice, like new condition.',                                    900.00,  'like_new', 1, 'Tembisa');

-- A primary image placeholder per product (you'll add real images later)
INSERT INTO product_images (product_id, image_url, is_primary, display_order) VALUES
(1, 'assets/img/placeholder.svg',   TRUE, 0),
(2, 'assets/img/placeholder.svg',  TRUE, 0),
(3, 'assets/img/placeholder.svg',   TRUE, 0),
(4, 'assets/img/placeholder.svg',   TRUE, 0),
(5, 'assets/img/placeholder.svg',  TRUE, 0),
(6, 'assets/img/placeholder.svg',   TRUE, 0);

-- Sample report so the moderator dashboard has data to show
INSERT INTO reports (reporter_id, reported_product_id, reason, description, status) VALUES
(5, 5, 'inappropriate', 'Listing description seems inaccurate. Please check.', 'pending');

-- Sample message
INSERT INTO messages (sender_id, receiver_id, product_id, message_text, is_read) VALUES
(5, 3, 1, 'Hi, is the Galaxy A14 still available? Can I pay via EFT?', FALSE),
(3, 5, 1, 'Yes still available. EFT works, I can send banking details.', TRUE);
