-- CoreInventory Database Schema
CREATE DATABASE IF NOT EXISTS coreinventory;
USE coreinventory;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(100) UNIQUE NOT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('manager','staff') DEFAULT 'staff',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS warehouses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  location VARCHAR(200),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL
);

CREATE TABLE IF NOT EXISTS products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  sku VARCHAR(100) UNIQUE NOT NULL,
  category_id INT,
  unit VARCHAR(50) DEFAULT 'pcs',
  reorder_level INT DEFAULT 10,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id)
);

CREATE TABLE IF NOT EXISTS stock (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  warehouse_id INT NOT NULL,
  quantity DECIMAL(10,2) DEFAULT 0,
  FOREIGN KEY (product_id) REFERENCES products(id),
  FOREIGN KEY (warehouse_id) REFERENCES warehouses(id)
);

CREATE TABLE IF NOT EXISTS receipts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  supplier VARCHAR(150),
  status ENUM('Draft','Waiting','Ready','Done','Canceled') DEFAULT 'Draft',
  warehouse_id INT,
  created_by INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (warehouse_id) REFERENCES warehouses(id),
  FOREIGN KEY (created_by) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS receipt_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  receipt_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (receipt_id) REFERENCES receipts(id),
  FOREIGN KEY (product_id) REFERENCES products(id)
);

CREATE TABLE IF NOT EXISTS deliveries (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer VARCHAR(150),
  status ENUM('Draft','Waiting','Ready','Done','Canceled') DEFAULT 'Draft',
  warehouse_id INT,
  created_by INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (warehouse_id) REFERENCES warehouses(id),
  FOREIGN KEY (created_by) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS delivery_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  delivery_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (delivery_id) REFERENCES deliveries(id),
  FOREIGN KEY (product_id) REFERENCES products(id)
);

CREATE TABLE IF NOT EXISTS transfers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  from_warehouse INT,
  to_warehouse INT,
  status ENUM('Draft','Waiting','Ready','Done','Canceled') DEFAULT 'Draft',
  created_by INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (from_warehouse) REFERENCES warehouses(id),
  FOREIGN KEY (to_warehouse) REFERENCES warehouses(id),
  FOREIGN KEY (created_by) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS transfer_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  transfer_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (transfer_id) REFERENCES transfers(id),
  FOREIGN KEY (product_id) REFERENCES products(id)
);

CREATE TABLE IF NOT EXISTS adjustments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  warehouse_id INT NOT NULL,
  old_qty DECIMAL(10,2),
  new_qty DECIMAL(10,2),
  reason VARCHAR(255),
  created_by INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id),
  FOREIGN KEY (warehouse_id) REFERENCES warehouses(id),
  FOREIGN KEY (created_by) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS stock_ledger (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  warehouse_id INT NOT NULL,
  type ENUM('Receipt','Delivery','Transfer','Adjustment') NOT NULL,
  reference_id INT,
  qty_change DECIMAL(10,2),
  note VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id),
  FOREIGN KEY (warehouse_id) REFERENCES warehouses(id)
);

-- Seed Data
INSERT INTO users (name, email, password, role) VALUES
('Admin Manager', 'admin@core.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'manager');

INSERT INTO warehouses (name, location) VALUES
('Main Warehouse', 'Building A, Floor 1'),
('Production Floor', 'Building B'),
('Storage Unit C', 'Annex Block');

INSERT INTO categories (name) VALUES ('Raw Materials'),('Finished Goods'),('Packaging'),('Electronics'),('Tools');

INSERT INTO products (name, sku, category_id, unit, reorder_level) VALUES
('Steel Rods', 'SKU-001', 1, 'kg', 20),
('Wooden Planks', 'SKU-002', 1, 'pcs', 15),
('Cardboard Boxes', 'SKU-003', 3, 'pcs', 50),
('Electric Drill', 'SKU-004', 5, 'pcs', 5),
('Steel Sheets', 'SKU-005', 1, 'kg', 30),
('PVC Pipes', 'SKU-006', 1, 'pcs', 10);

INSERT INTO stock (product_id, warehouse_id, quantity) VALUES
(1, 1, 150),(2, 1, 80),(3, 1, 200),(4, 1, 12),(5, 1, 8),(6, 1, 4),
(1, 2, 30),(2, 2, 20),(5, 2, 60),(6, 3, 5);

INSERT INTO receipts (supplier, status, warehouse_id, created_by) VALUES
('Steel Corp Ltd', 'Done', 1, 1),
('WoodWorks Inc', 'Ready', 1, 1),
('PackPro Supplies', 'Draft', 1, 1);

INSERT INTO deliveries (customer, status, warehouse_id, created_by) VALUES
('BuildRight Co', 'Done', 1, 1),
('ConstructMax', 'Ready', 1, 1);

INSERT INTO transfers (from_warehouse, to_warehouse, status, created_by) VALUES
(1, 2, 'Done', 1),(1, 3, 'Ready', 1);

INSERT INTO stock_ledger (product_id, warehouse_id, type, qty_change, note) VALUES
(1,1,'Receipt',100,'Initial receipt from Steel Corp'),
(2,1,'Receipt',80,'Wooden planks received'),
(1,1,'Delivery',-20,'Delivered to BuildRight Co'),
(5,2,'Transfer',60,'Moved to Production Floor'),
(6,1,'Adjustment',-3,'Damaged items removed');