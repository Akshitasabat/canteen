-- Users table (customers, chefs, cashiers)
CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE,
    phone VARCHAR(20) UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL CHECK (role IN ('customer', 'chef', 'cashier')),
    status VARCHAR(20) DEFAULT 'pending' CHECK (status IN ('pending', 'approved', 'rejected')),
    is_present BOOLEAN DEFAULT FALSE,
    salary NUMERIC(10,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Menu items table
CREATE TABLE IF NOT EXISTS menu_items (
    id SERIAL PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    price NUMERIC(10,2) NOT NULL,
    category VARCHAR(50),
    is_available BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Orders table
CREATE TABLE IF NOT EXISTS orders (
    id SERIAL PRIMARY KEY,
    customer_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    cashier_id INT REFERENCES users(id) ON DELETE SET NULL,
    chef_id INT REFERENCES users(id) ON DELETE SET NULL,
    total_amount NUMERIC(10,2) DEFAULT 0.00,
    payment_status VARCHAR(20) DEFAULT 'unpaid' CHECK (payment_status IN ('unpaid', 'paid')),
    order_status VARCHAR(30) DEFAULT 'pending' CHECK (order_status IN ('pending', 'accepted', 'cooking', 'ready', 'delivered')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    paid_at TIMESTAMP,
    ready_at TIMESTAMP
);

-- Order items table
CREATE TABLE IF NOT EXISTS order_items (
    id SERIAL PRIMARY KEY,
    order_id INT NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    menu_item_id INT NOT NULL REFERENCES menu_items(id) ON DELETE CASCADE,
    quantity INT NOT NULL DEFAULT 1,
    unit_price NUMERIC(10,2) NOT NULL
);

-- Payments table (for earnings tracking)
CREATE TABLE IF NOT EXISTS payments (
    id SERIAL PRIMARY KEY,
    order_id INT NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    cashier_id INT REFERENCES users(id) ON DELETE SET NULL,
    amount NUMERIC(10,2) NOT NULL,
    paid_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- SAMPLE MENU DATA
-- ============================================================
INSERT INTO menu_items (name, description, price, category) VALUES
('Veg Thali', 'Dal, sabzi, rice, roti, salad', 60.00, 'Main Course'),
('Non-Veg Thali', 'Chicken curry, rice, roti, salad', 90.00, 'Main Course'),
('Paneer Butter Masala', 'Rich paneer curry with butter', 80.00, 'Main Course'),
('Chicken Biryani', 'Fragrant basmati rice with spiced chicken', 100.00, 'Main Course'),
('Veg Sandwich', 'Grilled sandwich with veggies', 30.00, 'Snacks'),
('Samosa (2 pcs)', 'Crispy fried pastry with spiced filling', 20.00, 'Snacks'),
('Masala Chai', 'Hot spiced tea', 15.00, 'Beverages'),
('Cold Coffee', 'Chilled coffee with milk', 40.00, 'Beverages'),
('Lassi', 'Sweet or salted yogurt drink', 30.00, 'Beverages'),
('Gulab Jamun (2 pcs)', 'Soft milk solid dumplings in sugar syrup', 25.00, 'Desserts');

-- ============================================================
-- USEFUL VIEWS
-- ============================================================

-- Daily earnings view
CREATE OR REPLACE VIEW daily_earnings AS
SELECT 
    DATE(paid_at) AS day,
    COUNT(*) AS total_orders,
    SUM(amount) AS total_amount
FROM payments
GROUP BY DATE(paid_at)
ORDER BY day DESC;

-- Monthly earnings view
CREATE OR REPLACE VIEW monthly_earnings AS
SELECT 
    TO_CHAR(paid_at, 'YYYY-MM') AS month,
    COUNT(*) AS total_orders,
    SUM(amount) AS total_amount
FROM payments
GROUP BY TO_CHAR(paid_at, 'YYYY-MM')
ORDER BY month DESC;

-- Yearly earnings view
CREATE OR REPLACE VIEW yearly_earnings AS
SELECT 
    EXTRACT(YEAR FROM paid_at)::INT AS year,
    COUNT(*) AS total_orders,
    SUM(amount) AS total_amount
FROM payments
GROUP BY EXTRACT(YEAR FROM paid_at)
ORDER BY year DESC;

-- ============================================================
-- DONE! Database is ready.
-- ============================================================
