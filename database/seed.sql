-- Representative seed data for the Full E-Commerce Website.
-- Demo login password for all seeded users: password

USE ecommerce_db;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE order_items;
TRUNCATE TABLE orders;
TRUNCATE TABLE cart_items;
TRUNCATE TABLE contacts;
TRUNCATE TABLE products;
TRUNCATE TABLE categories;
TRUNCATE TABLE users;
SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO users (user_id, full_name, email, password, phone, address, role) VALUES
  (1, 'Store Admin', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+1-555-0100', '100 Admin Way, Demo City', 'admin'),
  (2, 'Demo Customer', 'customer@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+1-555-0101', '42 Customer Street, Demo City', 'customer'),
  (3, 'Sample Buyer', 'buyer@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+1-555-0102', '77 Market Road, Demo City', 'customer');

INSERT INTO categories (category_id, name, description) VALUES
  (1, 'Electronics', 'Everyday technology and desk gear.'),
  (2, 'Apparel', 'Comfortable clothing and wearable essentials.'),
  (3, 'Home', 'Useful items for kitchen, desk, and living spaces.'),
  (4, 'Accessories', 'Bags, notebooks, and small daily carry products.');

INSERT INTO products (product_id, name, description, price, stock_quantity, image_url, category_id) VALUES
  (1, 'Wireless Headphones', 'Bluetooth headphones with long battery life and soft ear pads.', 89.99, 15, 'assets/img/headphones.svg', 1),
  (2, 'Mechanical Keyboard', 'Compact mechanical keyboard with tactile switches.', 129.99, 8, 'assets/img/placeholder.svg', 1),
  (3, 'Cotton T-Shirt', 'Breathable cotton T-shirt in a classic fit.', 19.99, 30, 'assets/img/hoodie.svg', 2),
  (4, 'Ceramic Mug', 'Dishwasher-safe ceramic mug for coffee or tea.', 12.50, 40, 'assets/img/mugs.svg', 3),
  (5, 'Travel Backpack', 'Water-resistant backpack with laptop sleeve and organizer pockets.', 59.00, 12, 'assets/img/backpack.svg', 4),
  (6, 'Desk Lamp', 'Adjustable LED desk lamp. Currently out of stock.', 34.95, 0, 'assets/img/lamp.svg', 3),
  (7, 'Smart Watch', 'Fitness tracking smart watch with notification support.', 149.99, 5, 'assets/img/watch.svg', 1),
  (8, 'Notebook Set', 'Set of three ruled notebooks for planning and notes.', 8.99, 60, 'assets/img/placeholder.svg', 4);

INSERT INTO cart_items (user_id, product_id, quantity) VALUES
  (2, 2, 1),
  (3, 3, 2);

INSERT INTO orders (order_id, user_id, total_amount, status, shipping_address) VALUES
  (1, 2, 114.99, 'paid', '42 Customer Street, Demo City');

INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES
  (1, 1, 1, 89.99),
  (1, 4, 2, 12.50);

INSERT INTO contacts (name, email, subject, message, is_read) VALUES
  ('Alex Shopper', 'alex@example.com', 'Inquiry', 'Do you expect the desk lamp to be restocked soon?', 0),
  ('Jamie Visitor', 'jamie@example.com', 'Suggestion', 'Please add more color options for apparel.', 0),
  ('Taylor Customer', 'taylor@example.com', 'Complaint', 'My order confirmation email did not arrive.', 1);
