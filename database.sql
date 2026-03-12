-- Database schema for CONSULTANCY website authentication

CREATE DATABASE IF NOT EXISTS consultancy_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE consultancy_db;

-- Users table
CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

