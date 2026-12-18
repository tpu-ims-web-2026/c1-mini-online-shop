-- ============================================================================
-- IST STORE - C1 Mini Online Shop Database (MySQL / MariaDB)
-- IMS207 / IMS301 Web Design and Internet Programming
-- ============================================================================
-- Host-compatible export (tables + sample rows only, utf8mb4_unicode_ci collation).
-- Import directly into your selected database in phpMyAdmin (local or InfinityFree).
--
-- Seeded test accounts (bcrypt password_hash values):
--   Admin  : admin@iststore.com  / admin123
--   Member : member@iststore.com / 123456
--   Member : ayse@iststore.com   / 123456

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `favorites`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Users table (member and admin roles)
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('member', 'admin') NOT NULL DEFAULT 'member',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Categories table
CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `slug` VARCHAR(90) NOT NULL,
  `description` VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_name` (`name`),
  UNIQUE KEY `uq_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Products table (products.category_id -> categories.id)
CREATE TABLE `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(140) NOT NULL,
  `description` TEXT NOT NULL,
  `price` DECIMAL(10, 2) NOT NULL,
  `stock` INT UNSIGNED NOT NULL DEFAULT 0,
  `image` VARCHAR(255) NOT NULL DEFAULT 'no-image.svg',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_products_category` (`category_id`),
  CONSTRAINT `fk_products_category`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Orders table (orders.user_id -> users.id)
