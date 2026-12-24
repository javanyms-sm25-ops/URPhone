CREATE DATABASE IF NOT EXISTS urphone CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE urphone;

DROP TABLE IF EXISTS user_favorites;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS product_reviews;
DROP TABLE IF EXISTS product_images;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id int NOT NULL AUTO_INCREMENT,
  full_name varchar(100) NOT NULL,
  email varchar(100) NOT NULL,
  password_hash varchar(255) NOT NULL,
  role enum('user','admin','superadmin') NOT NULL DEFAULT 'user',
  profile_photo varchar(255) DEFAULT NULL,
  is_active tinyint(1) NOT NULL DEFAULT 1,
  remember_token varchar(255) DEFAULT NULL,
  created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE products (
  id int NOT NULL AUTO_INCREMENT,
  brand varchar(50) NOT NULL,
  title varchar(255) NOT NULL,
  url varchar(255) NOT NULL,
  discount_price decimal(10,2) NOT NULL,
  current_price decimal(10,2) NOT NULL DEFAULT 0,
  description text,
  stock int NOT NULL DEFAULT 0,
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

CREATE TABLE orders (
  id int NOT NULL AUTO_INCREMENT,
  user_id int NOT NULL,
  customer_name varchar(100) NOT NULL,
  customer_email varchar(100) NOT NULL,
  phone varchar(30) NOT NULL,
  address text NOT NULL,
  payment_method varchar(50) NOT NULL,
  status varchar(30) NOT NULL DEFAULT 'Pending',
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
  KEY idx_product_reviews_product_id (product_id),
  KEY idx_product_reviews_user_id (user_id),
  KEY idx_product_reviews_order_id (order_id),
  KEY idx_product_reviews_rating (rating),
  KEY idx_product_reviews_approved (is_approved),
  CONSTRAINT fk_product_reviews_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE,
  CONSTRAINT fk_product_reviews_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_product_reviews_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE order_items (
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

INSERT INTO users (full_name, email, password_hash, role, profile_photo) VALUES
('Super Admin', 'superadmin@urphone.com', '$2y$10$mrkmL6YlhtQGlhcdswsNvu9oVe6TLDOUkFiJjDeLXYOe.gVrXagAW', 'superadmin', NULL),
('Admin User', 'admin@urphone.com', '$2y$10$mrkmL6YlhtQGlhcdswsNvu9oVe6TLDOUkFiJjDeLXYOe.gVrXagAW', 'admin', NULL),
('Member', 'member@urphone.com', '$2y$10$mrkmL6YlhtQGlhcdswsNvu9oVe6TLDOUkFiJjDeLXYOe.gVrXagAW', 'user', NULL);

INSERT INTO products (brand, title, url, discount_price, current_price, description, stock, color, storage, ram, display_size, processor, rear_camera, front_camera, battery, operating_system, connectivity) VALUES
('Apple', 'iPhone 17 Pro Max', 'assets/images/phones/Apple IPhone 17 Pro Max.jpg', 9999.00, 8999.00, 'Big display, flagship camera, premium finish.', 8, 'Deep Blue', '2TB', '12GB', '6.9-inch Super Retina XDR OLED', 'A19 Pro', '48MP + 48MP + 48MP', '18MP', '5,088mAh', 'iOS', '5G, Wi-Fi 7, Bluetooth 6.0'),
('Apple', 'iPhone 17 Pro', 'assets/images/phones/Apple IPhone 17 Pro.jpg', 6499.00, 0, 'Pro performance with a lighter compact feel.', 9, 'Cosmic Orange', '512GB', '12GB', '6.3-inch Super Retina XDR OLED', 'A19 Pro', '48MP + 48MP + 48MP', '18MP', '4,252mAh', 'iOS', '5G, Wi-Fi 7, Bluetooth 6.0'),
('Apple', 'iPhone 17', 'assets/images/phones/AppleIPhone17.jpg', 4999.00, 4799.00, 'Balanced everyday flagship for most buyers.', 7, 'Mist Blue', '512GB', '8GB', '6.3-inch OLED', 'A19', '48MP + 48MP + 48MP', '18MP', '3,692mAh', 'iOS', '5G, Wi-Fi 7, Bluetooth 6.0'),
('Apple', 'iPhone 17e', 'assets/images/phones/Apple IPhone 17e.jpg', 3999.00, 3899.00, 'Apple experience at a lower entry price.', 12, 'Soft Pink', '512GB', '8GB', '6.1-inch OLED', 'A19', '48MP + 48MP + 12MP', '12MP', '4,005mAh', 'iOS', '5G, Wi-Fi 6, Bluetooth 5.3'),
('Apple', 'iPhone Air', 'assets/images/phones/Apple IPhone Air.jpg', 5999.00, 4999.00, 'Slim design with premium everyday performance.', 6, 'Sky Blue', '512GB', '8GB', '6.5-inch OLED', 'A19 Pro', '48MP + 48MP + 12MP', '18MP', '3,149mAh', 'iOS', '5G, Wi-Fi 7, Bluetooth 6.0'),
('Apple', 'iPhone 15', 'assets/images/phones/iphone15.jpg', 2999.00, 2599.00, 'Great value Apple pick for daily use.', 13, 'Blue', '128GB', '6GB', '6.1-inch Super Retina XDR', 'A16 Bionic', '48MP + 12MP + 12MP', '12MP', '3,349mAh', 'iOS', '5G, Wi-Fi 6, Bluetooth 5.3'),
('Samsung', 'Galaxy S24 Ultra', 'assets/images/phones/s24ultra.jpg', 6099.00, 5199.00, 'Ultra camera system and top-end Galaxy power.', 10, 'Titanium Yellow', '512GB', '12GB', '6.8-inch Dynamic AMOLED 2X', 'Snapdragon 8 Gen 3', '200MP + 50MP + 12MP + 10MP', '12MP', '5,000mAh', 'Android', '5G, Wi-Fi 7, Bluetooth 5.3'),
('Samsung', 'Galaxy Z Fold5 5G', 'assets/images/phones/Samsung Galaxy Z Fold5 5G Phantom Black 6,299.00 Normal.jpg', 7299.00, 0, 'Foldable productivity flagship for power users.', 4, 'Phantom Black', '512GB', '12GB', '7.6-inch foldable AMOLED', 'Snapdragon 8 Gen 2', '50MP + 12MP + 10MP', '10MP', '4,270mAh', 'Android', '5G, Wi-Fi 6E, Bluetooth 5.3'),
('Samsung', 'Galaxy A55', 'assets/images/phones/samsunga55.jpg', 1999.00, 1899.00, 'Reliable mid-range Samsung with modern design.', 15, 'Awesome Iceblue', '256GB', '12GB', '6.6-inch Super AMOLED', 'Exynos 1480', '50MP + 12MP + 5MP', '32MP', '5,000mAh', 'Android', '5G, Wi-Fi 6, Bluetooth 5.3'),
('Samsung', 'Galaxy S26 Ultra', 'assets/images/phones/s26ultra.jpg', 6799.00, 6699.00, 'Fan Edition balance of features and value.', 10, 'Pink Gold', '512GB', '12GB', '6.9-inch Dynamic AMOLED 2X', 'Snapdragon 8 Elite Gen 5', '200MP + 50MP + 50MP', '12MP', '5,000mAh', 'Android', '5G, Wi-Fi 7, Bluetooth 5.4'),
('vivo', 'V70', 'assets/images/showcase/v70.png', 2199.00, 2099.00, 'Stylish camera phone with premium curved display.', 16, 'Golden Hour', '256GB', '12GB', '6.59-inch AMOLED', 'Snapdragon 7 Gen 4', '50MP + 50MP + 8MP', '50MP', '6,500mAh', 'Android', '5G, Wi-Fi 6, Bluetooth 5.4'),
('vivo', 'V70 FE', 'assets/images/showcase/v70-fe.png', 1799.00, 0, 'Fashion-forward vivo option with value pricing.', 18, 'Muse Purple', '256GB', '8GB', '6.83-inch AMOLED', 'Dimensity 7360-Turbo', '200MP + 8MP', '32MP', '7,000mAh', 'Android', '5G, Wi-Fi 6, Bluetooth 5.4'),
('vivo', 'Y21 5G', 'assets/images/showcase/y21-5g.png', 599.00, 0, 'Budget 5G phone for everyday essentials.', 20, 'Gold', '128GB', '4GB', '6.74-inch LCD', 'Dimensity 6300', '50MP + 1MP', '5MP', '6,500mAh', 'Android', '5G, Wi-Fi 6, Bluetooth 5.4'),
('vivo', 'V70 5G', 'assets/images/phones/vivo v70 5G.jpg', 1999.00, 0, 'Smooth vivo all-rounder with fast connectivity.', 14, 'Gold', '256GB', '8GB', '6.83-inch AMOLED', 'Dimensity 7360-Turbo', '200MP + 8MP', '32MP', '7,000mAh', 'Android', '5G, Wi-Fi 6, Bluetooth 5.4'),
('Google', 'Pixel 10', 'assets/images/phones/Google Pixel 10.jpg', 4499.00, 0, 'Clean Android and dependable Pixel camera.', 6, 'Indigo', '256GB', '12GB', '6.3-inch OLED', 'Google Tensor G5', '48MP + 13MP', '11MP', '4,970mAh', 'Android', '5G, Wi-Fi 6E, Bluetooth 6.0'),
('Google', 'Pixel 10 Pro', 'assets/images/phones/Google Pixel 10 Pro.jpg', 5499.00, 5299.00, 'Pro-level photography with Google software features.', 5, 'Obsidian', '256GB', '16GB', '6.3-inch LTPO OLED', 'Google Tensor G5', '50MP + 48MP + 48MP', '42MP', '4,870mAh', 'Android', '5G, Wi-Fi 7, Bluetooth 6.0'),
('HONOR', 'X9d 5G', 'assets/images/phones/HONOR x9d 5G.jpg', 2146.00, 1499.00, 'Slim durable HONOR option with strong battery life.', 17, 'Reddish Brown', '256GB', '12GB', '6.79-inch AMOLED', 'Snapdragon 6 Gen 4', '108MP + 5MP', '16MP', '8,300mAh', 'Android', '5G, Wi-Fi 6, Bluetooth 5.2'),
('OPPO', 'Find X9 Pro', 'assets/images/phones/oppofindx9pro.jpg', 5099.00, 4999.00, 'Fast charging and sleek OPPO flagship styling.', 7, 'Silk White', '512GB', '12GB', '6.78-inch AMOLED', 'Dimensity 9500', '50MP + 50MP + 200MP', '50MP', '7,500mAh', 'Android', '5G, Wi-Fi 7, Bluetooth 6.0'),
('Huawei', 'Pura 70', 'assets/images/phones/pura70.jpg', 2999.00, 2799.00, 'Premium Huawei camera phone with elegant finish.', 8, 'Pink', '256GB', '12GB', '6.6-inch OLED', 'Kirin 9000', '50MP + 13MP + 12MP', '13MP', '4,900mAh', 'EMUI', '4G, Wi-Fi 6, Bluetooth 5.2'),
('Xiaomi', '14 Ultra', 'assets/images/phones/xiaomi14Ultra.jpg', 5199.00, 3999.00, 'Flagship Xiaomi performance at strong value.', 9, 'Black', '512GB', '16GB', '6.73-inch AMOLED', 'Snapdragon 8 Gen 3', '50MP + 50MP', '32MP', '5,000mAh', 'Android', '5G, Wi-Fi 7, Bluetooth 5.4'),
('HONOR', 'HONOR 400 Pro', 'assets/images/phones/HONOR400Pro.jpg', 3299.00, 2399, 'Premium HONOR phone with strong camera and smooth performance.', 10, 'Lunar Grey', '512GB', '12GB', '6.70-inch AMOLED', 'Snapdragon 8 Gen 3', '200MP + 12MP + 50MP', '50MP', '6000mAh', 'Android', '5G, Wi-Fi 7, Bluetooth 5.4'),
('HONOR', 'HONOR Magic 8 Pro', 'assets/images/phones/HONORMagic8Pro.jpg', 6489.00, 4599.00, 'Flagship HONOR model with premium display and advanced photography.', 8, 'Sunrise Gold', '512GB', '12GB', '6.71-inch LTPO OLED', 'Snapdragon 8 Elite Gen 5', '50MP + 50MP + 200MP', '50MP', '7100mAh', 'Android', '5G, Wi-Fi 7, Bluetooth 6.0'),
('HONOR', 'HONOR 600 Lite', 'assets/images/phones/HONOR600Lite.jpg', 1498.00, 0, 'Affordable HONOR option for everyday use and long battery life.', 14, 'Desert Gold', '256GB', '12GB', '6.6-inch AMOLED', 'MediaTek Dimensity 7100 Elite', '108MP + 5MP + 2MP', '16MP', '6520mAh', 'Android', '5G, Wi-Fi 6, Bluetooth 6.0'),
('Huawei', 'Huawei Mate 80 Pro', 'assets/images/phones/HuaweiMate80Pro.jpg', 3999.00, 0, 'High-end Huawei flagship with strong productivity and premium design.', 7, 'Gold', '512GB', '16GB', '6.75-inch OLED', 'Kirin 9030', '50MP + 48MP + 40MP', '13MP', '5750mAh', 'EMUI', '5G, Wi-Fi 7, Bluetooth 6.0'),
('Huawei', 'Huawei Mate XT Ultimate Edition', 'assets/images/phones/HuaweiMateXTUltimateEdition.jpg', 14999.00, 0, 'Luxury foldable Huawei device with large flexible display.', 3, 'Red', '1TB', '16GB', '10.2-inch foldable OLED', 'Kirin 9010', '50MP + 12MP + 12MP', '8MP', '5600mAh', 'EMUI', '5G, Wi-Fi 6, Bluetooth 5.2'),
('Huawei', 'Huawei Pura 80 Ultra', 'assets/images/phones/HuaweiPura80Ultra.jpg', 4799.00, 0, 'Ultra camera-focused Huawei model with premium materials.', 6, 'Prestige Gold', '512GB', '16GB', '6.80-inch OLED', 'Kirin 9020', '50MP + 40MP + 50MP', '13MP', '5170mAh', 'EMUI', '5G, Wi-Fi 7, Bluetooth 5.2'),
('OPPO', 'OPPO Reno15 Pro 5G', 'assets/images/phones/OPPOReno15Pro5G.jpg', 2999.00, 0, 'Stylish OPPO Reno series phone with strong cameras and fast charging.', 11, 'Aurora Blue', '512GB', '12GB', '6.32-inch AMOLED', 'Dimensity 8450', '50MP + 200MP + 50MP', '50MP', '6200mAh', 'Android', '5G, Wi-Fi 6, Bluetooth 5.4'),
('OPPO', 'OPPO Reno14 Pro 5G', 'assets/images/phones/OPPOReno14Pro5G.jpg', 2999.00, 0, 'Balanced Reno model with premium display and smooth daily performance.', 12, 'Opal White', '512GB', '12GB', '6.83-inch AMOLED', 'Dimensity 8450', '50MP + 50MP + 50MP', '50MP', '6200mAh', 'Android', '5G, Wi-Fi 6E, Bluetooth 5.4'),
('OPPO', 'OPPO A6 Pro 5G', 'assets/images/phones/OPPOA6Pro5G.jpg', 1199.00, 0, 'Budget OPPO 5G phone with good battery life and modern design.', 16, 'Stellar Blue', '256GB', '8GB', '6.57-inch LCD', 'MediaTek Dimensity 6300', '50MP + 2MP', '16MP', '6500mAh', 'Android', '5G, Wi-Fi 5, Bluetooth 5.4'),
('OPPO', 'OPPO A5 Pro 5G', 'assets/images/phones/OPPOA5Pro5G.jpg', 1099.00, 0, 'Entry-level OPPO 5G model for everyday communication and media.', 18, 'Bloom Pink', '256GB', '8GB', '6.67-inch LCD', 'Snapdragon 6s 4G Gen1', '50MP + 2MP', '8MP', '5800mAh', 'Android', '5G, Wi-Fi 5, Bluetooth 5.0'),
('Xiaomi', 'Xiaomi 17 Ultra', 'assets/images/phones/Xiaomi17Ultra.jpg', 5999.00, 0, 'Flagship Xiaomi Ultra phone with powerful hardware and premium cameras.', 8, 'Green', '1TB', '16GB', '6.9-inch AMOLED', 'Snapdragon 8 Elite Gen 5', '200MP + 50MP + 50MP', '50MP', '6000mAh', 'Android', '5G, Wi-Fi 7, Bluetooth 6.0'),
('Xiaomi', 'Xiaomi 15T Pro', 'assets/images/phones/Xiaomi15TPro.jpg', 3499.00, 0, 'Fast and powerful Xiaomi T series model with strong value.', 13, 'Mocha Gold', '1TB', '12GB', '6.83-inch AMOLED', 'Dimensity 9400+', '50MP + 50MP + 12MP', '32MP', '5500mAh', 'Android', '5G, Wi-Fi 7, Bluetooth 6.0'),
('REDMI', 'REDMI Note 15 Pro+ 5G', 'assets/images/phones/REDMINote15Pro+5G.jpg', 1899.00, 0, 'Balanced REDMI phone with smooth display and strong battery life.', 15, 'Blue', '512GB', '12GB', '6.83-inch AMOLED', 'Snapdragon 7 Gen 4', '200MP + 8MP', '32MP', '6500mAh', 'Android', '5G, Wi-Fi 6E, Bluetooth 5.4'),
('POCO', 'POCO F8 Ultra', 'assets/images/phones/POCOF8Ultra.jpg', 3599.00, 0, 'High-performance POCO flagship with strong gaming power.', 10, 'Denim Blue', '512GB', '16GB', '6.9-inch AMOLED', 'Snapdragon 8 Elite Gen 5', '50MP + 50MP + 50MP', '32MP', '6500mAh', 'Android', '5G, Wi-Fi 7, Bluetooth 6.0'),
('POCO', 'POCO M8 5G', 'assets/images/phones/POCOM85G.jpg', 999.00, 0, 'Affordable POCO 5G phone for daily use and entertainment.', 18, 'Black', '128GB', '6GB', '6.77-inch LCD', 'Snapdragon 6 Gen 3', '50MP + 2MP', '20MP', '5520mAh', 'Android', '5G, Wi-Fi 5, Bluetooth 5.1'),
('REDMI', 'Redmi Note 14 Pro+ 5G', 'assets/images/phones/RedmiNote14Pro+5G.jpg', 1899.00, 0, 'Premium Redmi Note model with fast charging and strong cameras.', 12, 'Frost Blue', '512GB', '12GB', '6.67-inch AMOLED', 'Snapdragon 7s Gen 3', '200MP + 8MP + 2MP', '20MP', '5110mAh', 'Android', '5G, Wi-Fi 6, Bluetooth 5.4'),
('REDMI', 'Redmi Note 13 Pro 5G', 'assets/images/phones/RedmiNote13Pro5G.jpg', 1399.00, 0, 'Value Redmi phone with sharp display and dependable performance.', 16, 'Oliver Green', '256GB', '8GB', '6.67-inch AMOLED', 'Snapdragon 7s Gen 2', '200MP + 8MP + 2MP', '16MP', '5100mAh', 'Android', '5G, Wi-Fi 5, Bluetooth 5.2');

-- Remove email verification fields from users table
ALTER TABLE users DROP COLUMN IF EXISTS email_verified;
ALTER TABLE users DROP COLUMN IF EXISTS verification_token;
ALTER TABLE users DROP COLUMN IF EXISTS verification_token_expires_at;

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

-- Technical Specification Updates
UPDATE products 
SET color = 'Deep Blue', storage = '2TB', ram = '12GB', processor = 'A19 Pro', battery = '4,900mAh'
WHERE title = 'iPhone 17 Pro Max';

UPDATE products 
SET color = 'Cosmic Orange', storage = '512GB', ram = '12GB', processor = 'A19 Pro', display_size = '6.3-inch Super Retina XDR OLED'
WHERE title = 'iPhone 17 Pro';

UPDATE products 
SET color = 'Titanium Yellow', storage = '512GB', ram = '12GB', processor = 'Snapdragon 8 Gen 3', battery = '5,000mAh'
WHERE title = 'Galaxy S24 Ultra';

UPDATE products 
SET color = 'Golden Hour', storage = '256GB', ram = '12GB', processor = 'Dimensity 8300', rear_camera = '50MP + 8MP + 2MP'
WHERE title = 'V70';

UPDATE products 
SET color = 'Reddish Brown', storage = '256GB', ram = '12GB', processor = 'Snapdragon 6 Gen 1', battery = '5,800mAh'
WHERE title = 'X9d 5G';

-- Pricing Updates
UPDATE products SET current_price = 8999.00, discount_price = 9999.00 WHERE title = 'iPhone 17 Pro Max';
UPDATE products SET current_price = 0, discount_price = 6499.00 WHERE title = 'iPhone 17 Pro';
UPDATE products SET current_price = 4799.00, discount_price = 4999.00 WHERE title = 'iPhone 17';
UPDATE products SET current_price = 3899.00, discount_price = 3999.00 WHERE title = 'iPhone 17e';
UPDATE products SET current_price = 4999.00, discount_price = 5999.00 WHERE title = 'iPhone Air';
UPDATE products SET current_price = 2599.00, discount_price = 2999.00 WHERE title = 'iPhone 15';
UPDATE products SET current_price = 5199.00, discount_price = 6099.00 WHERE title = 'Galaxy S24 Ultra';
UPDATE products SET current_price = 0, discount_price = 7299.00 WHERE title = 'Galaxy Z Fold5 5G';
UPDATE products SET current_price = 1899.00, discount_price = 1999.00 WHERE title = 'Galaxy A55';
UPDATE products SET current_price = 6699.00, discount_price = 6799.00 WHERE title = 'Galaxy S26 Ultra';
UPDATE products SET current_price = 2099.00, discount_price = 2199.00 WHERE title = 'V70';
UPDATE products SET current_price = 0, discount_price = 1799.00 WHERE title = 'V70 FE';
UPDATE products SET current_price = 0, discount_price = 599.00 WHERE title = 'Y21 5G';
UPDATE products SET current_price = 0, discount_price = 1999.00 WHERE title = 'V70 5G';
UPDATE products SET current_price = 0, discount_price = 4499.00 WHERE title = 'Pixel 10';
UPDATE products SET current_price = 5299.00, discount_price = 5499.00 WHERE title = 'Pixel 10 Pro';
UPDATE products SET current_price = 1499.00, discount_price = 2146.00 WHERE title = 'X9d 5G';
UPDATE products SET current_price = 4999.00, discount_price = 5099.00 WHERE title = 'Find X9 Pro';
UPDATE products SET current_price = 2799.00, discount_price = 2999.00 WHERE title = 'Pura 70';
UPDATE products SET current_price = 3999.00, discount_price = 5199.00 WHERE title = '14 Ultra';
UPDATE products SET current_price = 2399.00, discount_price = 3299.00 WHERE title = 'HONOR 400 Pro';
UPDATE products SET current_price = 4599.00, discount_price = 6489.00 WHERE title = 'HONOR Magic 8 Pro';
UPDATE products SET current_price = 0, discount_price = 1498.00 WHERE title = 'HONOR 600 Lite';
UPDATE products SET current_price = 0, discount_price = 3999.00 WHERE title = 'Huawei Mate 80 Pro';
UPDATE products SET current_price = 0, discount_price = 14999.00 WHERE title = 'Huawei Mate XT Ultimate Edition';
UPDATE products SET current_price = 0, discount_price = 4799.00 WHERE title = 'Huawei Pura 80 Ultra';
UPDATE products SET current_price = 0, discount_price = 2999.00 WHERE title = 'OPPO Reno15 Pro 5G';
UPDATE products SET current_price = 0, discount_price = 2999.00 WHERE title = 'OPPO Reno14 Pro 5G';
UPDATE products SET current_price = 0, discount_price = 1199.00 WHERE title = 'OPPO A6 Pro 5G';
UPDATE products SET current_price = 0, discount_price = 1099.00 WHERE title = 'OPPO A5 Pro 5G';
UPDATE products SET current_price = 0, discount_price = 5999.00 WHERE title = 'Xiaomi 17 Ultra';
UPDATE products SET current_price = 0, discount_price = 3499.00 WHERE title = 'Xiaomi 15T Pro';
UPDATE products SET current_price = 0, discount_price = 1899.00 WHERE title = 'REDMI Note 15 Pro+ 5G';
UPDATE products SET current_price = 0, discount_price = 3599.00 WHERE title = 'POCO F8 Ultra';
UPDATE products SET current_price = 0, discount_price = 999.00 WHERE title = 'POCO M8 5G';
UPDATE products SET current_price = 0, discount_price = 1899.00 WHERE title = 'Redmi Note 14 Pro+ 5G';
UPDATE products SET current_price = 0, discount_price = 1399.00 WHERE title = 'Redmi Note 13 Pro 5G';

-- Insert a dummy order for the Demo Member (user_id = 2)
INSERT INTO orders (user_id, customer_name, customer_email, phone, address, payment_method, status, total_amount) VALUES
(2, 'Demo Member', 'member@urphone.com', '012-3456789', '123 Fake Street, KL', 'Online Banking', 'Completed', 10498.00);

-- Insert the items for that order (Let's say they bought 1 iPhone 17 and 1 Galaxy S24 Ultra)
INSERT INTO order_items (order_id, product_id, item_name, unit_price, quantity, line_total) VALUES
(1, 3, 'iPhone 17', 4599.00, 1, 4599.00),
(1, 7, 'Galaxy S24 Ultra', 5899.00, 1, 5899.00);

-- Insert product images for products with multiple photos
INSERT INTO product_images (product_id, url, is_primary, sort_order) VALUES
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

-- login password for both demo accounts: passwor0
