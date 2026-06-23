-- eCommerce Database Schema
-- Created for Reddy's Shop clothing store

CREATE DATABASE IF NOT EXISTS ecommerce_clothes;
USE ecommerce_clothes;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    city VARCHAR(50),
    postal_code VARCHAR(10),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Categories table
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products table
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    stock INT DEFAULT 0,
    category_id INT,
    image_url VARCHAR(255),
    size ENUM('XS', 'S', 'M', 'L', 'XL', 'XXL') DEFAULT 'M',
    color VARCHAR(30),
    brand VARCHAR(50),
    featured BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

-- Cart table
CREATE TABLE cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Orders table
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    shipping_address TEXT,
    payment_method VARCHAR(50) DEFAULT 'Cash on Delivery',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Order items table
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Wishlist table
CREATE TABLE wishlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_wishlist (user_id, product_id)
);

-- Tracking table
CREATE TABLE tracking (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    status VARCHAR(50) NOT NULL,
    message TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

-- Insert sample categories
INSERT INTO categories (name, description) VALUES
('Dresses', 'Beautiful dresses for all occasions'),
('Tops', 'Stylish tops and blouses'),
('Bottoms', 'Pants, skirts, and shorts');

-- Insert sample users
INSERT INTO users (name, email, password, phone, address, city, postal_code) VALUES
('Emma Johnson', 'emma@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '555-0123', '123 Fashion St', 'New York', '10001'),
('Sophia Davis', 'sophia@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '555-0124', '456 Style Ave', 'Los Angeles', '90210'),
('Olivia Wilson', 'olivia@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '555-0125', '789 Trend Blvd', 'Chicago', '60601');

-- Insert sample products
INSERT INTO products (name, description, price, stock, category_id, image_url, size, color, brand, featured) VALUES
('Floral Summer Dress', 'Beautiful floral dress perfect for summer occasions', 89.99, 25, 1, 'https://images.unsplash.com/photo-1595777457583-95e059d581b8?w=400', 'M', 'Pink', 'May Collection', TRUE),
('Elegant Evening Gown', 'Sophisticated evening dress for special events', 159.99, 15, 1, 'https://images.unsplash.com/photo-1566479179817-c0b5b4b6b2b8?w=400', 'L', 'Black', 'May Collection', TRUE),
('Casual Midi Dress', 'Comfortable midi dress for everyday wear', 69.99, 30, 1, 'https://images.unsplash.com/photo-1572804013309-59a88b7e92f1?w=400', 'S', 'Blue', 'May Collection', FALSE),
('Silk Blouse', 'Luxurious silk blouse for professional look', 79.99, 20, 2, 'https://images.unsplash.com/photo-1551698618-1dfe5d97d256?w=400', 'M', 'White', 'May Collection', TRUE),
('Cotton T-Shirt', 'Soft cotton t-shirt for casual wear', 29.99, 50, 2, 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?w=400', 'L', 'Gray', 'May Collection', FALSE),
('Denim Jacket', 'Classic denim jacket for layering', 99.99, 18, 2, 'https://images.unsplash.com/photo-1544966503-7cc5ac882d5f?w=400', 'M', 'Blue', 'May Collection', TRUE),
('High-Waist Jeans', 'Trendy high-waist jeans with perfect fit', 89.99, 35, 3, 'https://images.unsplash.com/photo-1541099649105-f69ad21f3246?w=400', 'M', 'Dark Blue', 'May Collection', FALSE),
('Pleated Skirt', 'Elegant pleated skirt for office or casual', 59.99, 22, 3, 'https://images.unsplash.com/photo-1583496661160-fb5886a13d44?w=400', 'S', 'Beige', 'May Collection', TRUE),
('Linen Shorts', 'Comfortable linen shorts for summer', 45.99, 28, 3, 'https://images.unsplash.com/photo-1591195853828-11db59a44f6b?w=400', 'L', 'White', 'May Collection', FALSE),
('Maxi Dress', 'Flowing maxi dress for beach or evening', 119.99, 12, 1, 'https://images.unsplash.com/photo-1515372039744-b8f02a3ae446?w=400', 'XL', 'Coral', 'May Collection', TRUE);

-- Insert sample orders
INSERT INTO orders (user_id, total_price, status, shipping_address, payment_method) VALUES
(1, 179.98, 'processing', '123 Fashion St, New York, 10001', 'Cash on Delivery'),
(2, 89.99, 'shipped', '456 Style Ave, Los Angeles, 90210', 'Cash on Delivery');

-- Insert sample order items
INSERT INTO order_items (order_id, product_id, quantity, price) VALUES
(1, 1, 1, 89.99),
(1, 4, 1, 79.99),
(2, 1, 1, 89.99);

-- Insert sample tracking data
INSERT INTO tracking (order_id, status, message) VALUES
(1, 'Order Placed', 'Your order has been successfully placed'),
(1, 'Processing', 'Your order is being prepared for shipment'),
(2, 'Order Placed', 'Your order has been successfully placed'),
(2, 'Shipped', 'Your order has been shipped and is on the way');

-- Insert sample wishlist items
INSERT INTO wishlist (user_id, product_id) VALUES
(1, 2),
(1, 6),
(2, 8),
(3, 1);