-- ============================================================
--  Natane Restaurant — Full MySQL Database Schema
--  Engine: InnoDB | Charset: utf8mb4
-- ============================================================

CREATE DATABASE IF NOT EXISTS natane_restaurant
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE natane_restaurant;

-- ─────────────────────────────────────────────
-- 1. USERS (customers + admins)
-- ─────────────────────────────────────────────
CREATE TABLE users (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(120) NOT NULL,
    email       VARCHAR(180) NOT NULL UNIQUE,
    phone       VARCHAR(30),
    password    VARCHAR(255) NOT NULL,
    role        ENUM('customer','admin') NOT NULL DEFAULT 'customer',
    is_active   TINYINT(1) NOT NULL DEFAULT 1,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email  (email),
    INDEX idx_role   (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
-- 2. AUTH TOKENS  (stateless-JWT alternative)
-- ─────────────────────────────────────────────
CREATE TABLE auth_tokens (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    token       VARCHAR(512) NOT NULL UNIQUE,
    expires_at  DATETIME NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_token     (token(64)),
    INDEX idx_user_id   (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
-- 3. MENU CATEGORIES
-- ─────────────────────────────────────────────
CREATE TABLE menu_categories (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(80) NOT NULL UNIQUE,
    slug        VARCHAR(80) NOT NULL UNIQUE,
    icon        VARCHAR(120),
    image_url   VARCHAR(512),
    sort_order  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    is_active   TINYINT(1) NOT NULL DEFAULT 1,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
-- 4. MENU ITEMS
-- ─────────────────────────────────────────────
CREATE TABLE menu_items (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id     INT UNSIGNED NOT NULL,
    title           VARCHAR(160) NOT NULL,
    slug            VARCHAR(160) NOT NULL UNIQUE,
    description     TEXT,
    price           DECIMAL(10,2) NOT NULL,
    old_price       DECIMAL(10,2),
    image_url       VARCHAR(512),
    calories        SMALLINT UNSIGNED,
    prep_time       TINYINT UNSIGNED COMMENT 'minutes',
    rating          DECIMAL(3,1) NOT NULL DEFAULT 4.5,
    reviews_count   INT UNSIGNED NOT NULL DEFAULT 0,
    tags            VARCHAR(255) COMMENT 'comma-separated',
    is_new          TINYINT(1) NOT NULL DEFAULT 0,
    is_bestseller   TINYINT(1) NOT NULL DEFAULT 0,
    is_available    TINYINT(1) NOT NULL DEFAULT 1,
    sort_order      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES menu_categories(id) ON DELETE RESTRICT,
    INDEX idx_category  (category_id),
    INDEX idx_slug      (slug),
    INDEX idx_available (is_available),
    FULLTEXT idx_search (title, description, tags)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
-- 5. RESERVATIONS
-- ─────────────────────────────────────────────
CREATE TABLE reservations (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id             INT UNSIGNED,
    guest_name          VARCHAR(120) NOT NULL,
    phone               VARCHAR(30) NOT NULL,
    email               VARCHAR(180),
    guests              TINYINT UNSIGNED NOT NULL DEFAULT 2,
    reservation_date    DATE NOT NULL,
    reservation_time    TIME NOT NULL,
    special_requests    TEXT,
    status              ENUM('pending','confirmed','cancelled','completed') NOT NULL DEFAULT 'pending',
    notes               TEXT COMMENT 'internal staff notes',
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_date      (reservation_date),
    INDEX idx_status    (status),
    INDEX idx_user      (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
-- 6. ORDERS
-- ─────────────────────────────────────────────
CREATE TABLE orders (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED,
    order_number    VARCHAR(20) NOT NULL UNIQUE,
    type            ENUM('dine-in','takeaway','delivery') NOT NULL DEFAULT 'dine-in',
    status          ENUM('pending','confirmed','preparing','ready','delivered','cancelled') NOT NULL DEFAULT 'pending',
    subtotal        DECIMAL(10,2) NOT NULL DEFAULT 0,
    tax             DECIMAL(10,2) NOT NULL DEFAULT 0,
    delivery_fee    DECIMAL(10,2) NOT NULL DEFAULT 0,
    total           DECIMAL(10,2) NOT NULL DEFAULT 0,
    payment_method  ENUM('cash','card','mobile_money') NOT NULL DEFAULT 'cash',
    payment_status  ENUM('unpaid','paid','refunded') NOT NULL DEFAULT 'unpaid',
    delivery_address TEXT,
    notes           TEXT,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_order_number (order_number),
    INDEX idx_status       (status),
    INDEX idx_user         (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
-- 7. ORDER ITEMS
-- ─────────────────────────────────────────────
CREATE TABLE order_items (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id    INT UNSIGNED NOT NULL,
    menu_id     INT UNSIGNED NOT NULL,
    title       VARCHAR(160) NOT NULL COMMENT 'snapshot at order time',
    price       DECIMAL(10,2) NOT NULL,
    quantity    SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    subtotal    DECIMAL(10,2) GENERATED ALWAYS AS (price * quantity) STORED,
    notes       VARCHAR(255),
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (menu_id)  REFERENCES menu_items(id) ON DELETE RESTRICT,
    INDEX idx_order (order_id),
    INDEX idx_menu  (menu_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
-- 8. CONTACT MESSAGES
-- ─────────────────────────────────────────────
CREATE TABLE contact_messages (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(120) NOT NULL,
    email       VARCHAR(180) NOT NULL,
    phone       VARCHAR(30),
    subject     VARCHAR(255),
    message     TEXT NOT NULL,
    is_read     TINYINT(1) NOT NULL DEFAULT 0,
    replied_at  DATETIME,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_read  (is_read),
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
-- 9. GALLERY
-- ─────────────────────────────────────────────
CREATE TABLE gallery (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(160) NOT NULL,
    description TEXT,
    image_url   VARCHAR(512) NOT NULL,
    category    VARCHAR(80),
    sort_order  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    is_active   TINYINT(1) NOT NULL DEFAULT 1,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
-- 10. TESTIMONIALS
-- ─────────────────────────────────────────────
CREATE TABLE testimonials (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_name   VARCHAR(120) NOT NULL,
    customer_role   VARCHAR(120),
    customer_image  VARCHAR(512),
    content         TEXT NOT NULL,
    rating          TINYINT UNSIGNED NOT NULL DEFAULT 5 CHECK (rating BETWEEN 1 AND 5),
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    sort_order      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
-- 11. BLOG POSTS
-- ─────────────────────────────────────────────
CREATE TABLE blog_posts (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    author_id       INT UNSIGNED,
    title           VARCHAR(255) NOT NULL,
    slug            VARCHAR(255) NOT NULL UNIQUE,
    excerpt         TEXT,
    content         LONGTEXT NOT NULL,
    image_url       VARCHAR(512),
    category        VARCHAR(80),
    tags            VARCHAR(255),
    status          ENUM('draft','published') NOT NULL DEFAULT 'draft',
    comments_count  INT UNSIGNED NOT NULL DEFAULT 0,
    views           INT UNSIGNED NOT NULL DEFAULT 0,
    published_at    DATETIME,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_slug      (slug),
    INDEX idx_status    (status),
    INDEX idx_published (published_at),
    FULLTEXT idx_search (title, excerpt, content)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
-- 12. NEWSLETTER SUBSCRIBERS
-- ─────────────────────────────────────────────
CREATE TABLE newsletter_subscribers (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email           VARCHAR(180) NOT NULL UNIQUE,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    subscribed_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    unsubscribed_at DATETIME,
    INDEX idx_email     (email),
    INDEX idx_active    (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
-- 13. CHEFS (team section)
-- ─────────────────────────────────────────────
CREATE TABLE chefs (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(120) NOT NULL,
    role        VARCHAR(120),
    bio         TEXT,
    image_url   VARCHAR(512),
    facebook    VARCHAR(255),
    instagram   VARCHAR(255),
    twitter     VARCHAR(255),
    sort_order  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    is_active   TINYINT(1) NOT NULL DEFAULT 1,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  SEED DATA
-- ============================================================

-- Admin user  (password: Admin@1234)
INSERT INTO users (name, email, phone, password, role) VALUES
('Natane Admin', 'admin@natane.et', '+251911000001',
 '$2y$12$wXzQkJv6QKmhM6fF5lNvVeOHhNe6PIuMgN2oFzNJoJdBpNRvgKGzq', 'admin');

-- Menu categories
INSERT INTO menu_categories (name, slug, icon, sort_order) VALUES
('Burgers',  'burgers',  'fas fa-hamburger', 1),
('Pizza',    'pizza',    'fas fa-pizza-slice',2),
('Chicken',  'chicken',  'fas fa-drumstick-bite',3),
('Wraps',    'wraps',    'fas fa-bread-slice',4),
('Desserts', 'desserts', 'fas fa-ice-cream',  5),
('Pasta',    'pasta',    'fas fa-utensils',   6),
('Drinks',   'drinks',   'fas fa-glass-cheers',7);

-- Sample menu items
INSERT INTO menu_items
    (category_id, title, slug, description, price, old_price, calories, prep_time, rating, reviews_count, tags, is_bestseller, is_new)
VALUES
(1,'Classic Smash Burger','classic-smash-burger',
 'Double smashed patty, cheddar, pickles, special sauce on brioche bun.',
 189,220,680,12,4.8,142,'burger,beef,classic',1,0),
(1,'BBQ Bacon Burger','bbq-bacon-burger',
 'Crispy bacon, BBQ sauce, caramelised onion, Swiss cheese.',
 209,NULL,720,14,4.7,98,'burger,bacon,bbq',0,1),
(2,'Margherita Pizza','margherita-pizza',
 'San Marzano tomato, fresh mozzarella, basil, extra-virgin olive oil.',
 249,NULL,820,18,4.9,210,'pizza,vegetarian,classic',1,0),
(2,'Pepperoni Supreme','pepperoni-supreme',
 'Double layer pepperoni, mozzarella, jalapeño, oregano.',
 279,320,980,20,4.6,175,'pizza,pepperoni,spicy',0,0),
(3,'Crispy Fried Chicken','crispy-fried-chicken',
 'Southern-style buttermilk fried chicken with honey-mustard dip.',
 159,NULL,560,10,4.7,132,'chicken,fried,crispy',1,0),
(3,'Spicy Chicken Wrap','spicy-chicken-wrap',
 'Grilled spicy chicken, coleslaw, sriracha mayo in a flour tortilla.',
 169,190,490,8,4.5,87,'chicken,wrap,spicy',0,1),
(4,'Garden Veggie Wrap','garden-veggie-wrap',
 'Hummus, roasted veggies, feta, rocket in a whole-wheat tortilla.',
 149,NULL,380,7,4.4,54,'wrap,vegetarian,healthy',0,0),
(5,'Nutella Lava Cake','nutella-lava-cake',
 'Warm chocolate cake with molten Nutella centre, vanilla ice cream.',
 119,140,480,15,4.9,203,'dessert,chocolate,warm',1,0),
(5,'Mango Cheesecake','mango-cheesecake',
 'Creamy no-bake cheesecake on digestive crust with fresh mango coulis.',
 109,NULL,410,5,4.8,167,'dessert,mango,cheesecake',0,1),
(6,'Spaghetti Carbonara','spaghetti-carbonara',
 'Al dente spaghetti, guanciale, eggs, Pecorino Romano, black pepper.',
 229,260,790,15,4.7,119,'pasta,italian,creamy',0,0);

-- Gallery
INSERT INTO gallery (title, description, image_url, category, sort_order) VALUES
('Smash Burger','Our signature double-smash burger','img/gallery/g1.jpg','food',1),
('Interior Dining','Warm and cozy dining atmosphere','img/gallery/g2.jpg','interior',2),
('Pizza Night','Wood-fired pizzas fresh from the oven','img/gallery/g3.jpg','food',3),
('Private Events','Celebrate every milestone with us','img/gallery/g4.jpg','events',4),
('Chef at Work','Passion in every plate','img/gallery/g5.jpg','kitchen',5),
('Dessert Platter','Sweet endings to perfect meals','img/gallery/g6.jpg','food',6);

-- Testimonials
INSERT INTO testimonials (customer_name, customer_role, customer_image, content, rating, sort_order) VALUES
('Selam Bekele','Food Blogger','img/testimonial/t1.jpg',
 'The smash burger here is genuinely the best I\'ve had in Addis. Perfectly juicy, crispy edges, and that special sauce is addictive!',5,1),
('Yohannes Tesfaye','Regular Customer','img/testimonial/t2.jpg',
 'Natane has become my go-to spot every Friday evening. The service is warm, the portions are generous and prices are very fair.',5,2),
('Meron Alemu','Event Planner','img/testimonial/t3.jpg',
 'We hosted our team dinner here for 20 people. The reservation process was smooth, the food was excellent across the board.',4,3),
('Dawit Girma','University Student','img/testimonial/t4.jpg',
 'The student deals are unbeatable. Crispy chicken and fries for under 150 birr? Yes please! The spicy sauce is fire.',5,4),
('Tigist Haile','Marketing Manager','img/testimonial/t5.jpg',
 'Beautiful ambiance, great cocktails, and the Nutella lava cake is absolutely divine. Perfect date-night spot in Addis.',4,5);

-- Blog posts
INSERT INTO blog_posts (author_id, title, slug, excerpt, content, category, status, published_at, comments_count) VALUES
(1,'5 Reasons Why Smash Burgers Are Taking Over Addis Ababa','smash-burgers-addis',
 'The smash burger craze has hit Ethiopia — here\'s why everyone is obsessed.',
 '<p>Smash burgers have become the talk of the town in Addis Ababa...</p>',
 'Food','published',NOW()-INTERVAL 10 DAY, 8),
(1,'A Guide to Ethiopian Coffee Pairings with Our Desserts','coffee-dessert-pairings',
 'Ethiopia is the birthplace of coffee. We explored the perfect café-dessert matchups.',
 '<p>Ethiopian coffee is world-renowned for a reason...</p>',
 'Culture','published',NOW()-INTERVAL 5 DAY, 3),
(1,'Behind the Kitchen: Meet Chef Abebe','meet-chef-abebe',
 'An intimate look at the passion and story behind Natane\'s head chef.',
 '<p>Chef Abebe Desta has been cooking since he was seven years old...</p>',
 'Staff','published',NOW()-INTERVAL 2 DAY, 12);

-- Chefs
INSERT INTO chefs (name, role, bio, image_url, sort_order) VALUES
('Abebe Desta',     'Head Chef',        'With 15 years of culinary experience across Addis and Dubai, Abebe brings world-class flavour to every plate.', 'img/chefs/chef1.jpg', 1),
('Tigist Worku',    'Pastry Chef',      'Tigist\'s desserts blend classical French technique with Ethiopian ingredients for unforgettable sweet moments.', 'img/chefs/chef2.jpg', 2),
('Solomon Tadesse', 'Grill Specialist', 'Solomon\'s mastery of fire and smoke creates the iconic char that defines our burger and chicken dishes.', 'img/chefs/chef3.jpg', 3);
