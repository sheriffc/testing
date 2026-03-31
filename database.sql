CREATE DATABASE IF NOT EXISTS stock_inventory;
USE stock_inventory;

-- Users and Authentication
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(250) UNIQUE NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE,
    role ENUM('admin', 'manager', 'staff', 'viewer') DEFAULT 'staff',
    status ENUM('active', 'inactive') DEFAULT 'active',
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- User Permissions
CREATE TABLE permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) UNIQUE NOT NULL,
    description TEXT
);

CREATE TABLE user_permissions (
    user_id INT,
    permission_id INT,
    PRIMARY KEY (user_id, permission_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
);

-- Password Reset Tokens
CREATE TABLE password_reset_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token VARCHAR(255) UNIQUE NOT NULL,
    otp VARCHAR(6) NOT NULL,
    email VARCHAR(100) NOT NULL,
    expired_at TIMESTAMP NOT NULL,
    used BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_token (token),
    INDEX idx_otp (otp),
    INDEX idx_expired_at (expired_at)
);

-- Categories and Subcategories
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) UNIQUE NOT NULL,
    description TEXT,
    parent_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Product Types
CREATE TABLE product_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) UNIQUE NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Suppliers
CREATE TABLE suppliers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    contact_person VARCHAR(100),
    email VARCHAR(100),
    phone VARCHAR(20),
    address TEXT,
    payment_terms VARCHAR(100),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Warehouses/Locations
CREATE TABLE warehouses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    location VARCHAR(255),
    manager_id INT,
    capacity INT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (manager_id) REFERENCES users(id)
);

-- Warehouse Zones (aisles, shelves, bins)
CREATE TABLE warehouse_zones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    warehouse_id INT,
    zone_code VARCHAR(50),
    zone_type ENUM('aisle', 'shelf', 'bin', 'floor') DEFAULT 'bin',
    capacity INT,
    description TEXT,
    FOREIGN KEY (warehouse_id) REFERENCES warehouses(id) ON DELETE CASCADE
);

-- Products
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sku VARCHAR(50) UNIQUE NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    category_id INT,
    product_type_id INT,
    barcode VARCHAR(100) UNIQUE,
    rfid_tag VARCHAR(100) UNIQUE,
    unit ENUM('piece', 'kg', 'liter', 'meter', 'box', 'pack') DEFAULT 'piece',
    min_stock_level INT DEFAULT 0,
    max_stock_level INT DEFAULT 0,
    reorder_point INT DEFAULT 0,
    selling_price DECIMAL(10,2) NOT NULL,
    cost_price DECIMAL(10,2) NOT NULL,
    wholesale_price DECIMAL(10,2),
    weight DECIMAL(8,3),
    dimensions VARCHAR(100), -- LxWxH format
    expiry_date DATE NULL,
    batch_number VARCHAR(100),
    status ENUM('active', 'inactive', 'discontinued') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id),
    FOREIGN KEY (product_type_id) REFERENCES product_types(id)
);

-- Product Warehouse Inventory
CREATE TABLE product_inventory (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT,
    warehouse_id INT,
    zone_id INT NULL,
    quantity INT DEFAULT 0,
    reserved_quantity INT DEFAULT 0, -- for pending orders
    damaged_quantity INT DEFAULT 0,
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (warehouse_id) REFERENCES warehouses(id) ON DELETE CASCADE,
    FOREIGN KEY (zone_id) REFERENCES warehouse_zones(id) ON DELETE SET NULL,
    UNIQUE KEY unique_product_warehouse (product_id, warehouse_id)
);

-- Purchase Orders
CREATE TABLE purchase_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    po_number VARCHAR(50) UNIQUE NOT NULL,
    supplier_id INT,
    warehouse_id INT,
    status ENUM('draft', 'pending', 'approved', 'ordered', 'received', 'cancelled') DEFAULT 'draft',
    payment_status ENUM('pending', 'paid', 'overdue') DEFAULT 'pending',
    total_amount DECIMAL(10,2) DEFAULT 0,
    tax_amount DECIMAL(10,2) DEFAULT 0,
    wht_amount DECIMAL(10,2) DEFAULT 0,
    discount_amount DECIMAL(10,2) DEFAULT 0,
    expected_delivery_date DATE,
    actual_delivery_date DATE NULL,
    notes TEXT,
    created_by INT,
    approved_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id),
    FOREIGN KEY (warehouse_id) REFERENCES warehouses(id),
    FOREIGN KEY (created_by) REFERENCES users(id),
    FOREIGN KEY (approved_by) REFERENCES users(id)
);

