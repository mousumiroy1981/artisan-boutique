-- 1. Profiles (Customers & Admins)
CREATE TABLE IF NOT EXISTS profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(180) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) DEFAULT 'customer',
    phone VARCHAR(40),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Categories
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    image_url TEXT,
    description TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Products (Includes original_price, rating, and reviews_count)
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NULL,
    name VARCHAR(180) NOT NULL,
    slug VARCHAR(180) UNIQUE NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    original_price DECIMAL(10, 2) NULL,
    rating DECIMAL(2, 1) DEFAULT 4.8,
    reviews_count INT DEFAULT 24,
    stock INT DEFAULT 15,
    image_url TEXT,
    is_featured TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Wishlists
CREATE TABLE IF NOT EXISTS wishlists (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_wishlist (user_id, product_id),
    FOREIGN KEY (user_id) REFERENCES profiles(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Orders
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    customer_name VARCHAR(120) NOT NULL,
    customer_email VARCHAR(180) NOT NULL,
    shipping_address TEXT NOT NULL,
    coupon_code VARCHAR(40) NULL,
    coupon_percent DECIMAL(5, 2) NULL, -- % off the order was placed with
    discount_amount DECIMAL(10, 2) DEFAULT 0.00,
    total_amount DECIMAL(10, 2) NOT NULL,
    status VARCHAR(40) DEFAULT 'Confirmed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES profiles(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Order Items
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NULL,
    product_name VARCHAR(180) NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10, 2) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Active', -- 'Active' or 'Cancelled'
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Chatbot FAQ
CREATE TABLE IF NOT EXISTS chatbot_faq (
    id INT AUTO_INCREMENT PRIMARY KEY,
    keyword VARCHAR(100) NOT NULL,
    question TEXT NOT NULL,
    answer TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample Categories matching the 7-card category row
INSERT IGNORE INTO categories (id, name, slug, image_url, description) VALUES
(1, 'Handmade Décor', 'handmade-decor', 'https://images.unsplash.com/photo-1610701596007-11502861dcfa?auto=format&fit=crop&w=400&q=80', 'Terracotta vases, resin lamps, and sculptural ceramics.'),
(2, 'Paintings', 'paintings', 'https://images.unsplash.com/photo-1513364776144-60967b0f800f?auto=format&fit=crop&w=400&q=80', 'Original hand-painted canvases and botanical watercolors.'),
(3, 'DIY Kits', 'diy-kits', 'https://images.unsplash.com/photo-1452860606245-08befc0ff44b?auto=format&fit=crop&w=400&q=80', 'All-in-one embroidery, pottery, and macramé starter kits.'),
(4, 'Handmade Gifts', 'handmade-gifts', 'https://images.unsplash.com/photo-1559454403-b8fb88521f11?auto=format&fit=crop&w=400&q=80', 'Amigurumi crochet toys and personalized keepsakes.'),
(5, 'Jewellery', 'jewellery', 'https://images.unsplash.com/photo-1535632066927-ab7c9ab60908?auto=format&fit=crop&w=400&q=80', 'Hand-beaded brass, clay, and pearl statement pieces.'),
(6, 'Home Décor', 'home-decor', 'https://images.unsplash.com/photo-1522771739844-6a9f6d5f14af?auto=format&fit=crop&w=400&q=80', 'Woven macramé wall hangings, cushions, and soy candles.'),
(7, 'Stationery', 'stationery', 'https://images.unsplash.com/photo-1513542789411-b6a5d4f31634?auto=format&fit=crop&w=400&q=80', 'Hand-bound cotton paper journals and botanical cards.');

-- Sample Products matching the Featured Products grid
INSERT IGNORE INTO products (category_id, name, slug, description, price, original_price, rating, reviews_count, stock, image_url, is_featured) VALUES
(1, 'Resin Flower Lamp', 'resin-flower-lamp', 'Crystal-clear botanical resin night lamp embedded with real pressed wildflowers on a warm wooden LED base.', 1299.00, 1699.00, 4.8, 120, 14, 'https://images.unsplash.com/photo-1513519245088-0e12902e5a38?auto=format&fit=crop&w=800&q=80', 1),
(4, 'Crochet Teddy Bear', 'crochet-teddy-bear', 'Hand-knitted organic cotton amigurumi teddy bear with stitched safety eyes and soft hypoallergenic stuffing.', 699.00, 899.00, 4.9, 98, 22, 'https://images.unsplash.com/photo-1559454403-b8fb88521f11?auto=format&fit=crop&w=800&q=80', 1),
(1, 'Hand Painted Mug', 'hand-painted-mug', 'Wheel-thrown stoneware mug hand-painted with wildflower botanicals and sealed with a food-safe gloss glaze.', 499.00, 699.00, 4.7, 76, 30, 'https://images.unsplash.com/photo-1514228742587-6b1558fcca3d?auto=format&fit=crop&w=800&q=80', 1),
(6, 'Macramé Wall Hanging', 'macrame-wall-hanging', 'Intricately hand-knotted 100% unbleached cotton cord wall tapestry suspended from natural driftwood.', 899.00, 1199.00, 4.8, 62, 11, 'https://images.unsplash.com/photo-1522771739844-6a9f6d5f14af?auto=format&fit=crop&w=800&q=80', 1),
(3, 'Botanical Embroidery DIY Kit', 'botanical-embroidery-kit', 'Complete beginner-friendly craft kit with bamboo hoop, pre-printed linen, DMC threads, and illustrated guide.', 549.00, 749.00, 4.9, 84, 25, 'https://images.unsplash.com/photo-1452860606245-08befc0ff44b?auto=format&fit=crop&w=800&q=80', 0),
(5, 'Pressed Flower Brass Pendant', 'pressed-flower-pendant', 'Delicate botanical fern preserved in resin inside an antique gold-plated brass bezel with an 18-inch chain.', 449.00, 599.00, 4.6, 51, 18, 'https://images.unsplash.com/photo-1535632066927-ab7c9ab60908?auto=format&fit=crop&w=800&q=80', 0);

-- Sample Chatbot FAQs
INSERT INTO chatbot_faq (keyword, question, answer) VALUES
('offer', 'Are there any current discount codes?', 'Yes! Use promo code ART10 at checkout for 10% OFF your order, plus enjoy Free Shipping on orders above ₹999.'),
('shipping', 'How long does shipping take?', 'We offer Free Shipping on all orders above ₹999. Standard delivery takes 3–5 business days across India.'),
('track', 'How can I track my order?', 'Log into your Account page or click Track Order in the top bar to view live status updates for your order.'),
('return', 'What is your return policy?', 'Unused handmade items in original packaging can be returned or exchanged within 15 days of delivery.');
