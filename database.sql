-- databae name ni sya
CREATE DATABASE IF NOT EXISTS crud_db;
USE crud_db;

-- database employee table ni
CREATE TABLE IF NOT EXISTS employees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    emp_code VARCHAR(50),
    salary VARCHAR(50),
    city VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
