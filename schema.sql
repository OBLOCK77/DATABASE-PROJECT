-- Real Estate Website Database Schema
-- Created for PHP-based real estate management system

-- Create the database
CREATE DATABASE IF NOT EXISTS real_estate;
USE real_estate;

-- Users table for authentication and user management
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    phone VARCHAR(20),
    role ENUM('admin', 'agent', 'buyer') DEFAULT 'buyer',
    profile_image VARCHAR(255),
    bio TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    email_verified BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_active (is_active)
);

-- Property types table
CREATE TABLE property_types (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    icon VARCHAR(100),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Property status table
CREATE TABLE property_status (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    description TEXT,
    color VARCHAR(7) DEFAULT '#000000',
    is_active BOOLEAN DEFAULT TRUE
);

-- Properties table for property listings
CREATE TABLE properties (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    short_description VARCHAR(500),
    price DECIMAL(12,2) NOT NULL,
    original_price DECIMAL(12,2),
    property_type_id INT NOT NULL,
    status_id INT NOT NULL,
    agent_id INT NOT NULL,
    address VARCHAR(255) NOT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100) NOT NULL,
    zip_code VARCHAR(20) NOT NULL,
    country VARCHAR(100) DEFAULT 'USA',
    latitude DECIMAL(10,8),
    longitude DECIMAL(11,8),
    bedrooms INT,
    bathrooms DECIMAL(3,1),
    square_feet INT,
    lot_size DECIMAL(10,2),
    year_built INT,
    garage_spaces INT,
    parking_spaces INT,
    is_featured BOOLEAN DEFAULT FALSE,
    is_sold BOOLEAN DEFAULT FALSE,
    sold_date DATE,
    sold_price DECIMAL(12,2),
    views_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (property_type_id) REFERENCES property_types(id),
    FOREIGN KEY (status_id) REFERENCES property_status(id),
    FOREIGN KEY (agent_id) REFERENCES users(id),
    INDEX idx_price (price),
    INDEX idx_location (city, state),
    INDEX idx_type (property_type_id),
    INDEX idx_status (status_id),
    INDEX idx_featured (is_featured),
    INDEX idx_agent (agent_id),
    INDEX idx_created (created_at)
);

-- Property images table
CREATE TABLE property_images (
    id INT PRIMARY KEY AUTO_INCREMENT,
    property_id INT NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    image_name VARCHAR(255) NOT NULL,
    is_main BOOLEAN DEFAULT FALSE,
    alt_text VARCHAR(255),
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
    INDEX idx_property (property_id),
    INDEX idx_main (is_main),
    INDEX idx_order (sort_order)
);

