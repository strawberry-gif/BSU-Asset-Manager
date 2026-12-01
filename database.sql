SET FOREIGN_KEY_CHECKS = 0;

DROP DATABASE IF EXISTS asset_manager;
CREATE DATABASE asset_manager;
USE asset_manager;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'staff') DEFAULT 'staff',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL
);

CREATE TABLE assets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    equipment_id VARCHAR(50) UNIQUE NOT NULL,
    resource_name VARCHAR(100) NOT NULL,
    assigned_to VARCHAR(100) DEFAULT NULL,
    category_id INT,
    status ENUM('Available', 'Reserved', 'In-Use', 'Under Maintenance') DEFAULT 'Available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

CREATE TABLE requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    asset_id INT NOT NULL,
    requester_id INT NOT NULL,
    request_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    expected_return_date DATE NOT NULL,
    purpose TEXT,
    status ENUM('pending', 'approved', 'rejected', 'completed', 'cancelled') DEFAULT 'pending',
    admin_notes TEXT,
    approved_by INT NULL,
    approved_at DATETIME NULL,
    FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE CASCADE,
    FOREIGN KEY (requester_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE borrowings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL,
    asset_id INT NOT NULL,
    borrower_id INT NOT NULL,
    borrowed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    expected_return_date DATE NOT NULL,
    staff_return_date DATETIME NULL,
    actual_return_date DATETIME NULL,
    status ENUM('reserved', 'borrowed', 'pending_return', 'returned') DEFAULT 'reserved',
    returned_to_admin DATETIME NULL,
    overdue_notified TINYINT(1) DEFAULT 0,
    FOREIGN KEY (request_id) REFERENCES requests(id) ON DELETE CASCADE,
    FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE CASCADE,
    FOREIGN KEY (borrower_id) REFERENCES users(id) ON DELETE CASCADE
);


CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    asset_id INT NOT NULL,
    user_id INT NOT NULL,
    request_id INT NULL,
    action VARCHAR(50) NOT NULL,
    status_from VARCHAR(50),
    status_to VARCHAR(50),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (request_id) REFERENCES requests(id) ON DELETE SET NULL
);

CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    borrowing_id INT NOT NULL,
    message TEXT NOT NULL,
    type VARCHAR(50) DEFAULT 'overdue',
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (borrowing_id) REFERENCES borrowings(id) ON DELETE CASCADE
);


INSERT INTO categories (name) VALUES
('IT Equipment'),
('Laboratory'),
('Classroom'),
('Audio-Visual'),
('Furniture');


INSERT INTO users (email, password, full_name, role) VALUES
('cj@bsu.edu.ph', '$2y$10$Leb2ckB94rYUHpdv.C2I0emmvEdfRShQjrBmp142j9suvU4pYbHvq', 'Cj', 'admin'),
('yancie@bsu.edu.ph', '$2y$10$pNuMr4Sj7bPdI8IqQEFEc.F5EDV17nvean3eQ7sWRWt7D1ZqeWoGS', 'Yancie', 'staff'),
('myles@bsu.edu.ph', '$2y$10$pNuMr4Sj7bPdI8IqQEFEc.F5EDV17nvean3eQ7sWRWt7D1ZqeWoGS', 'Myles', 'staff'),
('karylle@bsu.edu.ph', '$2y$10$pNuMr4Sj7bPdI8IqQEFEc.F5EDV17nvean3eQ7sWRWt7D1ZqeWoGS', 'Karylle', 'staff');


INSERT INTO assets (equipment_id, resource_name, category_id, status) VALUES
('LAP-001', 'Dell Laptop Inspiron 15', 1, 'Available'),
('LAP-002', 'HP Pavilion Laptop', 1, 'Available'),
('PRO-001', 'Epson Projector EB-X41', 2, 'Available'),
('PRO-002', 'BenQ Projector MX611', 2, 'Available'),
('MIC-001', 'Microscope Binocular', 2, 'Available'),
('EXT-001', 'Extension Cord 5m', 3, 'Available'),
('EXT-002', 'Extension Cord 10m', 3, 'Available'),
('TV-001', 'Samsung Smart TV 55"', 4, 'Available'),
('TV-002', 'LG Smart TV 65"', 4, 'Under Maintenance'),
('SPK-001', 'JBL Bluetooth Speaker', 4, 'Available'),
('CHR-001', 'Office Chair Ergonomic', 5, 'Available'),
('DES-001', 'Computer Desk', 5, 'Available');

SET FOREIGN_KEY_CHECKS = 1;