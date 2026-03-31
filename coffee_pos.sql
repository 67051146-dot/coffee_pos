CREATE DATABASE IF NOT EXISTS coffee_pos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE coffee_pos;

CREATE TABLE Employee (Employee_id INT AUTO_INCREMENT PRIMARY KEY, Employee_name VARCHAR(100), Employee_username VARCHAR(50), Employee_password VARCHAR(255), Role ENUM('admin', 'user') DEFAULT 'user');
CREATE TABLE Customer (Customer_id INT AUTO_INCREMENT PRIMARY KEY, Customer_phone VARCHAR(15), Points INT DEFAULT 0);
CREATE TABLE Menu (Menu_id INT AUTO_INCREMENT PRIMARY KEY, Menu_name VARCHAR(100), Menu_price INT);
CREATE TABLE Ingredient (Ingredient_id INT AUTO_INCREMENT PRIMARY KEY, Ingredient_name VARCHAR(100), Minimum_level DECIMAL(10,2), Unit VARCHAR(20));
CREATE TABLE Recipe (Recipe_id INT AUTO_INCREMENT PRIMARY KEY, Menu_id INT, Ingredient_id INT, Amount_used DECIMAL(10,2));
CREATE TABLE Stock (Stock_id INT AUTO_INCREMENT PRIMARY KEY, Ingredient_id INT, Total_stock DECIMAL(10,2));
CREATE TABLE Orders (Order_id INT AUTO_INCREMENT PRIMARY KEY, Order_date DATE, Order_time TIME, Employee_id INT, Customer_id INT, Total_amount DECIMAL(10,2), Status ENUM('Pending', 'Completed', 'Cancelled') DEFAULT 'Pending');
CREATE TABLE OrderDetail (Orderdetail_id INT AUTO_INCREMENT PRIMARY KEY, Order_id INT, Menu_id INT, Quantity INT, Unit_price DECIMAL(10,2), Options VARCHAR(255));
CREATE TABLE Payment (Payment_id INT AUTO_INCREMENT PRIMARY KEY, Order_id INT, Payment_date DATE, Payment_type VARCHAR(50), Receive_amount DECIMAL(10,2), Change_amount DECIMAL(10,2));
CREATE TABLE StockLog (Log_id INT AUTO_INCREMENT PRIMARY KEY, Ingredient_id INT, Added_qty DECIMAL(10,2), Log_date DATETIME, Employee_id INT);

INSERT INTO Employee (Employee_name, Employee_username, Employee_password, Role) VALUES ('Admin Manager', 'admin', '1234', 'admin'), ('Staff POS', 'staff', '1234', 'user');
INSERT INTO Menu (Menu_name, Menu_price) VALUES ('Espresso', 50), ('Latte', 60);
INSERT INTO Ingredient (Ingredient_name, Minimum_level, Unit) VALUES ('เมล็ดกาแฟ', 500, 'กรัม'), ('นมสด', 1000, 'มล.');
INSERT INTO Recipe (Menu_id, Ingredient_id, Amount_used) VALUES (1, 1, 18), (2, 1, 18), (2, 2, 150);
INSERT INTO Stock (Ingredient_id, Total_stock) VALUES (1, 600), (2, 2000);