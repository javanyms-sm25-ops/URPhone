CREATE DATABASE IF NOT EXISTS urphone CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE urphone;

CREATE TABLE IF NOT EXISTS users (
  id int NOT NULL AUTO_INCREMENT,
  full_name varchar(100) NOT NULL,
  email varchar(100) NOT NULL,
  password_hash varchar(255) NOT NULL,
  role enum('user','admin','superadmin') NOT NULL DEFAULT 'user',
  superadmin_slot TINYINT GENERATED ALWAYS AS (CASE WHEN role = 'superadmin' THEN 1 ELSE NULL END) VIRTUAL UNIQUE,
  profile_photo varchar(255) DEFAULT NULL,
  is_active tinyint(1) NOT NULL DEFAULT 1,
  remember_token varchar(255) DEFAULT NULL,
  remember_until datetime DEFAULT NULL,
  reset_hash char(64) DEFAULT NULL,
  reset_until datetime DEFAULT NULL,
  session_version int NOT NULL DEFAULT 0,
  archived_at datetime DEFAULT NULL,
  created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS products (
  id int NOT NULL AUTO_INCREMENT,
  brand varchar(50) NOT NULL,
  title varchar(255) NOT NULL,
  url varchar(255) NOT NULL,
  discount_price decimal(10,2) NOT NULL,
  current_price decimal(10,2) NOT NULL DEFAULT 0,
  description text,
  stock int NOT NULL DEFAULT 0,
  archived_at datetime DEFAULT NULL,
  color varchar(100) DEFAULT NULL,
  storage varchar(50) DEFAULT NULL,
  ram varchar(50) DEFAULT NULL,
  display_size varchar(100) DEFAULT NULL,
  processor varchar(255) DEFAULT NULL,
  rear_camera varchar(255) DEFAULT NULL,
  front_camera varchar(255) DEFAULT NULL,
  battery varchar(100) DEFAULT NULL,
  operating_system varchar(100) DEFAULT NULL,
  connectivity varchar(100) DEFAULT NULL,
  created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS product_images (
  id int NOT NULL AUTO_INCREMENT,
  product_id int NOT NULL,
  url varchar(255) NOT NULL,
  is_primary tinyint(1) NOT NULL DEFAULT 0,
  sort_order int NOT NULL DEFAULT 0,
  created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_product_images_product_id (product_id),
  KEY idx_product_images_primary (product_id, is_primary),
  CONSTRAINT fk_product_images_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS orders (
  id int NOT NULL AUTO_INCREMENT,
  user_id int NOT NULL,
  customer_name varchar(100) NOT NULL,
  customer_email varchar(100) NOT NULL,
  phone varchar(30) NOT NULL,
  address text NOT NULL,
  payment_method varchar(50) NOT NULL,
  status varchar(30) NOT NULL DEFAULT 'Pending',
  checkout_key char(64) DEFAULT NULL,
  archived_at datetime DEFAULT NULL,
  UNIQUE KEY uq_checkout_key (checkout_key),
  shipping_fee decimal(10,2) NOT NULL DEFAULT 0.00,
  total_amount decimal(10,2) NOT NULL,
  created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_orders_user_id (user_id),
  CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS product_reviews (
  id int NOT NULL AUTO_INCREMENT,
  product_id int NOT NULL,
  user_id int NOT NULL,
  order_id int NOT NULL,
  rating tinyint NOT NULL CHECK (rating >= 1 AND rating <= 5),
  title varchar(255) DEFAULT NULL,
  content text,
  is_verified_purchase tinyint(1) NOT NULL DEFAULT 0,
  is_approved tinyint(1) NOT NULL DEFAULT 1,
  created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_purchase_review (order_id,product_id,user_id),
  KEY idx_product_reviews_product_id (product_id),
  KEY idx_product_reviews_user_id (user_id),
  KEY idx_product_reviews_order_id (order_id),
  KEY idx_product_reviews_rating (rating),
  KEY idx_product_reviews_approved (is_approved),
  CONSTRAINT fk_product_reviews_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE,
  CONSTRAINT fk_product_reviews_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_product_reviews_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS order_items (
  id int NOT NULL AUTO_INCREMENT,
  order_id int NOT NULL,
  product_id int NOT NULL,
  item_name varchar(255) NOT NULL,
  unit_price decimal(10,2) NOT NULL,
  quantity int NOT NULL,
  line_total decimal(10,2) NOT NULL,
  PRIMARY KEY (id),
  KEY idx_order_items_order_id (order_id),
  KEY idx_order_items_product_id (product_id),
  CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
  CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS order_events (
  id int NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_id int NOT NULL,
  actor_id int NOT NULL,
  status varchar(30) NOT NULL,
  created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_order_events_order (order_id),
  FOREIGN KEY (order_id) REFERENCES orders(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create user favorites/wishlist table
CREATE TABLE IF NOT EXISTS user_favorites (
  id int NOT NULL AUTO_INCREMENT,
  user_id int NOT NULL,
  product_id int NOT NULL,
  created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_user_favorites (user_id, product_id),
  KEY idx_user_favorites_user_id (user_id),
  KEY idx_user_favorites_product_id (product_id),
  CONSTRAINT fk_user_favorites_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_user_favorites_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Demo rows belong only to a completely empty store.
START TRANSACTION;
SET @fresh_store = NOT EXISTS (SELECT 1 FROM users) AND NOT EXISTS (SELECT 1 FROM products) AND NOT EXISTS (SELECT 1 FROM orders);

CREATE TEMPORARY TABLE seed_users LIKE users;
INSERT INTO seed_users (id, full_name, email, password_hash, role, profile_photo) VALUES
(1, 'Alex Tan', 'superadmin@urphone.com', '$2y$10$mrkmL6YlhtQGlhcdswsNvu9oVe6TLDOUkFiJjDeLXYOe.gVrXagAW', 'superadmin', NULL),
(2, 'Daniel Lim', 'admin@urphone.com', '$2y$10$mrkmL6YlhtQGlhcdswsNvu9oVe6TLDOUkFiJjDeLXYOe.gVrXagAW', 'admin', NULL),
(3, 'Chloe Wong', 'member@urphone.com', '$2y$10$mrkmL6YlhtQGlhcdswsNvu9oVe6TLDOUkFiJjDeLXYOe.gVrXagAW', 'user', NULL);
INSERT INTO seed_users (id, full_name, email, password_hash, role, profile_photo) VALUES
(4, 'Ethan Lee', 'ethan.lee@urphone.com', '$2y$12$h/OiZjlGaYxnvwXK.mtT2e46Yn1Hv9xUiTC27IAyl8MWWXFEKQSLO', 'user', NULL),
(5, 'Aisha Rahman', 'aisha.rahman@urphone.com', '$2y$12$GTpvz3GPajwdvN2oOfRIAuIX.giNJwjfLthrAJlpDJ29RAfLBVqTe', 'user', NULL),
(6, 'Marcus Ng', 'marcus.ng@urphone.com', '$2y$12$jpBX1eRkZ.cGbkCe/UrNqeWWsDQYXfSiE8nZ6hfcqMeh6uN929lO6', 'user', NULL),
(7, 'Priya Kumar', 'priya.kumar@urphone.com', '$2y$12$h7lnmBJeJUhVgCUfK6txauYBFSRwVhyzlslRZVCu1R17fu9LQrdEC', 'user', NULL),
(8, 'Sophie Chen', 'sophie.chen@urphone.com', '$2y$12$QkikNNJANVkxD3dF4iD2.uH07sduh626GSXHLcwlJPRlhimDvgzzu', 'user', NULL);
INSERT INTO users (id, full_name, email, password_hash, role, profile_photo) SELECT id, full_name, email, password_hash, role, profile_photo FROM seed_users WHERE @fresh_store;
DROP TEMPORARY TABLE seed_users;

CREATE TEMPORARY TABLE seed_products LIKE products;
INSERT INTO seed_products (id, brand, title, url, discount_price, current_price, description, stock, color, storage, ram, display_size, processor, rear_camera, front_camera, battery, operating_system, connectivity) VALUES
(1, 'Apple', 'iPhone 17 Pro Max', 'assets/images/phones/Apple IPhone 17 Pro Max.jpg', 9999.00, 8999.00, 'Big display, flagship camera, premium finish.', 8, 'Deep Blue', '2TB', '12GB', '6.9-inch Super Retina XDR OLED', 'A19 Pro', '48MP + 48MP + 48MP', '18MP', '5,088mAh', 'iOS', '5G, Wi-Fi 7, Bluetooth 6.0'),
(2, 'Apple', 'iPhone 17 Pro', 'assets/images/phones/Apple IPhone 17 Pro.jpg', 6499.00, 0, 'Pro performance with a lighter compact feel.', 9, 'Cosmic Orange', '512GB', '12GB', '6.3-inch Super Retina XDR OLED', 'A19 Pro', '48MP + 48MP + 48MP', '18MP', '4,252mAh', 'iOS', '5G, Wi-Fi 7, Bluetooth 6.0'),
(3, 'Apple', 'iPhone 17', 'assets/images/phones/AppleIPhone17.jpg', 4999.00, 4799.00, 'Balanced everyday flagship for most buyers.', 7, 'Mist Blue', '512GB', '8GB', '6.3-inch OLED', 'A19', '48MP + 48MP + 48MP', '18MP', '3,692mAh', 'iOS', '5G, Wi-Fi 7, Bluetooth 6.0'),
(4, 'Apple', 'iPhone 17e', 'assets/images/phones/Apple IPhone 17e.jpg', 3999.00, 3899.00, 'Apple experience at a lower entry price.', 12, 'Soft Pink', '512GB', '8GB', '6.1-inch OLED', 'A19', '48MP + 48MP + 12MP', '12MP', '4,005mAh', 'iOS', '5G, Wi-Fi 6, Bluetooth 5.3'),
(5, 'Apple', 'iPhone Air', 'assets/images/phones/Apple IPhone Air.jpg', 5999.00, 4999.00, 'Slim design with premium everyday performance.', 6, 'Sky Blue', '512GB', '8GB', '6.5-inch OLED', 'A19 Pro', '48MP + 48MP + 12MP', '18MP', '3,149mAh', 'iOS', '5G, Wi-Fi 7, Bluetooth 6.0'),
(6, 'Apple', 'iPhone 15', 'assets/images/phones/iphone15.jpg', 2999.00, 2599.00, 'Great value Apple pick for daily use.', 13, 'Blue', '128GB', '6GB', '6.1-inch Super Retina XDR', 'A16 Bionic', '48MP + 12MP + 12MP', '12MP', '3,349mAh', 'iOS', '5G, Wi-Fi 6, Bluetooth 5.3'),
(7, 'Samsung', 'Galaxy S24 Ultra', 'assets/images/phones/s24ultra.jpg', 6099.00, 5199.00, 'Ultra camera system and top-end Galaxy power.', 10, 'Titanium Yellow', '512GB', '12GB', '6.8-inch Dynamic AMOLED 2X', 'Snapdragon 8 Gen 3', '200MP + 50MP + 12MP + 10MP', '12MP', '5,000mAh', 'Android', '5G, Wi-Fi 7, Bluetooth 5.3'),
(8, 'Samsung', 'Galaxy Z Fold5 5G', 'assets/images/phones/Samsung Galaxy Z Fold5 5G Phantom Black 6,299.00 Normal.jpg', 7299.00, 0, 'Foldable productivity flagship for power users.', 4, 'Phantom Black', '512GB', '12GB', '7.6-inch foldable AMOLED', 'Snapdragon 8 Gen 2', '50MP + 12MP + 10MP', '10MP', '4,270mAh', 'Android', '5G, Wi-Fi 6E, Bluetooth 5.3'),
(9, 'Samsung', 'Galaxy A55', 'assets/images/phones/samsunga55.jpg', 1999.00, 1899.00, 'Reliable mid-range Samsung with modern design.', 15, 'Awesome Iceblue', '256GB', '12GB', '6.6-inch Super AMOLED', 'Exynos 1480', '50MP + 12MP + 5MP', '32MP', '5,000mAh', 'Android', '5G, Wi-Fi 6, Bluetooth 5.3'),
(10, 'Samsung', 'Galaxy S26 Ultra', 'assets/images/phones/s26ultra.jpg', 6799.00, 6699.00, 'Fan Edition balance of features and value.', 10, 'Pink Gold', '512GB', '12GB', '6.9-inch Dynamic AMOLED 2X', 'Snapdragon 8 Elite Gen 5', '200MP + 50MP + 50MP', '12MP', '5,000mAh', 'Android', '5G, Wi-Fi 7, Bluetooth 5.4'),
(11, 'vivo', 'V70', 'assets/images/showcase/v70.png', 2199.00, 2099.00, 'Stylish camera phone with premium curved display.', 16, 'Golden Hour', '256GB', '12GB', '6.59-inch AMOLED', 'Snapdragon 7 Gen 4', '50MP + 50MP + 8MP', '50MP', '6,500mAh', 'Android', '5G, Wi-Fi 6, Bluetooth 5.4'),
(12, 'vivo', 'V70 FE', 'assets/images/showcase/v70-fe.png', 1799.00, 0, 'Fashion-forward vivo option with value pricing.', 18, 'Muse Purple', '256GB', '8GB', '6.83-inch AMOLED', 'Dimensity 7360-Turbo', '200MP + 8MP', '32MP', '7,000mAh', 'Android', '5G, Wi-Fi 6, Bluetooth 5.4'),
(13, 'vivo', 'Y21 5G', 'assets/images/showcase/y21-5g.png', 599.00, 0, 'Budget 5G phone for everyday essentials.', 20, 'Gold', '128GB', '4GB', '6.74-inch LCD', 'Dimensity 6300', '50MP + 1MP', '5MP', '6,500mAh', 'Android', '5G, Wi-Fi 6, Bluetooth 5.4'),
(14, 'vivo', 'V70 5G', 'assets/images/phones/vivo v70 5G.jpg', 1999.00, 0, 'Smooth vivo all-rounder with fast connectivity.', 14, 'Gold', '256GB', '8GB', '6.83-inch AMOLED', 'Dimensity 7360-Turbo', '200MP + 8MP', '32MP', '7,000mAh', 'Android', '5G, Wi-Fi 6, Bluetooth 5.4'),
(15, 'Google', 'Pixel 10', 'assets/images/phones/Google Pixel 10.jpg', 4499.00, 0, 'Clean Android and dependable Pixel camera.', 6, 'Indigo', '256GB', '12GB', '6.3-inch OLED', 'Google Tensor G5', '48MP + 13MP', '11MP', '4,970mAh', 'Android', '5G, Wi-Fi 6E, Bluetooth 6.0'),
(16, 'Google', 'Pixel 10 Pro', 'assets/images/phones/Google Pixel 10 Pro.jpg', 5499.00, 5299.00, 'Pro-level photography with Google software features.', 5, 'Obsidian', '256GB', '16GB', '6.3-inch LTPO OLED', 'Google Tensor G5', '50MP + 48MP + 48MP', '42MP', '4,870mAh', 'Android', '5G, Wi-Fi 7, Bluetooth 6.0'),
(17, 'HONOR', 'X9d 5G', 'assets/images/phones/HONOR x9d 5G.jpg', 2146.00, 1499.00, 'Slim durable HONOR option with strong battery life.', 17, 'Reddish Brown', '256GB', '12GB', '6.79-inch AMOLED', 'Snapdragon 6 Gen 4', '108MP + 5MP', '16MP', '8,300mAh', 'Android', '5G, Wi-Fi 6, Bluetooth 5.2'),
(18, 'OPPO', 'Find X9 Pro', 'assets/images/phones/oppofindx9pro.jpg', 5099.00, 4999.00, 'Fast charging and sleek OPPO flagship styling.', 7, 'Silk White', '512GB', '12GB', '6.78-inch AMOLED', 'Dimensity 9500', '50MP + 50MP + 200MP', '50MP', '7,500mAh', 'Android', '5G, Wi-Fi 7, Bluetooth 6.0'),
(19, 'Huawei', 'Pura 70', 'assets/images/phones/pura70.jpg', 2999.00, 2799.00, 'Premium Huawei camera phone with elegant finish.', 8, 'Pink', '256GB', '12GB', '6.6-inch OLED', 'Kirin 9000', '50MP + 13MP + 12MP', '13MP', '4,900mAh', 'EMUI', '4G, Wi-Fi 6, Bluetooth 5.2'),
(20, 'Xiaomi', '14 Ultra', 'assets/images/phones/xiaomi14Ultra.jpg', 5199.00, 3999.00, 'Flagship Xiaomi performance at strong value.', 9, 'Black', '512GB', '16GB', '6.73-inch AMOLED', 'Snapdragon 8 Gen 3', '50MP + 50MP', '32MP', '5,000mAh', 'Android', '5G, Wi-Fi 7, Bluetooth 5.4'),
(21, 'HONOR', 'HONOR 400 Pro', 'assets/images/phones/HONOR400Pro.jpg', 3299.00, 2399, 'Premium HONOR phone with strong camera and smooth performance.', 10, 'Lunar Grey', '512GB', '12GB', '6.70-inch AMOLED', 'Snapdragon 8 Gen 3', '200MP + 12MP + 50MP', '50MP', '6000mAh', 'Android', '5G, Wi-Fi 7, Bluetooth 5.4'),
(22, 'HONOR', 'HONOR Magic 8 Pro', 'assets/images/phones/HONORMagic8Pro.jpg', 6489.00, 4599.00, 'Flagship HONOR model with premium display and advanced photography.', 8, 'Sunrise Gold', '512GB', '12GB', '6.71-inch LTPO OLED', 'Snapdragon 8 Elite Gen 5', '50MP + 50MP + 200MP', '50MP', '7100mAh', 'Android', '5G, Wi-Fi 7, Bluetooth 6.0'),
(23, 'HONOR', 'HONOR 600 Lite', 'assets/images/phones/HONOR600Lite.jpg', 1498.00, 0, 'Affordable HONOR option for everyday use and long battery life.', 14, 'Desert Gold', '256GB', '12GB', '6.6-inch AMOLED', 'MediaTek Dimensity 7100 Elite', '108MP + 5MP + 2MP', '16MP', '6520mAh', 'Android', '5G, Wi-Fi 6, Bluetooth 6.0'),
(24, 'Huawei', 'Huawei Mate 80 Pro', 'assets/images/phones/HuaweiMate80Pro.jpg', 3999.00, 0, 'High-end Huawei flagship with strong productivity and premium design.', 7, 'Gold', '512GB', '16GB', '6.75-inch OLED', 'Kirin 9030', '50MP + 48MP + 40MP', '13MP', '5750mAh', 'EMUI', '5G, Wi-Fi 7, Bluetooth 6.0'),
(25, 'Huawei', 'Huawei Mate XT Ultimate Edition', 'assets/images/phones/HuaweiMateXTUltimateEdition.jpg', 14999.00, 0, 'Luxury foldable Huawei device with large flexible display.', 3, 'Red', '1TB', '16GB', '10.2-inch foldable OLED', 'Kirin 9010', '50MP + 12MP + 12MP', '8MP', '5600mAh', 'EMUI', '5G, Wi-Fi 6, Bluetooth 5.2'),
(26, 'Huawei', 'Huawei Pura 80 Ultra', 'assets/images/phones/HuaweiPura80Ultra.jpg', 4799.00, 0, 'Ultra camera-focused Huawei model with premium materials.', 6, 'Prestige Gold', '512GB', '16GB', '6.80-inch OLED', 'Kirin 9020', '50MP + 40MP + 50MP', '13MP', '5170mAh', 'EMUI', '5G, Wi-Fi 7, Bluetooth 5.2'),
(27, 'OPPO', 'OPPO Reno15 Pro 5G', 'assets/images/phones/OPPOReno15Pro5G.jpg', 2999.00, 0, 'Stylish OPPO Reno series phone with strong cameras and fast charging.', 11, 'Aurora Blue', '512GB', '12GB', '6.32-inch AMOLED', 'Dimensity 8450', '50MP + 200MP + 50MP', '50MP', '6200mAh', 'Android', '5G, Wi-Fi 6, Bluetooth 5.4'),
(28, 'OPPO', 'OPPO Reno14 Pro 5G', 'assets/images/phones/OPPOReno14Pro5G.jpg', 2999.00, 0, 'Balanced Reno model with premium display and smooth daily performance.', 12, 'Opal White', '512GB', '12GB', '6.83-inch AMOLED', 'Dimensity 8450', '50MP + 50MP + 50MP', '50MP', '6200mAh', 'Android', '5G, Wi-Fi 6E, Bluetooth 5.4'),
(29, 'OPPO', 'OPPO A6 Pro 5G', 'assets/images/phones/OPPOA6Pro5G.jpg', 1199.00, 0, 'Budget OPPO 5G phone with good battery life and modern design.', 16, 'Stellar Blue', '256GB', '8GB', '6.57-inch LCD', 'MediaTek Dimensity 6300', '50MP + 2MP', '16MP', '6500mAh', 'Android', '5G, Wi-Fi 5, Bluetooth 5.4'),
(30, 'OPPO', 'OPPO A5 Pro 5G', 'assets/images/phones/OPPOA5Pro5G.jpg', 1099.00, 0, 'Entry-level OPPO 5G model for everyday communication and media.', 18, 'Bloom Pink', '256GB', '8GB', '6.67-inch LCD', 'Snapdragon 6s 4G Gen1', '50MP + 2MP', '8MP', '5800mAh', 'Android', '5G, Wi-Fi 5, Bluetooth 5.0'),
(31, 'Xiaomi', 'Xiaomi 17 Ultra', 'assets/images/phones/Xiaomi17Ultra.jpg', 5999.00, 0, 'Flagship Xiaomi Ultra phone with powerful hardware and premium cameras.', 8, 'Green', '1TB', '16GB', '6.9-inch AMOLED', 'Snapdragon 8 Elite Gen 5', '200MP + 50MP + 50MP', '50MP', '6000mAh', 'Android', '5G, Wi-Fi 7, Bluetooth 6.0'),
(32, 'Xiaomi', 'Xiaomi 15T Pro', 'assets/images/phones/Xiaomi15TPro.jpg', 3499.00, 0, 'Fast and powerful Xiaomi T series model with strong value.', 13, 'Mocha Gold', '1TB', '12GB', '6.83-inch AMOLED', 'Dimensity 9400+', '50MP + 50MP + 12MP', '32MP', '5500mAh', 'Android', '5G, Wi-Fi 7, Bluetooth 6.0'),
(33, 'REDMI', 'REDMI Note 15 Pro+ 5G', 'assets/images/phones/REDMINote15Pro+5G.jpg', 1899.00, 0, 'Balanced REDMI phone with smooth display and strong battery life.', 15, 'Blue', '512GB', '12GB', '6.83-inch AMOLED', 'Snapdragon 7 Gen 4', '200MP + 8MP', '32MP', '6500mAh', 'Android', '5G, Wi-Fi 6E, Bluetooth 5.4'),
(34, 'POCO', 'POCO F8 Ultra', 'assets/images/phones/POCOF8Ultra.jpg', 3599.00, 0, 'High-performance POCO flagship with strong gaming power.', 10, 'Denim Blue', '512GB', '16GB', '6.9-inch AMOLED', 'Snapdragon 8 Elite Gen 5', '50MP + 50MP + 50MP', '32MP', '6500mAh', 'Android', '5G, Wi-Fi 7, Bluetooth 6.0'),
(35, 'POCO', 'POCO M8 5G', 'assets/images/phones/POCOM85G.jpg', 999.00, 0, 'Affordable POCO 5G phone for daily use and entertainment.', 18, 'Black', '128GB', '6GB', '6.77-inch LCD', 'Snapdragon 6 Gen 3', '50MP + 2MP', '20MP', '5520mAh', 'Android', '5G, Wi-Fi 5, Bluetooth 5.1'),
(36, 'REDMI', 'Redmi Note 14 Pro+ 5G', 'assets/images/phones/RedmiNote14Pro+5G.jpg', 1899.00, 0, 'Premium Redmi Note model with fast charging and strong cameras.', 12, 'Frost Blue', '512GB', '12GB', '6.67-inch AMOLED', 'Snapdragon 7s Gen 3', '200MP + 8MP + 2MP', '20MP', '5110mAh', 'Android', '5G, Wi-Fi 6, Bluetooth 5.4'),
(37, 'REDMI', 'Redmi Note 13 Pro 5G', 'assets/images/phones/RedmiNote13Pro5G.jpg', 1399.00, 0, 'Value Redmi phone with sharp display and dependable performance.', 16, 'Oliver Green', '256GB', '8GB', '6.67-inch AMOLED', 'Snapdragon 7s Gen 2', '200MP + 8MP + 2MP', '16MP', '5100mAh', 'Android', '5G, Wi-Fi 5, Bluetooth 5.2');
INSERT INTO products (id, brand, title, url, discount_price, current_price, description, stock, color, storage, ram, display_size, processor, rear_camera, front_camera, battery, operating_system, connectivity) SELECT id, brand, title, url, discount_price, current_price, description, stock, color, storage, ram, display_size, processor, rear_camera, front_camera, battery, operating_system, connectivity FROM seed_products WHERE @fresh_store;
DROP TEMPORARY TABLE seed_products;

-- Technical Specification Updates
UPDATE products 
SET color = 'Deep Blue', storage = '2TB', ram = '12GB', processor = 'A19 Pro', battery = '4,900mAh'
WHERE @fresh_store AND title = 'iPhone 17 Pro Max';

UPDATE products 
SET color = 'Cosmic Orange', storage = '512GB', ram = '12GB', processor = 'A19 Pro', display_size = '6.3-inch Super Retina XDR OLED'
WHERE @fresh_store AND title = 'iPhone 17 Pro';

UPDATE products 
SET color = 'Titanium Yellow', storage = '512GB', ram = '12GB', processor = 'Snapdragon 8 Gen 3', battery = '5,000mAh'
WHERE @fresh_store AND title = 'Galaxy S24 Ultra';

UPDATE products 
SET color = 'Golden Hour', storage = '256GB', ram = '12GB', processor = 'Dimensity 8300', rear_camera = '50MP + 8MP + 2MP'
WHERE @fresh_store AND title = 'V70';

UPDATE products 
SET color = 'Reddish Brown', storage = '256GB', ram = '12GB', processor = 'Snapdragon 6 Gen 1', battery = '5,800mAh'
WHERE @fresh_store AND title = 'X9d 5G';

-- Demo purchase belongs to the member.
CREATE TEMPORARY TABLE seed_orders LIKE orders;
INSERT INTO seed_orders (id, user_id, customer_name, customer_email, phone, address, payment_method, status, total_amount) VALUES
(1, 3, 'Demo Member', 'member@urphone.com', '012-3456789', '123 Fake Street, KL', 'Online Banking', 'Completed', 10498.00);
INSERT INTO orders (id, user_id, customer_name, customer_email, phone, address, payment_method, status, total_amount) SELECT id, user_id, customer_name, customer_email, phone, address, payment_method, status, total_amount FROM seed_orders WHERE @fresh_store;
DROP TEMPORARY TABLE seed_orders;

-- Insert the items for that order (Let's say they bought 1 iPhone 17 and 1 Galaxy S24 Ultra)
CREATE TEMPORARY TABLE seed_order_items LIKE order_items;
INSERT INTO seed_order_items (order_id, product_id, item_name, unit_price, quantity, line_total) VALUES
(1, 3, 'iPhone 17', 4599.00, 1, 4599.00),
(1, 7, 'Galaxy S24 Ultra', 5899.00, 1, 5899.00);
INSERT INTO order_items (order_id, product_id, item_name, unit_price, quantity, line_total) SELECT order_id, product_id, item_name, unit_price, quantity, line_total FROM seed_order_items WHERE @fresh_store;
DROP TEMPORARY TABLE seed_order_items;

-- Insert product images for products with multiple photos
CREATE TEMPORARY TABLE seed_product_images LIKE product_images;
INSERT INTO seed_product_images (product_id, url, is_primary, sort_order) VALUES
-- iPhone 17 Pro Max (id=1)
(1, 'assets/images/phones/Apple IPhone 17 Pro Maxfeatures.jpg', 0, 2),
-- iPhone 17 Pro (id=2)
(2, 'assets/images/phones/Apple IPhone 17 Procamera.jpg', 0, 2),
(2, 'assets/images/phones/Apple IPhone 17 Promaterials.jpg', 0, 3),
-- iPhone 17 (id=3)
(3, 'assets/images/phones/AppleIPhone17camera.jpg', 0, 2),
(3, 'assets/images/phones/AppleIPhone17refresh.jpg', 0, 3),
-- iPhone 17e (id=4)
(4, 'assets/images/phones/Apple IPhone 17efeatures.jpg', 0, 2),
-- iPhone Air (id=5)
(5, 'assets/images/phones/Apple IPhone Airfeatures.jpg', 0, 2),
-- iPhone 15 (id=6)
(6, 'assets/images/phones/iphone15camera.jpg', 0, 2),
(6, 'assets/images/phones/iphone15features.jpg', 0, 3),
-- Xiaomi 14 Ultra (id=20)
(20, 'assets/images/phones/xiaomi14Ultraprocessor.jpg', 0, 2),
(20, 'assets/images/phones/xiaomi14Ultrarefresh.jpg', 0, 3),
-- Xiaomi 15T Pro (id=32)
(32, 'assets/images/phones/Xiaomi15tprobattery.jpg', 0, 2),
(32, 'assets/images/phones/Xiaomi15tproprocessor.jpg', 0, 3),
-- Xiaomi 17 Ultra (id=31)
(31, 'assets/images/phones/Xiaomi17ultraback.jpg', 0, 2),
(31, 'assets/images/phones/Xiaomi17ultraprocessor.jpg', 0, 3),
-- Redmi Note 13 Pro 5G (id=37)
(37, 'assets/images/phones/RedmiNote13Pro5Gcamera.jpg', 0, 2);
INSERT INTO product_images (product_id, url, is_primary, sort_order) SELECT product_id, url, is_primary, sort_order FROM seed_product_images WHERE @fresh_store;
DROP TEMPORARY TABLE seed_product_images;

COMMIT;