CREATE TABLE `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `total_amount` DECIMAL(10, 2) NOT NULL,
  `status` ENUM('Pending', 'Shipped', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_orders_user` (`user_id`),
  CONSTRAINT `fk_orders_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Order items table (stores unit_price snapshot at order time)
CREATE TABLE `order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `quantity` INT UNSIGNED NOT NULL,
  `unit_price` DECIMAL(10, 2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_order_items_order` (`order_id`),
  KEY `idx_order_items_product` (`product_id`),
  CONSTRAINT `fk_order_items_order`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_order_items_product`
    FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Favorites table (extra related table for 3-member group requirement)
CREATE TABLE `favorites` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_product` (`user_id`, `product_id`),
  KEY `idx_favorites_product` (`product_id`),
  CONSTRAINT `fk_favorites_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_favorites_product`
    FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seeded users (fictional accounts, bcrypt hashed)
INSERT INTO `users` (`id`, `full_name`, `email`, `password_hash`, `role`) VALUES
(1, 'IST Store Admin', 'admin@iststore.com', '$2y$10$Dsa7Hg0ze53xQhSyGNBWsux.YkdTDjIXUMkHFChIpW1ag8JVAQ.eK', 'admin'),
(2, 'Mert Demir', 'member@iststore.com', '$2y$10$Tjkmwd1w4TJj1NX2hWX2VOBdWewSQUgUvS6XIXieTeGe.dDfTGPMi', 'member'),
(3, 'Ayse Yilmaz', 'ayse@iststore.com', '$2y$10$r05yOxzM9d5FPbZY0o3toeUkXCBEphTcwWfFkS2P5HvxGQtwZWrAu', 'member');

-- Seeded categories (6)
INSERT INTO `categories` (`id`, `name`, `slug`, `description`) VALUES
(1, 'Mice', 'mice', 'Ultra-light wireless and wired gaming mice for competitive play.'),
(2, 'Keyboards', 'keyboards', 'Mechanical and magnetic Hall-effect gaming keyboards.'),
(3, 'Mousepads', 'mousepads', 'Control cloth, speed glass, and full desk mousepads.'),
(4, 'Headsets & Audio', 'headsets-audio', 'Gaming headphones, wireless headsets, IEMs, and USB microphones.'),
(5, 'Skates & Keycaps', 'skates-keycaps', 'PTFE dot skates, glass skates, and custom PBT keycaps.'),
(6, 'Accessories', 'accessories', 'Mouse bungees, coiled aviator cables, stands, and desk lighting.');

-- Seeded products (24, including low-stock and sold-out test products)
INSERT INTO `products` (`id`, `category_id`, `name`, `description`, `price`, `stock`, `image`) VALUES
(1, 1, 'IST Viper Air Wireless Mouse', 'Ultra-lightweight 49g wireless gaming mouse with 26,000 DPI optical sensor, optical switches, and up to 80 hours of battery life.', 2499.00, 8, 'mouse-viper.svg'),
(2, 1, 'IST Pulse Pro 8K Mouse', 'Symmetrical esports gaming mouse with included 8000Hz wireless dongle receiver, low click latency, and grippy matte shell.', 3199.00, 5, 'mouse-pulse-8k.svg'),
(3, 1, 'IST Claw Mini Wired Mouse', 'Compact fingertip-grip wired gaming mouse featuring a super-flexible paracord cable, crisp scroll encoder, and 60g chassis.', 1299.00, 12, 'mouse-claw-mini.svg'),
(4, 1, 'IST Titan Ergonomic Wireless', 'Sculpted right-handed ergonomic wireless mouse designed for long FPS and study sessions. Low stock item for cart limit testing.', 2799.00, 3, 'mouse-titan-ergo.svg'),

(5, 2, 'IST Apex 75 Mechanical Keyboard', 'Compact 75% gasket-mounted mechanical keyboard with hot-swap PCB, pre-lubed linear red switches, and machined aluminum volume knob.', 3899.00, 6, 'kb-apex-75.svg'),
(6, 2, 'IST Rapid 60 Magnetic HE Keyboard', '60% competitive gaming keyboard using Hall-effect magnetic switches with adjustable actuation and rapid trigger support.', 4599.00, 4, 'kb-rapid-60.svg'),
(7, 2, 'IST TKL Tactile Studio Keyboard', 'Tenkeyless mechanical keyboard with crisp tactile brown switches, double-shot PBT keycaps, and muted studio acoustics.', 2999.00, 9, 'kb-tkl-studio.svg'),
(8, 2, 'IST Carbon Full-Size Wireless', 'Full-size 104-key wireless mechanical keyboard with dedicated numpad and low-profile aluminum frame. Currently sold out.', 3499.00, 0, 'kb-carbon-full.svg'),

(9, 3, 'IST Control Zero XL Mousepad', '490 x 420 mm slow-glide cloth mousepad built for tactical shooters with micro-textured weave and low stitched edges.', 799.00, 15, 'pad-control-zero.svg'),
(10, 3, 'IST Speed Glass Mousepad', 'Tempered micro-etched glass gaming mousepad delivering effortless glide, easy cleaning, and zero humidity wear.', 1999.00, 4, 'pad-speed-glass.svg'),
(11, 3, 'IST Deskmat Stealth 900x400', 'Full-desk waterproof fabric mousepad with subtle Istanbul topographic contour lines and non-slip natural rubber base.', 649.00, 20, 'pad-deskmat-stealth.svg'),
(12, 3, 'IST Hybrid Wave L Mousepad', 'Balanced speed and stopping-power hybrid cloth mousepad with a cushioned 4mm base for smooth tracking.', 949.00, 7, 'pad-hybrid-wave.svg'),

(13, 4, 'IST Cloud Studio Headset', 'Closed-back over-ear gaming headphone with 53mm drivers, plush memory-foam ear cushions, steel sliders, and detachable boom mic.', 3299.00, 6, 'headset-cloud-studio.svg'),
(14, 4, 'IST Echo Wireless 2.4G Headset', 'Low-latency 2.4GHz wireless gaming headphone and Bluetooth combo with flip-to-mute microphone and 38-hour battery.', 4199.00, 5, 'headset-echo-wireless.svg'),
(15, 4, 'IST Pulse In-Ear Monitors', 'Dual-driver gaming IEM headphone set tuned for clear directional footsteps, with over-ear hooks and braided 3.5mm cable.', 1499.00, 10, 'audio-pulse-iem.svg'),
(16, 4, 'IST Cast USB Condenser Mic', 'Plug-and-play cardioid USB microphone with metal desk stand, hardware mute button, and crisp voice pickup for Discord.', 2299.00, 3, 'audio-cast-mic.svg'),

(17, 5, 'IST Flow PTFE Dot Skates (40-Pack)', 'Universal 6.5mm rounded virgin PTFE mouse dot skates for ultra-smooth glide on cloth and hybrid mousepads.', 349.00, 25, 'skate-flow-dots.svg'),
(18, 5, 'IST Ice Glass Mouse Skates', 'Precision-polished aluminosilicate glass mouse skates providing minimal static friction and effortless micro-adjustments.', 549.00, 8, 'skate-ice-glass.svg'),
(19, 5, 'IST Slate PBT Keycap Set', '132-key Cherry profile matte PBT keycap kit with crisp legends and crimson accent keys compatible with most mechanical keyboards.', 1199.00, 7, 'keycap-slate-pbt.svg'),
(20, 5, 'IST Bosphorus Artisan Esc Keycap', 'Limited resin and anodized alloy Esc keycap inspired by the Bosphorus bridge at sunset. Low stock collectible item.', 699.00, 2, 'keycap-bosphorus.svg'),

(21, 6, 'IST Flex Mouse Bungee', 'Weighted anti-slip desk bungee with a flexible silicone spring arm that eliminates wired mouse cable drag.', 499.00, 11, 'acc-mouse-bungee.svg'),
(22, 6, 'IST Coiled Aviator USB-C Cable', 'Double-sleeved custom mechanical keyboard cable with tightly coiled section and metallic GX16 detachable aviator connector.', 899.00, 9, 'acc-coiled-cable.svg'),
(23, 6, 'IST Dual Headset Stand', 'Minimalist brushed aluminum desk stand built to hold gaming headphones securely while keeping your desk tidy.', 599.00, 14, 'acc-headset-stand.svg'),
(24, 6, 'IST Screen Lightbar Pro', 'Asymmetric glare-free monitor lightbar with adjustable color temperature and wireless desktop dial puck. Currently sold out.', 1599.00, 0, 'acc-lightbar-pro.svg');

-- Seeded sample orders (3) so My Orders and Admin Orders pages display live data right away
-- Order 1: 1x 2499.00 + 2x 349.00 = 3197.00
-- Order 2: 1x 3899.00 + 1x 799.00 = 4698.00
-- Order 3: 1x 4199.00 + 1x 899.00 = 5098.00
INSERT INTO `orders` (`id`, `user_id`, `total_amount`, `status`, `created_at`) VALUES
(1, 2, 3197.00, 'Completed', '2026-12-08 14:25:00'),
(2, 2, 4698.00, 'Pending',   '2026-12-15 19:10:00'),
(3, 3, 5098.00, 'Shipped',   '2026-12-14 11:40:00');

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `quantity`, `unit_price`) VALUES
(1, 1, 1,  1, 2499.00),
(2, 1, 17, 2,  349.00),
(3, 2, 5,  1, 3899.00),
(4, 2, 9,  1,  799.00),
(5, 3, 14, 1, 4199.00),
(6, 3, 22, 1,  899.00);

-- Seeded favorites (4) so Saved Gear page displays live rows right away
INSERT INTO `favorites` (`id`, `user_id`, `product_id`) VALUES
(1, 2, 6),
(2, 2, 10),
(3, 2, 20),
(4, 3, 1);