-- Purchase Order Items
CREATE TABLE purchase_order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    po_id INT,
    product_id INT,
    quantity_ordered INT,
    quantity_received INT DEFAULT 0,
    unit_price DECIMAL(10,2),
    total_price DECIMAL(10,2),
    received_date DATE NULL,
    FOREIGN KEY (po_id) REFERENCES purchase_orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Sales Orders/Customers
CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20),
    address TEXT,
    customer_type ENUM('retail', 'wholesale', 'business') DEFAULT 'retail',
    credit_limit DECIMAL(10,2) DEFAULT 0,
    current_balance DECIMAL(10,2) DEFAULT 0,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE sales_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(50) UNIQUE NOT NULL,
    customer_id INT NULL,
    warehouse_id INT,
    status ENUM('draft', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled') DEFAULT 'draft',
    order_date DATE DEFAULT (CURRENT_DATE),
    delivery_date DATE NULL,
    total_amount DECIMAL(10,2) DEFAULT 0,
    tax_amount DECIMAL(10,2) DEFAULT 0,
    wht_amount DECIMAL(10,2) DEFAULT 0,
    discount_amount DECIMAL(10,2) DEFAULT 0,
    payment_status ENUM('pending', 'paid', 'overdue') DEFAULT 'pending',
    payment_method VARCHAR(50),
    notes TEXT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id),
    FOREIGN KEY (warehouse_id) REFERENCES warehouses(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Sales Order Items
CREATE TABLE sales_order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT,
    product_id INT,
    warehouse_id INT,
    quantity_ordered INT,
    quantity_shipped INT DEFAULT 0,
    unit_price DECIMAL(10,2),
    total_price DECIMAL(10,2),
    shipped_date DATE NULL,
    FOREIGN KEY (order_id) REFERENCES sales_orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (warehouse_id) REFERENCES warehouses(id)
);

-- Stock Movements/Transfers
CREATE TABLE stock_movements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT,
    from_warehouse_id INT NULL,
    to_warehouse_id INT NULL,
    from_zone_id INT NULL,
    to_zone_id INT NULL,
    movement_type ENUM('purchase', 'sale', 'transfer', 'adjustment', 'return', 'damage') NOT NULL,
    quantity INT,
    reference_id INT, -- ID from related table (PO, SO, etc.)
    reference_type VARCHAR(50), -- 'purchase_order', 'sales_order', etc.
    reason TEXT,
    performed_by INT,
    movement_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (from_warehouse_id) REFERENCES warehouses(id),
    FOREIGN KEY (to_warehouse_id) REFERENCES warehouses(id),
    FOREIGN KEY (from_zone_id) REFERENCES warehouse_zones(id),
    FOREIGN KEY (to_zone_id) REFERENCES warehouse_zones(id),
    FOREIGN KEY (performed_by) REFERENCES users(id)
);

-- Inventory Adjustments
CREATE TABLE inventory_adjustments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT,
    warehouse_id INT,
    zone_id INT NULL,
    previous_quantity INT,
    new_quantity INT,
    adjustment_type ENUM('manual', 'system', 'audit') DEFAULT 'manual',
    reason TEXT,
    performed_by INT,
    adjustment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (warehouse_id) REFERENCES warehouses(id),
    FOREIGN KEY (zone_id) REFERENCES warehouse_zones(id),
    FOREIGN KEY (performed_by) REFERENCES users(id)
);

-- Audit Trail
CREATE TABLE audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100),
    table_name VARCHAR(50),
    record_id INT,
    old_values JSON,
    new_values JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Forecasting Data
