-- Admin Dashboard Database Schema
-- This file contains the database structure and sample data for the admin panel

-- Create admins table for admin authentication
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create coupons table for discount management
CREATE TABLE IF NOT EXISTS coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) UNIQUE NOT NULL,
    discount_percent INT NOT NULL,
    valid_until DATE NOT NULL,
    usage_limit INT DEFAULT 100,
    used_count INT DEFAULT 0,
    min_order_amount DECIMAL(10,2) DEFAULT 0.00,
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create reviews table for product reviews
CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    admin_response TEXT,
    moderated_at TIMESTAMP NULL,
    moderated_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (moderated_by) REFERENCES admins(id) ON DELETE SET NULL
);

-- Create admin sessions table for session management
CREATE TABLE IF NOT EXISTS admin_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    session_token VARCHAR(255) NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
);

-- Create admin activity log table for tracking admin actions
CREATE TABLE IF NOT EXISTS admin_activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    action VARCHAR(50) NOT NULL,
    table_name VARCHAR(50) NOT NULL,
    record_id INT,
    description TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
);

-- Add role column to existing users table if not exists
ALTER TABLE users ADD COLUMN IF NOT EXISTS role ENUM('user', 'admin') DEFAULT 'user';

-- Add featured column to products table if not exists
ALTER TABLE products ADD COLUMN IF NOT EXISTS featured BOOLEAN DEFAULT FALSE;

-- Insert sample admin account
-- Password: admin123 (hashed)
INSERT INTO admins (name, email, password) VALUES 
('Admin User', 'admin@reddysshop.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Insert sample coupons
INSERT INTO coupons (code, discount_percent, valid_until, usage_limit) VALUES 
('WELCOME10', 10, '2024-12-31', 100),
('SUMMER20', 20, '2024-08-31', 50),
('NEWUSER15', 15, '2024-12-31', 200),
('FLASH30', 30, '2024-06-30', 25);

-- Insert sample reviews
INSERT INTO reviews (user_id, product_id, rating, comment, status) VALUES 
(1, 1, 5, 'Beautiful dress! Perfect fit and great quality. Highly recommended!', 'approved'),
(2, 2, 4, 'Nice top, comfortable fabric. The color is exactly as shown in the picture.', 'approved'),
(1, 3, 5, 'Love this jacket! Great for casual outings and the material is very soft.', 'approved'),
(3, 1, 4, 'Good quality dress, but the size runs a bit small. Order one size up.', 'pending'),
(2, 4, 3, 'The pants are okay, but the fabric feels a bit thin for the price.', 'pending'),
(3, 5, 5, 'Excellent sweater! Very warm and stylish. Will definitely buy more colors.', 'approved'),
(1, 2, 2, 'Not satisfied with the quality. The fabric started pilling after first wash.', 'rejected');

-- Update some existing users to have admin role
UPDATE users SET role = 'admin' WHERE email = 'admin@reddysshop.com';

-- Insert additional sample data for better admin dashboard metrics
INSERT INTO users (name, email, password, phone, address, city, postal_code, role) VALUES 
('Store Manager', 'manager@reddysshop.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '555-0199', '789 Admin St', 'Admin City', '12345', 'admin');

-- Add more sample orders for better dashboard metrics
INSERT INTO orders (user_id, status, total_price, shipping_address, payment_method, payment_status) VALUES 
(1, 'delivered', 156.97, '123 Main St, Anytown, 12345', 'cod', 'paid'),
(2, 'shipped', 89.98, '456 Oak Ave, Somewhere, 67890', 'cod', 'pending'),
(3, 'pending', 234.95, '789 Pine Rd, Elsewhere, 54321', 'cod', 'pending'),
(1, 'cancelled', 67.99, '123 Main St, Anytown, 12345', 'cod', 'cancelled'),
(2, 'delivered', 145.50, '456 Oak Ave, Somewhere, 67890', 'cod', 'paid');

-- Add corresponding order items
INSERT INTO order_items (order_id, product_id, quantity, price) VALUES 
-- Order 4 items
(4, 1, 1, 79.99),
(4, 2, 1, 49.99),
(4, 3, 1, 26.99),
-- Order 5 items  
(5, 4, 1, 39.99),
(5, 5, 1, 49.99),
-- Order 6 items
(6, 1, 2, 79.99),
(6, 6, 1, 74.97),
-- Order 7 items
(7, 3, 1, 26.99),
(7, 4, 1, 39.99),
-- Order 8 items
(8, 2, 2, 49.99),
(8, 5, 1, 45.52);

-- Add tracking entries for the new orders
INSERT INTO tracking (order_id, status, message) VALUES 
(4, 'pending', 'Order placed successfully'),
(4, 'processing', 'Order is being prepared'),
(4, 'shipped', 'Order has been shipped'),
(4, 'delivered', 'Order delivered successfully'),
(5, 'pending', 'Order placed successfully'),
(5, 'processing', 'Order is being prepared'),
(5, 'shipped', 'Order has been shipped'),
(6, 'pending', 'Order placed successfully'),
(7, 'pending', 'Order placed successfully'),
(7, 'cancelled', 'Order cancelled by customer'),
(8, 'pending', 'Order placed successfully'),
(8, 'processing', 'Order is being prepared'),
(8, 'shipped', 'Order has been shipped'),
(8, 'delivered', 'Order delivered successfully');

-- Create admin_sessions table for better session management
CREATE TABLE IF NOT EXISTS admin_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    session_token VARCHAR(255) NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
);

-- Create admin_activity_log table for tracking admin actions
CREATE TABLE IF NOT EXISTS admin_activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    table_name VARCHAR(50),
    record_id INT,
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
);