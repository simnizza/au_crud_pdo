CREATE DATABASE IF NOT EXISTS au_inventory_db
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE au_inventory_db;

CREATE TABLE IF NOT EXISTS categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
    product_id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    product_name VARCHAR(150) NOT NULL,
    price DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    stock INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_product_category
        FOREIGN KEY (category_id) REFERENCES categories(category_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'staff') NOT NULL DEFAULT 'staff',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO categories (category_name, description) VALUES
('កុំព្យូទ័រ (Laptops)', 'កុំព្យូទ័រយួរដៃ និងគ្រឿងបន្លាស់'),
('គ្រឿងបណ្តាញ (Networking)', 'Router, Switch និងខ្សែ Network');

INSERT INTO products (category_id, product_name, price, stock) VALUES
(1, 'ASUS Vivobook 15', 580.00, 12),
(1, 'Dell Latitude 5430', 750.00, 8),
(2, 'MikroTik hEX Router', 65.50, 25);