CREATE TABLE sales_forecast (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT,
    forecast_date DATE,
    forecasted_quantity INT,
    actual_quantity INT NULL,
    confidence_level DECIMAL(3,2), -- 0.00 to 1.00
    forecast_method VARCHAR(50), -- 'moving_average', 'linear_regression', etc.
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Notifications/Alerts
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    type ENUM('low_stock', 'expiry', 'order_due', 'system') DEFAULT 'system',
    title VARCHAR(255),
    message TEXT,
    is_read BOOLEAN DEFAULT FALSE,
    related_id INT NULL, -- ID of related record
    related_type VARCHAR(50) NULL, -- 'product', 'purchase_order', etc.
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Product Deletion Log (Reconciliation Tracking)
CREATE TABLE product_deletion_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    sku VARCHAR(50) NOT NULL,
    product_name VARCHAR(255) NOT NULL,
    category_id INT,
    category_name VARCHAR(100),
    product_type_id INT,
    product_type_name VARCHAR(100),
    cost_price DECIMAL(10,2),
    selling_price DECIMAL(10,2),
    wholesale_price DECIMAL(10,2),
    total_quantity_deducted INT DEFAULT 0,
    total_cost_value DECIMAL(12,2) DEFAULT 0.00,
    total_selling_value DECIMAL(12,2) DEFAULT 0.00,
    total_wholesale_value DECIMAL(12,2) DEFAULT 0.00,
    inventory_breakdown JSON, -- Array of {warehouse_id, warehouse_name, quantity, cost_value} objects
    deleted_by INT NOT NULL,
    deleted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reason TEXT,
    reconciliation_status ENUM('pending', 'verified', 'archived') DEFAULT 'pending',
    reconciliation_verified_by INT,
    reconciliation_verified_at TIMESTAMP NULL,
    notes TEXT,
    FOREIGN KEY (deleted_by) REFERENCES users(id),
    FOREIGN KEY (reconciliation_verified_by) REFERENCES users(id),
    INDEX idx_product_id (product_id),
    INDEX idx_sku (sku),
    INDEX idx_deleted_at (deleted_at),
    INDEX idx_reconciliation_status (reconciliation_status)
);

-- Insert default permissions
INSERT INTO permissions (name, description) VALUES
('view_inventory', 'View inventory levels'),
('manage_inventory', 'Add, edit, delete inventory items'),
('view_orders', 'View purchase and sales orders'),
('manage_orders', 'Create and manage orders'),
('view_reports', 'View reports and analytics'),
('manage_users', 'Manage user accounts and permissions'),
('view_audit', 'View audit logs'),
('manage_settings', 'Manage system settings');

-- Insert sample data
INSERT INTO users (username, password, email, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@example.com', 'admin'), -- password: password
('manager', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'manager@example.com', 'manager'),
('staff', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff@example.com', 'staff');

-- Assign permissions to admin
INSERT INTO user_permissions (user_id, permission_id)
SELECT u.id, p.id FROM users u, permissions p WHERE u.username = 'admin';

INSERT INTO categories (name, description) VALUES
('Electronics', 'Electronic devices and accessories'),
('Clothing', 'Apparel and fashion items'),
('Food & Beverages', 'Food items and drinks'),
('Office Supplies', 'Office and stationery items');

INSERT INTO suppliers (name, contact_person, email, phone) VALUES
('Tech Supplies Inc', 'John Doe', 'john@techsupplies.com', '+1234567890'),
('Fashion Wholesale', 'Jane Smith', 'jane@fashionwholesale.com', '+1234567891');

INSERT INTO warehouses (name, location, capacity) VALUES
('Main Warehouse', 'Building A, Floor 1', 10000),
('Secondary Warehouse', 'Building B, Floor 2', 5000);

INSERT INTO warehouse_zones (warehouse_id, zone_code, zone_type, capacity) VALUES
(1, 'A-01', 'aisle', 1000),
(1, 'A-01-01', 'shelf', 100),
(1, 'A-01-01-01', 'bin', 50);

INSERT INTO products (sku, name, description, category_id, barcode, unit, min_stock_level, reorder_point, selling_price, cost_price) VALUES
('LAPTOP-001', 'Gaming Laptop', 'High-performance gaming laptop', 1, '1234567890123', 'piece', 5, 10, 1200.00, 900.00),
('TSHIRT-001', 'Cotton T-Shirt', 'Comfortable cotton t-shirt', 2, '1234567890124', 'piece', 20, 50, 25.00, 15.00),
('PEN-001', 'Ballpoint Pen', 'Standard ballpoint pen', 4, '1234567890125', 'pack', 10, 25, 5.00, 2.50);

INSERT INTO product_inventory (product_id, warehouse_id, zone_id, quantity) VALUES
(1, 1, 3, 50),
(2, 1, 3, 100),
(3, 1, 3, 200);