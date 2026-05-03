CREATE DATABASE IF NOT EXISTS taguig_asset_system;
USE taguig_asset_system;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
);

CREATE TABLE IF NOT EXISTS documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Demo account:
-- Username: admin
-- Password: admin123
INSERT INTO users (username, password)
VALUES (
    'admin',
    '$2y$12$Yy8Cra5YoBn92gByPn/ArudULxr15K3sOlu.lDAvvES9q5bPJ69Am'
)
ON DUPLICATE KEY UPDATE username = username;

-- Sample protected document
-- Change this path depending on your actual file location.
INSERT INTO documents (file_name, file_path)
VALUES (
    'Sample Policy Document',
    'C:/xampp/protected_docs/sample_policy.pdf'
);