-- Property amenities table
CREATE TABLE amenities (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    category VARCHAR(50),
    icon VARCHAR(100),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Property-amenity relationship table
CREATE TABLE property_amenities (
    id INT PRIMARY KEY AUTO_INCREMENT,
    property_id INT NOT NULL,
    amenity_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
    FOREIGN KEY (amenity_id) REFERENCES amenities(id),
    UNIQUE KEY unique_property_amenity (property_id, amenity_id)
);

-- Favorites table for users to save properties
CREATE TABLE favorites (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    property_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_property (user_id, property_id),
    INDEX idx_user (user_id),
    INDEX idx_property (property_id)
);

-- Property inquiries table
CREATE TABLE inquiries (
    id INT PRIMARY KEY AUTO_INCREMENT,
    property_id INT NOT NULL,
    user_id INT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    message TEXT NOT NULL,
    status ENUM('new', 'read', 'replied', 'closed') DEFAULT 'new',
    agent_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (agent_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_property (property_id),
    INDEX idx_user (user_id),
    INDEX idx_status (status),
    INDEX idx_created (created_at)
);

-- Contact form submissions table
CREATE TABLE contact_submissions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    subject VARCHAR(200),
    message TEXT NOT NULL,
    status ENUM('new', 'read', 'replied', 'closed') DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_created (created_at)
);

-- Property views tracking table
CREATE TABLE property_views (
    id INT PRIMARY KEY AUTO_INCREMENT,
    property_id INT NOT NULL,
    user_id INT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    viewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_property (property_id),
    INDEX idx_user (user_id),
    INDEX idx_viewed (viewed_at)
);

-- Insert default property types
INSERT INTO property_types (name, description, icon) VALUES
('House', 'Single-family residential homes', 'fa-home'),
('Apartment', 'Multi-unit residential buildings', 'fa-building'),
('Condo', 'Condominium units', 'fa-building'),
('Townhouse', 'Attached residential units', 'fa-home'),
('Land', 'Vacant land for development', 'fa-map'),
('Commercial', 'Commercial properties', 'fa-store'),
('Industrial', 'Industrial properties', 'fa-industry'),
('Rental', 'Properties available for rent', 'fa-key');

-- Insert default property statuses
INSERT INTO property_status (name, description, color) VALUES
('For Sale', 'Property is available for purchase', '#28a745'),
('For Rent', 'Property is available for rent', '#007bff'),
('Under Contract', 'Property is under contract', '#ffc107'),
('Sold', 'Property has been sold', '#dc3545'),
('Rented', 'Property has been rented', '#6c757d'),
('Coming Soon', 'Property will be available soon', '#17a2b8');

-- Insert default amenities
INSERT INTO amenities (name, category, icon) VALUES
-- Interior Features
('Air Conditioning', 'Interior', 'fa-snowflake'),
('Heating', 'Interior', 'fa-fire'),
('Fireplace', 'Interior', 'fa-fire'),
('Hardwood Floors', 'Interior', 'fa-square'),
('Carpet', 'Interior', 'fa-square'),
('Walk-in Closet', 'Interior', 'fa-door-open'),
('Built-in Shelves', 'Interior', 'fa-book'),
('Ceiling Fans', 'Interior', 'fa-fan'),

-- Kitchen Features
('Granite Countertops', 'Kitchen', 'fa-utensils'),
('Stainless Steel Appliances', 'Kitchen', 'fa-utensils'),
('Island', 'Kitchen', 'fa-utensils'),
('Pantry', 'Kitchen', 'fa-utensils'),
('Breakfast Nook', 'Kitchen', 'fa-utensils'),

-- Bathroom Features
('Double Vanity', 'Bathroom', 'fa-bath'),
('Garden Tub', 'Bathroom', 'fa-bath'),
('Walk-in Shower', 'Bathroom', 'fa-bath'),
('His & Hers Sinks', 'Bathroom', 'fa-bath'),

-- Exterior Features
('Garage', 'Exterior', 'fa-warehouse'),
('Deck', 'Exterior', 'fa-tree'),
('Patio', 'Exterior', 'fa-tree'),
('Pool', 'Exterior', 'fa-swimming-pool'),
('Garden', 'Exterior', 'fa-seedling'),
('Fence', 'Exterior', 'fa-border-all'),
('Shed', 'Exterior', 'fa-warehouse'),

-- Community Features
('Gym', 'Community', 'fa-dumbbell'),
('Pool', 'Community', 'fa-swimming-pool'),
('Tennis Court', 'Community', 'fa-table-tennis'),
('Playground', 'Community', 'fa-child'),
('Walking Trails', 'Community', 'fa-hiking'),
('Security System', 'Community', 'fa-shield-alt');

-- Insert default admin user with proper password hash for "password"
INSERT INTO users (username, email, password_hash, name, first_name, last_name, role, is_active, email_verified) VALUES
('admin', 'admin@realestate.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin User', 'Admin', 'User', 'admin', TRUE, TRUE);

-- Insert sample agent user with proper password hash for "password"
INSERT INTO users (username, email, password_hash, name, first_name, last_name, role, is_active, email_verified, bio) VALUES
('john_agent', 'john@realestate.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Smith', 'John', 'Smith', 'agent', TRUE, TRUE, 'Experienced real estate agent with 10+ years in the industry.');

-- Insert sample buyer user with proper password hash for "password"
INSERT INTO users (username, email, password_hash, name, first_name, last_name, role, is_active, email_verified) VALUES
('mike_buyer', 'mike@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Mike Johnson', 'Mike', 'Johnson', 'buyer', TRUE, TRUE);

-- Insert sample properties
INSERT INTO properties (title, description, short_description, price, property_type_id, status_id, agent_id, address, city, state, zip_code, bedrooms, bathrooms, square_feet, year_built, is_featured) VALUES
('Beautiful Family Home in Suburban Paradise', 'This stunning 4-bedroom home offers modern amenities, spacious rooms, and a beautiful backyard perfect for family gatherings. Located in a quiet neighborhood with excellent schools nearby.', 'Modern 4-bedroom home with great amenities', 450000.00, 1, 1, 2, '123 Main Street', 'Springfield', 'IL', '62701', 4, 2.5, 2200, 2018, TRUE),
('Downtown Luxury Apartment', 'Experience urban living at its finest in this modern 2-bedroom apartment. Features include floor-to-ceiling windows, stainless steel appliances, and access to building amenities.', 'Luxury 2-bedroom apartment in city center', 2800.00, 2, 2, 2, '456 Oak Avenue', 'Springfield', 'IL', '62701', 2, 2.0, 1200, 2020, TRUE),
('Investment Property - Multi-Family', 'Great investment opportunity! This 6-unit building generates steady rental income and is located in a growing area with high demand.', '6-unit investment property with great ROI', 750000.00, 2, 1, 2, '789 Pine Street', 'Springfield', 'IL', '62701', 12, 6.0, 4800, 2015, FALSE);

-- Insert sample property images
INSERT INTO property_images (property_id, image_path, image_name, is_main, alt_text, sort_order) VALUES
(1, 'uploads/properties/1/main.jpg', 'main.jpg', TRUE, 'Beautiful Family Home Exterior', 1),
(1, 'uploads/properties/1/kitchen.jpg', 'kitchen.jpg', FALSE, 'Modern Kitchen', 2),
(1, 'uploads/properties/1/living.jpg', 'living.jpg', FALSE, 'Spacious Living Room', 3),
(2, 'uploads/properties/2/main.jpg', 'main.jpg', TRUE, 'Downtown Apartment Building', 1),
(2, 'uploads/properties/2/interior.jpg', 'interior.jpg', FALSE, 'Apartment Interior', 2),
(3, 'uploads/properties/3/main.jpg', 'main.jpg', TRUE, 'Multi-Family Building', 1);

-- Insert sample property amenities
INSERT INTO property_amenities (property_id, amenity_id) VALUES
(1, 1), (1, 2), (1, 3), (1, 4), (1, 9), (1, 10), (1, 15), (1, 16), (1, 17),
(2, 1), (2, 2), (2, 9), (2, 10), (2, 11), (2, 12),
(3, 1), (3, 2), (3, 9), (3, 15), (3, 16);

-- Insert sample favorites
INSERT INTO favorites (user_id, property_id) VALUES
(3, 1),
(3, 2);

-- Insert sample inquiries
INSERT INTO inquiries (property_id, user_id, name, email, phone, message, status) VALUES
(1, 3, 'Mike Johnson', 'mike@example.com', '555-0123', 'I am very interested in this property. Can you provide more details about the neighborhood and schools?', 'new'),
(2, NULL, 'Sarah Wilson', 'sarah@example.com', '555-0456', 'I would like to schedule a viewing of this apartment. What times are available?', 'new');

-- Insert sample contact submissions
INSERT INTO contact_submissions (name, email, phone, subject, message, status) VALUES
('David Brown', 'david@example.com', '555-0789', 'General Inquiry', 'I am looking for properties in the Springfield area. Can you help me?', 'new'),
('Lisa Davis', 'lisa@example.com', '555-0124', 'Property Valuation', 'I would like to get an estimate for my property value. How can I proceed?', 'new');

-- Create views for common queries
CREATE VIEW featured_properties_view AS
SELECT 
    p.*,
    pt.name as property_type,
    ps.name as status_name,
    ps.color as status_color,
    u.first_name as agent_first_name,
    u.last_name as agent_last_name,
    u.email as agent_email,
    u.phone as agent_phone,
    (SELECT image_path FROM property_images WHERE property_id = p.id AND is_main = TRUE LIMIT 1) as main_image
FROM properties p
JOIN property_types pt ON p.property_type_id = pt.id
JOIN property_status ps ON p.status_id = ps.id
JOIN users u ON p.agent_id = u.id
WHERE p.is_featured = TRUE AND p.is_active = TRUE
ORDER BY p.created_at DESC;

CREATE VIEW property_stats AS
SELECT 
    p.id,
    p.title,
    p.views_count,
    COUNT(pv.id) as total_views,
    COUNT(f.id) as favorites_count,
    COUNT(i.id) as inquiries_count
FROM properties p
LEFT JOIN property_views pv ON p.id = pv.property_id
LEFT JOIN favorites f ON p.id = f.property_id
LEFT JOIN inquiries i ON p.id = i.property_id
GROUP BY p.id;

-- Create indexes for better performance
CREATE INDEX idx_properties_location ON properties(city, state, zip_code);
CREATE INDEX idx_properties_price_range ON properties(price, bedrooms, bathrooms);
CREATE INDEX idx_properties_search ON properties(title, description, address);
CREATE INDEX idx_users_search ON users(first_name, last_name, email);
CREATE INDEX idx_inquiries_date ON inquiries(created_at, status);
CREATE INDEX idx_favorites_date ON favorites(created_at);

-- Grant permissions (adjust as needed for your setup)
-- GRANT ALL PRIVILEGES ON real_estate.* TO 'root'@'localhost';
-- FLUSH PRIVILEGES;

-- Show created tables
SHOW TABLES;

-- Show sample data
SELECT 'Users' as table_name, COUNT(*) as count FROM users
UNION ALL
SELECT 'Properties', COUNT(*) FROM properties
UNION ALL
SELECT 'Property Images', COUNT(*) FROM property_images
UNION ALL
SELECT 'Amenities', COUNT(*) FROM amenities
UNION ALL
SELECT 'Property Amenities', COUNT(*) FROM property_amenities
UNION ALL
SELECT 'Favorites', COUNT(*) FROM favorites
UNION ALL
SELECT 'Inquiries', COUNT(*) FROM inquiries
UNION ALL
SELECT 'Contact Submissions', COUNT(*) FROM contact_submissions;
