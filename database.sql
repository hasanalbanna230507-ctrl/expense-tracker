CREATE DATABASE expense_tracker;
USE expense_tracker;

CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    date DATE NOT NULL,
    description TEXT NOT NULL,
    category VARCHAR(50) NOT NULL,
    type ENUM('income', 'expense') NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE badges (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    icon VARCHAR(10) NOT NULL,
    condition_type VARCHAR(20) NOT NULL,
    condition_value INT NOT NULL
);

-- Insert sample badges
INSERT INTO badges (name, icon, condition_type, condition_value) VALUES
('Beginner Saver', '🥉', 'total_transactions', 5),
('Smart Spender', '🥈', 'total_transactions', 20),
('Master Saver', '🥇', 'total_transactions', 50),
('Frugal Hero', '💰', 'max_saving', 1000000);