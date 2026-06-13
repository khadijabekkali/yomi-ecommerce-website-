-- =============================================
--  YOMI COSMETICS — MySQL Database Schema
--  Engine: InnoDB | Charset: utf8mb4
--  Run this file once to initialise the DB.
-- =============================================

CREATE DATABASE IF NOT EXISTS yomi_cosmetics
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE yomi_cosmetics;

-- ─── 1. USERS ─────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  first_name    VARCHAR(80)  NOT NULL,
  last_name     VARCHAR(80)  NOT NULL,
  email         VARCHAR(180) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  phone         VARCHAR(30)  DEFAULT NULL,
  role          ENUM('customer','admin') NOT NULL DEFAULT 'customer',
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,
  email_verified TINYINT(1)  NOT NULL DEFAULT 0,
  verify_token  VARCHAR(64)  DEFAULT NULL,
  reset_token   VARCHAR(64)  DEFAULT NULL,
  reset_expires DATETIME     DEFAULT NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_email (email),
  INDEX idx_role  (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── 2. CATEGORIES ────────────────────────────
CREATE TABLE IF NOT EXISTS categories (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL,
  slug        VARCHAR(120) NOT NULL UNIQUE,
  description TEXT         DEFAULT NULL,
  image_path  VARCHAR(255) DEFAULT NULL,
  sort_order  SMALLINT     NOT NULL DEFAULT 0,
  is_active   TINYINT(1)   NOT NULL DEFAULT 1,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── 3. PRODUCTS ──────────────────────────────
CREATE TABLE IF NOT EXISTS products (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id   INT UNSIGNED NOT NULL,
  name          VARCHAR(220) NOT NULL,
  slug          VARCHAR(250) NOT NULL UNIQUE,
  description   TEXT         DEFAULT NULL,
  ingredients   TEXT         DEFAULT NULL,
  price         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  sale_price    DECIMAL(10,2) NOT NULL DEFAULT 0.00,  -- 0 = no sale
  stock         SMALLINT     NOT NULL DEFAULT 0,
  sku           VARCHAR(80)  DEFAULT NULL UNIQUE,
  image_path    VARCHAR(255) DEFAULT NULL,            -- primary image filename
  rating        DECIMAL(3,2) NOT NULL DEFAULT 0.00,
  review_count  INT UNSIGNED NOT NULL DEFAULT 0,
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,
  is_featured   TINYINT(1)   NOT NULL DEFAULT 0,
  is_bestseller TINYINT(1)   NOT NULL DEFAULT 0,
  is_new        TINYINT(1)   NOT NULL DEFAULT 1,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
  INDEX idx_slug       (slug),
  INDEX idx_category   (category_id),
  INDEX idx_active     (is_active),
  INDEX idx_featured   (is_featured),
  INDEX idx_bestseller (is_bestseller),
  FULLTEXT idx_search  (name, description)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── 4. PRODUCT IMAGES (gallery) ──────────────
CREATE TABLE IF NOT EXISTS product_images (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id  INT UNSIGNED NOT NULL,
  image_path  VARCHAR(255) NOT NULL,
  alt_text    VARCHAR(180) DEFAULT NULL,
  sort_order  SMALLINT     NOT NULL DEFAULT 0,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  INDEX idx_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── 5. REVIEWS ───────────────────────────────
CREATE TABLE IF NOT EXISTS reviews (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id  INT UNSIGNED NOT NULL,
  user_id     INT UNSIGNED NOT NULL,
  rating      TINYINT      NOT NULL CHECK (rating BETWEEN 1 AND 5),
  title       VARCHAR(180) DEFAULT NULL,
  body        TEXT         DEFAULT NULL,
  is_approved TINYINT(1)   NOT NULL DEFAULT 0,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
  UNIQUE KEY  uq_user_product (user_id, product_id),
  INDEX idx_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── 6. ADDRESSES ─────────────────────────────
CREATE TABLE IF NOT EXISTS addresses (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id      INT UNSIGNED NOT NULL,
  label        VARCHAR(60)  DEFAULT 'Domicile',
  first_name   VARCHAR(80)  NOT NULL,
  last_name    VARCHAR(80)  NOT NULL,
  address_line VARCHAR(255) NOT NULL,
  city         VARCHAR(100) NOT NULL,
  postal_code  VARCHAR(20)  DEFAULT NULL,
  country      VARCHAR(80)  NOT NULL DEFAULT 'Maroc',
  phone        VARCHAR(30)  DEFAULT NULL,
  is_default   TINYINT(1)   NOT NULL DEFAULT 0,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── 7. ORDERS ────────────────────────────────
CREATE TABLE IF NOT EXISTS orders (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id          INT UNSIGNED DEFAULT NULL,  -- NULL = guest checkout
  order_number     VARCHAR(20)   NOT NULL UNIQUE,
  status           ENUM('pending','processing','shipped','delivered','cancelled','refunded')
                   NOT NULL DEFAULT 'pending',
  -- Shipping snapshot (captured at checkout time)
  ship_first_name  VARCHAR(80)  NOT NULL,
  ship_last_name   VARCHAR(80)  NOT NULL,
  ship_address     VARCHAR(255) NOT NULL,
  ship_city        VARCHAR(100) NOT NULL,
  ship_postal      VARCHAR(20)  DEFAULT NULL,
  ship_country     VARCHAR(80)  NOT NULL DEFAULT 'Maroc',
  ship_phone       VARCHAR(30)  DEFAULT NULL,
  ship_email       VARCHAR(180) NOT NULL,
  -- Financials
  subtotal         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  shipping_cost    DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  tax              DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  discount         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  total            DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  -- Payment
  payment_method   VARCHAR(60)  DEFAULT 'cash_on_delivery',
  payment_status   ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
  -- Tracking
  tracking_number  VARCHAR(100) DEFAULT NULL,
  notes            TEXT         DEFAULT NULL,
  created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_user         (user_id),
  INDEX idx_order_number (order_number),
  INDEX idx_status       (status),
  INDEX idx_created      (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── 8. ORDER ITEMS ───────────────────────────
CREATE TABLE IF NOT EXISTS order_items (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id     INT UNSIGNED NOT NULL,
  product_id   INT UNSIGNED DEFAULT NULL,  -- NULL if product later deleted
  product_name VARCHAR(220) NOT NULL,       -- snapshot at purchase time
  product_sku  VARCHAR(80)  DEFAULT NULL,
  unit_price   DECIMAL(10,2) NOT NULL,
  qty          SMALLINT     NOT NULL DEFAULT 1,
  line_total   DECIMAL(10,2) NOT NULL,      -- unit_price * qty
  FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
  INDEX idx_order (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── 9. WISHLIST ──────────────────────────────
CREATE TABLE IF NOT EXISTS wishlist (
  user_id    INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  added_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, product_id),
  FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── 10. NEWSLETTER SUBSCRIBERS ───────────────
CREATE TABLE IF NOT EXISTS newsletter_subscribers (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email      VARCHAR(180) NOT NULL UNIQUE,
  is_active  TINYINT(1)   NOT NULL DEFAULT 1,
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── 11. CONTACT MESSAGES ─────────────────────
CREATE TABLE IF NOT EXISTS contact_messages (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  first_name VARCHAR(80)  NOT NULL,
  last_name  VARCHAR(80)  NOT NULL,
  email      VARCHAR(180) NOT NULL,
  phone      VARCHAR(30)  DEFAULT NULL,
  subject    VARCHAR(120) DEFAULT NULL,
  message    TEXT         NOT NULL,
  is_read    TINYINT(1)   NOT NULL DEFAULT 0,
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_is_read  (is_read),
  INDEX idx_created  (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── 12. COUPONS ──────────────────────────────
CREATE TABLE IF NOT EXISTS coupons (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code            VARCHAR(50)  NOT NULL UNIQUE,
  type            ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
  value           DECIMAL(8,2) NOT NULL,
  min_order       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  max_uses        INT          DEFAULT NULL,   -- NULL = unlimited
  uses_count      INT          NOT NULL DEFAULT 0,
  expires_at      DATETIME     DEFAULT NULL,
  is_active       TINYINT(1)   NOT NULL DEFAULT 1,
  created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
--  SEED DATA — Sample categories & products
-- =============================================

INSERT IGNORE INTO categories (name, slug, description, sort_order) VALUES
  ('Soins du Visage',   'soins-visage',   'Crèmes, sérums et masques pour le visage',    1),
  ('Maquillage',        'maquillage',     'Fards, rouges à lèvres, fond de teint',        2),
  ('Soins Capillaires', 'soins-capillaires','Shampooings, masques et huiles capillaires', 3),
  ('Parfums',           'parfums',        'Eaux de parfum et eaux de toilette',            4),
  ('Coffrets Cadeaux',  'gift',           'Coffrets beauté et sets cadeaux',              5);

INSERT IGNORE INTO products
  (category_id, name, slug, description, price, sale_price, stock, sku,
   image_path, rating, review_count, is_featured, is_bestseller, is_new)
VALUES
  (1, 'NutriGlow Gold Kesar Crème',
   'nutriglow-gold-kesar-creme',
   'Une formule luxueuse enrichie au safran pur et aux extraits d\'or 24K. Hydrate, adoucit et illumine la peau.',
   1390.00, 1280.00, 48, 'YOM-SKN-001',
   NULL, 4.80, 124, 1, 1, 0),

  (1, 'Fab Renee Glow Combo',
   'fab-renee-glow-combo',
   'Coffret de soins éclat comprenant sérum, crème de jour et crème de nuit.',
   1376.00, 1340.00, 22, 'YOM-SKN-002',
   NULL, 4.70, 89, 1, 0, 1),

  (2, 'Beauty Ultimate Eye Shadow Palette',
   'beauty-ultimate-eye-shadow-palette',
   'Palette 18 teintes ultra-pigmentées, longue tenue, effet mat et brillant.',
   1136.00, 0.00, 35, 'YOM-MKP-001',
   NULL, 4.90, 212, 1, 1, 0),

  (2, 'Swiss Beauty Blusher Compact',
   'swiss-beauty-blusher-compact',
   'Blush compact haute pigmentation pour un teint frais et lumineux.',
   1196.00, 1100.00, 60, 'YOM-MKP-002',
   NULL, 4.60, 67, 0, 0, 1),

  (2, 'Yanqina Precision Eye Liner',
   'yanqina-precision-eye-liner',
   'Eye liner waterproof à pointe fine pour un trait parfait.',
   884.00, 860.00, 90, 'YOM-MKP-003',
   NULL, 4.50, 45, 0, 1, 0),

  (2, 'Matte Poreless Liquid Foundation',
   'matte-poreless-liquid-foundation',
   'Fond de teint liquide effet mat, couvrance modulable, 24h de tenue.',
   1400.00, 1220.00, 18, 'YOM-MKP-004',
   NULL, 4.70, 98, 0, 1, 1),

  (3, 'Boho Beauty Canva Soin Capillaire',
   'boho-beauty-canva-soin-capillaire',
   'Kit complet de soin capillaire avec huile d\'argan et kératine naturelle.',
   1040.00, 0.00, 25, 'YOM-HAR-001',
   NULL, 4.60, 54, 0, 0, 1),

  (3, 'Renee Skin Prep Combo Cheveux',
   'renee-skin-prep-combo-cheveux',
   'Coffret masque + sérum pour cheveux abîmés et colorés.',
   1180.00, 1150.00, 30, 'YOM-HAR-002',
   NULL, 4.80, 41, 0, 0, 0),

  (2, 'My Tya Fashion Makeup Kit',
   'my-tya-fashion-makeup-kit',
   'Kit maquillage complet idéal pour les débutantes et les passionnées.',
   1088.00, 0.00, 15, 'YOM-MKP-005',
   NULL, 4.50, 33, 0, 0, 1),

  (3, 'Makeup Sponges Pro Kit',
   'makeup-sponges-pro-kit',
   'Kit 6 éponges haute densité pour une application impeccable.',
   1280.00, 1200.00, 55, 'YOM-ACC-001',
   NULL, 4.80, 77, 0, 1, 0);

-- Admin user (password: Admin@1234 — CHANGE IN PRODUCTION)
INSERT IGNORE INTO users (first_name, last_name, email, password_hash, role, is_active, email_verified)
VALUES (
  'Admin', 'Yomi',
  'admin@yomicosmetics.com',
  '$2b$12$QmGSO7fV0Sg8kEpCSvnfAuhQLMfX5N0RAqQ8apWCfWRjV/FA8K8xq', -- password: Admin@1234
  'admin', 1, 1
);

-- Sample coupon
INSERT IGNORE INTO coupons (code, type, value, min_order, max_uses, is_active)
VALUES ('YOMI10', 'percent', 10.00, 300.00, 100, 1);

-- ─── 13. PRODUCT TRANSLATIONS ─────────────────
-- Stores FR / EN / AR content per product
CREATE TABLE IF NOT EXISTS product_translations (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id   INT UNSIGNED NOT NULL,
  lang         ENUM('fr','en','ar') NOT NULL,
  name         VARCHAR(220) NOT NULL,
  description  TEXT         DEFAULT NULL,
  ingredients  TEXT         DEFAULT NULL,
  UNIQUE KEY uq_product_lang (product_id, lang),
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  INDEX idx_lang (lang)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed translations for existing sample products
INSERT IGNORE INTO product_translations (product_id, lang, name, description, ingredients)
SELECT p.id, 'fr', p.name, p.description, p.ingredients FROM products p WHERE p.is_active=1;

INSERT IGNORE INTO product_translations (product_id, lang, name, description, ingredients) VALUES
(1,'en','NutriGlow Gold Saffron Cream','A luxurious formula enriched with pure saffron and 24K gold extracts. Hydrates, softens and illuminates the skin.','Aqua, Glycerin, Crocus Sativus (Saffron) Extract, Gold (24K), Shea Butter, Niacinamide'),
(1,'ar','كريم النعومة والتوهج بالزعفران والذهب','تركيبة فاخرة مُخصبة بالزعفران النقي ومستخلصات الذهب عيار 24. ترطب البشرة وتنعّمها وتضيء توهجها.','ماء، غليسرين، مستخلص الزعفران، ذهب 24 قيراط، زبدة الشيا'),
(2,'en','Fab Renee Glow Combo','Glow care set including serum, day cream and night cream.','Aqua, Hyaluronic Acid, Vitamin C, Retinol, Niacinamide'),
(2,'ar','مجموعة رينيه للإشراق','مجموعة عناية بالبشرة تشمل سيروم وكريم نهاري وكريم ليلي.','ماء، حمض الهيالورونيك، فيتامين ج، ريتينول، نياسيناميد'),
(3,'en','Ultimate Eye Shadow Palette','18 ultra-pigmented shades, long-lasting, matte and shimmer effects.','Mica, Talc, Magnesium Stearate, Silica, Titanium Dioxide'),
(3,'ar','باليت ظلال العيون الاحترافي','18 درجة لونية فائقة التصبغ، طويلة الأمد، بتأثيرات مات ولامعة.','ميكا، تالك، ستيارات المغنيسيوم، سيليكا، ثاني أكسيد التيتانيوم');
