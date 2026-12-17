CREATE DATABASE IF NOT EXISTS prash_furniture CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE prash_furniture;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS password_resets, inventory_logs, reviews, customization_requests, contact_messages, product_images, order_items, orders, cart_items, products, categories, users;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 phone VARCHAR(30) NULL,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_users_role(role)
) ENGINE=InnoDB;

CREATE TABLE password_resets (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 token_hash CHAR(64) NOT NULL,
 expires_at DATETIME NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_token_hash(token_hash),
 INDEX idx_expires_at(expires_at),
 CONSTRAINT fk_password_resets_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE categories (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 slug VARCHAR(120) NOT NULL UNIQUE,
 description VARCHAR(500) NULL,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE products (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 category_id INT UNSIGNED NULL,
 name VARCHAR(180) NOT NULL,
 slug VARCHAR(200) NULL,
 description TEXT NULL,
 material VARCHAR(180) NULL,
 dimensions VARCHAR(180) NULL,
 price DECIMAL(12,2) NOT NULL,
 stock INT UNSIGNED NOT NULL DEFAULT 0,
 image VARCHAR(500) NULL,
 is_featured TINYINT(1) NOT NULL DEFAULT 0,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT chk_products_price CHECK(price>0),
 CONSTRAINT fk_products_category FOREIGN KEY(category_id) REFERENCES categories(id) ON UPDATE CASCADE ON DELETE SET NULL,
 INDEX idx_products_category_active(category_id,is_active),
 INDEX idx_products_price(price),
 INDEX idx_products_created(created_at),
 INDEX idx_products_name(name)
) ENGINE=InnoDB;

CREATE TABLE product_images (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 product_id BIGINT UNSIGNED NOT NULL,
 image_path VARCHAR(500) NOT NULL,
 alt_text VARCHAR(180) NULL,
 sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_product_images_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE,
 INDEX idx_product_images_product(product_id,sort_order)
) ENGINE=InnoDB;

CREATE TABLE cart_items (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 product_id BIGINT UNSIGNED NOT NULL,
 quantity INT UNSIGNED NOT NULL DEFAULT 1,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_cart_user_product(user_id,product_id),
 CONSTRAINT chk_cart_quantity CHECK(quantity>0),
 CONSTRAINT fk_cart_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_cart_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE orders (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NULL,
 customer_name VARCHAR(120) NOT NULL,
 phone VARCHAR(30) NOT NULL,
 email VARCHAR(190) NOT NULL,
 delivery_address TEXT NOT NULL,
 city VARCHAR(100) NOT NULL,
 notes TEXT NULL,
 total DECIMAL(12,2) NOT NULL,
 payment_method ENUM('Cash on Delivery','eSewa QR','Khalti QR','Fonepay / Bank QR') NOT NULL DEFAULT 'Cash on Delivery',
 payment_status ENUM('Unpaid','Pending Verification','Verified','Rejected') NOT NULL DEFAULT 'Unpaid',
 payment_reference VARCHAR(120) NULL,
 payment_verified_at DATETIME NULL,
 status ENUM('Pending','Confirmed','Processing','Shipped','Delivered','Cancelled') NOT NULL DEFAULT 'Pending',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT chk_order_total CHECK(total>=0),
 CONSTRAINT fk_orders_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_orders_user_date(user_id,created_at),
 INDEX idx_orders_status(status),
 INDEX idx_orders_payment_status(payment_status),
 INDEX idx_orders_date(created_at)
) ENGINE=InnoDB;

CREATE TABLE order_items (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 order_id BIGINT UNSIGNED NOT NULL,
 product_id BIGINT UNSIGNED NULL,
 product_name VARCHAR(180) NOT NULL,
 unit_price DECIMAL(12,2) NOT NULL,
 quantity INT UNSIGNED NOT NULL,
 line_total DECIMAL(12,2) NOT NULL,
 CONSTRAINT chk_order_item_price CHECK(unit_price>=0),
 CONSTRAINT chk_order_item_qty CHECK(quantity>0),
 CONSTRAINT chk_order_item_total CHECK(line_total>=0),
 CONSTRAINT fk_order_items_order FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE,
 CONSTRAINT fk_order_items_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE SET NULL,
 INDEX idx_order_items_order(order_id)
) ENGINE=InnoDB;

CREATE TABLE customization_requests (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NULL,
 name VARCHAR(120) NOT NULL,
 email VARCHAR(190) NOT NULL,
 phone VARCHAR(30) NULL,
 product_name VARCHAR(180) NULL,
 details TEXT NOT NULL,
 status ENUM('New','Contacted','Quoted','Completed','Closed') NOT NULL DEFAULT 'New',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_custom_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_custom_status(status,created_at)
) ENGINE=InnoDB;

CREATE TABLE reviews (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 product_id BIGINT UNSIGNED NOT NULL,
 rating TINYINT UNSIGNED NOT NULL,
 review_text TEXT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT chk_review_rating CHECK(rating BETWEEN 1 AND 5),
 CONSTRAINT fk_reviews_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_reviews_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE,
 UNIQUE KEY uq_review_user_product(user_id,product_id),
 INDEX idx_reviews_product(product_id)
) ENGINE=InnoDB;

CREATE TABLE inventory_logs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 product_id BIGINT UNSIGNED NOT NULL,
 change_qty INT NOT NULL,
 reason VARCHAR(180) NOT NULL,
 reference_id BIGINT UNSIGNED NULL,
 changed_by BIGINT UNSIGNED NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_inventory_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE,
 CONSTRAINT fk_inventory_user FOREIGN KEY(changed_by) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_inventory_product_date(product_id,created_at)
) ENGINE=InnoDB;

CREATE TABLE contact_messages (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NULL,
 name VARCHAR(120) NOT NULL,
 email VARCHAR(190) NOT NULL,
 phone VARCHAR(30) NULL,
 subject VARCHAR(180) NULL,
 message TEXT NOT NULL,
 status ENUM('New','Read','Replied','Closed') NOT NULL DEFAULT 'New',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_contact_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_contact_status(status,created_at)
) ENGINE=InnoDB;

INSERT INTO categories(name,slug,description) VALUES
('Sofas','sofas','Sofas and living room seating'),('Beds','beds','Beds and bedroom furniture'),('Wardrobes','wardrobes','Storage wardrobes'),('Tables','tables','Dining, coffee and side tables'),('Chairs','chairs','Chairs and accent seating'),('Cupboards','cupboards','Practical storage cupboards'),('Dressing Tables','dressing-tables','Dressing and vanity tables'),('Custom Furniture','custom-furniture','Furniture made to your requirements');

INSERT INTO products(category_id,name,slug,description,material,dimensions,price,stock,image,is_featured,is_active) VALUES
(1,'Sajilo 3-Seater Sofa','sajilo-3-seater','A comfortable everyday sofa with clean lines and supportive cushions. A versatile fit for family living rooms.','Hardwood frame, woven upholstery','190 × 82 × 85 cm',48500,8,'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?auto=format&fit=crop&w=900&q=80',1,1),
(1,'Aangan L-Shape Sofa','aangan-l-shape','A generous L-shaped sofa for shared evenings and relaxed weekends.','Hardwood frame, fabric upholstery','250 × 165 × 85 cm',78500,4,'https://images.unsplash.com/photo-1550254478-ead40cc54513?auto=format&fit=crop&w=900&q=80',1,1),
(1,'Milan Compact Sofa','milan-compact','A compact sofa with a calm silhouette for apartments and smaller rooms.','Seasoned wood, textured fabric','150 × 78 × 82 cm',36500,6,'https://images.unsplash.com/photo-1540574163026-643ea20ade25?auto=format&fit=crop&w=900&q=80',0,1),
(2,'Nindra Queen Bed','nindra-queen','A sturdy queen bed with a simple headboard and a warm natural finish.','Seasoned hardwood','160 × 200 cm mattress size',42500,5,'https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?auto=format&fit=crop&w=900&q=80',1,1),
(2,'Aarav Storage Bed','aarav-storage-bed','A practical bed with storage space for extra bedding and seasonal items.','Hardwood, engineered panels','160 × 200 cm mattress size',59500,3,'https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?auto=format&fit=crop&w=900&q=80',0,1),
(2,'Single Comfort Bed','single-comfort-bed','A straightforward single bed designed for guest rooms and growing families.','Seasoned wood','90 × 190 cm mattress size',24500,7,'https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?auto=format&fit=crop&w=900&q=80',0,1),
(3,'Classic 3-Door Wardrobe','classic-3-door-wardrobe','Everyday storage with a hanging section and shelves to keep clothes organised.','Plywood, laminate finish','120 × 55 × 190 cm',38500,4,'https://images.unsplash.com/photo-1558997519-83ea9252edf8?auto=format&fit=crop&w=900&q=80',1,1),
(3,'Oakline 2-Door Wardrobe','oakline-wardrobe','A compact wardrobe for bedrooms where floor space matters.','Plywood, wood-look laminate','90 × 55 × 180 cm',27500,6,'https://images.unsplash.com/photo-1558997519-83ea9252edf8?auto=format&fit=crop&w=900&q=80',0,1),
(4,'Katha Coffee Table','katha-coffee-table','A low coffee table with useful surface space and a simple, balanced profile.','Hardwood','100 × 55 × 42 cm',12500,10,'https://images.unsplash.com/photo-1499933374294-4584851497cc?auto=format&fit=crop&w=900&q=80',1,1),
(4,'Sajha Dining Table','sajha-dining-table','A family dining table with a sturdy base and generous everyday tabletop.','Seasoned hardwood','150 × 85 × 76 cm',32500,3,'https://images.unsplash.com/photo-1617806118233-18e1de247200?auto=format&fit=crop&w=900&q=80',0,1),
(5,'Bato Dining Chair','bato-dining-chair','A supportive wooden dining chair with a clean, timeless shape.','Hardwood, upholstered seat','45 × 48 × 86 cm',6500,18,'https://images.unsplash.com/photo-1503602642458-232111445657?auto=format&fit=crop&w=900&q=80',0,1),
(5,'Lounge Accent Chair','lounge-accent-chair','A comfortable accent chair for a reading corner or quiet spot by the window.','Wood frame, fabric upholstery','72 × 75 × 80 cm',18500,5,'https://images.unsplash.com/photo-1567538096630-e0c55bd6374c?auto=format&fit=crop&w=900&q=80',1,1),
(6,'Ghar Storage Cupboard','ghar-storage-cupboard','A useful cupboard for household essentials, linen or everyday supplies.','Plywood, laminate finish','90 × 45 × 150 cm',19500,6,'https://images.unsplash.com/photo-1595428774223-ef52624120d2?auto=format&fit=crop&w=900&q=80',0,1),
(6,'Utility Tall Cupboard','utility-tall-cupboard','Tall storage with adjustable shelves for keeping rooms uncluttered.','Plywood, laminate finish','75 × 40 × 180 cm',16500,4,'https://images.unsplash.com/photo-1595428774223-ef52624120d2?auto=format&fit=crop&w=900&q=80',0,1),
(7,'Sajani Dressing Table','sajani-dressing-table','A compact dressing table with a mirror and handy drawer storage.','Plywood, mirror, laminate finish','90 × 40 × 145 cm',22500,5,'https://images.unsplash.com/photo-1618221195710-dd6b41faaea6?auto=format&fit=crop&w=900&q=80',1,1),
(8,'Custom Furniture Consultation','custom-furniture-consultation','Have a size, finish or design in mind? Send an inquiry so we can discuss requirements and provide a quote.','Made to order','As requested',1000,20,'https://images.unsplash.com/photo-1616486338812-3dadae4b4ace?auto=format&fit=crop&w=900&q=80',0,1),
(4,'Bihan Side Table','bihan-side-table','A small side table for a lamp, a book or the cup you reach for every morning.','Hardwood','45 × 45 × 52 cm',7200,9,'https://images.unsplash.com/photo-1499933374294-4584851497cc?auto=format&fit=crop&w=900&q=80',0,1);

INSERT INTO product_images(product_id,image_path,alt_text,sort_order) SELECT id,image, name,0 FROM products WHERE image IS NOT NULL;
