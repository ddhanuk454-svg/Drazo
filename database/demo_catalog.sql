USE drazoe_db;

INSERT IGNORE INTO users (full_name, email, password_hash, role, status)
VALUES ('DRAZOE Sample Store', 'catalog@drazoe.invalid', '!', 'seller', 'suspended');

INSERT IGNORE INTO seller_profiles (user_id, shop_name, shop_slug, description, status, commission_rate)
SELECT id, 'DRAZOE Sample Store', 'drazoe-sample-store',
       'Sample catalogue items for the DRAZOE storefront.', 'approved', 10.00
FROM users
WHERE email = 'catalog@drazoe.invalid';

INSERT IGNORE INTO products (
    seller_id, category_id, name, slug, description, sku, price, compare_at_price,
    stock_quantity, primary_image, status, sales_count, approved_at
)
SELECT
    seller.user_id,
    category.id,
    CASE category.slug
        WHEN 'home-living' THEN ELT(items.item_no,
            'Ceramic Bud Vase', 'Woven Cushion Cover', 'Soft Cotton Throw', 'Minimal Table Lamp',
            'Oak Photo Frame', 'Textured Storage Basket', 'Linen Table Runner', 'Sculpted Candle Holder',
            'Stoneware Planter', 'Cozy Floor Cushion', 'Cotton Bedspread', 'Modern Wall Clock')
        WHEN 'clothing' THEN ELT(items.item_no,
            'Everyday Cotton Kurta', 'Floral Print Dress', 'Relaxed Linen Shirt', 'Classic Straight Jeans',
            'Soft Knit Cardigan', 'Printed Cotton Saree', 'Everyday Polo Shirt', 'Wide-Leg Trousers',
            'Lightweight Denim Jacket', 'Printed Tunic Top', 'Festive Kurta Set', 'Cotton Night Suit')
        WHEN 'beauty-wellness' THEN ELT(items.item_no,
            'Hydrating Face Moisturizer', 'Gentle Foaming Cleanser', 'Vitamin C Face Serum', 'Nourishing Hair Oil',
            'Aloe Vera Body Lotion', 'Daily Sunscreen SPF 50', 'Rose Water Face Mist', 'Shea Butter Hand Cream',
            'Herbal Shampoo', 'Overnight Lip Mask', 'Calming Face Toner', 'Botanical Bath Salts')
        WHEN 'gifts' THEN ELT(items.item_no,
            'Scented Candle Gift Set', 'Handmade Greeting Card Set', 'Ceramic Mug Gift Box', 'Mini Desk Planter',
            'Artisan Chocolate Box', 'Soft Knit Gift Scarf', 'Keepsake Photo Frame', 'Wellness Gift Hamper',
            'Journal and Pen Set', 'Decorative Tea Light Set', 'Gift Pouch Set', 'Celebration Gift Bundle')
        WHEN 'kitchen-dining' THEN ELT(items.item_no,
            'Stainless Steel Water Bottle', 'Ceramic Dinner Plate Set', 'Wooden Serving Board', 'Airtight Storage Jar Set',
            'Cotton Kitchen Towel Pack', 'Nonstick Frying Pan', 'Insulated Lunch Box', 'Measuring Cup Set',
            'Glass Spice Jar Set', 'Bamboo Serving Spoons', 'Stoneware Coffee Mug', 'Stainless Steel Cutlery Set')
        WHEN 'books-paper' THEN ELT(items.item_no,
            'Daily Planner Notebook', 'Hardcover Journal', 'Watercolor Sketchbook', 'Motivational Reading Book',
            'Pocket Poetry Collection', 'Dotted Bullet Journal', 'Recycled Paper Notebook', 'Creative Writing Workbook',
            'Minimal Desk Calendar', 'Premium Gel Pen Set', 'Floral Bookmark Pack', 'Reading Notes Journal')
        WHEN 'plants-garden' THEN ELT(items.item_no,
            'Indoor Money Plant', 'Ceramic Table Planter', 'Succulent Starter Set', 'Low-Light Snake Plant',
            'Mini Herb Garden Kit', 'Terracotta Pot Duo', 'Hanging Pothos Plant', 'Garden Tool Starter Kit',
            'Self-Watering Planter', 'Monstera Deliciosa Plant', 'Organic Potting Mix', 'Botanical Seed Collection')
        WHEN 'accessories' THEN ELT(items.item_no,
            'Everyday Sling Bag', 'Minimal Pendant Necklace', 'Vegan Leather Card Holder', 'Gold-Tone Hoop Earrings',
            'Compact Travel Pouch', 'Everyday Analog Watch', 'Soft Cotton Scarf', 'Minimalist Sunglasses',
            'Canvas Tote Bag', 'Pearl Detail Bracelet', 'Adjustable Everyday Belt', 'Quilted Crossbody Bag')
    END,
    CONCAT(category.slug, '-sample-', LPAD(items.item_no, 2, '0')),
    CONCAT('A thoughtfully chosen sample find from DRAZOE. ', category.name, ' favourite number ', items.item_no, '.'),
    CONCAT('SAMPLE-', UPPER(REPLACE(category.slug, '-', '')), '-', LPAD(items.item_no, 2, '0')),
    items.price,
    ROUND(items.price * CASE MOD(items.item_no, 4)
        WHEN 0 THEN 1.20
        WHEN 1 THEN 1.30
        WHEN 2 THEN 1.40
        ELSE 1.50
    END, 2),
    24,
    CASE category.slug
        WHEN 'home-living' THEN CONCAT('https://images.unsplash.com/', ELT(MOD(items.item_no - 1, 4) + 1,
            'photo-1578500494198-246f612d3b3d', 'photo-1616486338812-3dadae4b4ace',
            'photo-1618221195710-dd6b41faaea6', 'photo-1600210492486-724fe5c67fb0'), '?auto=format&fit=crop&w=700&q=80')
        WHEN 'clothing' THEN CONCAT('https://images.unsplash.com/', ELT(MOD(items.item_no - 1, 4) + 1,
            'photo-1610030469983-98e550d6193c', 'photo-1596755094514-f87e34085b2c',
            'photo-1539109136881-3be0616acf4b', 'photo-1483985988355-763728e1935b'), '?auto=format&fit=crop&w=700&q=80')
        WHEN 'beauty-wellness' THEN CONCAT('https://images.unsplash.com/', ELT(MOD(items.item_no - 1, 4) + 1,
            'photo-1608248543803-ba4f8c70ae0b', 'photo-1571781926291-c477ebfd024b',
            'photo-1601049541289-9b1b7bbbfe19', 'photo-1611930022073-b7a4ba5fcccd'), '?auto=format&fit=crop&w=700&q=80')
        WHEN 'gifts' THEN CONCAT('https://images.unsplash.com/', ELT(MOD(items.item_no - 1, 4) + 1,
            'photo-1513883049090-d0b7439799bf', 'photo-1513475382585-d06e58bcb0e0',
            'photo-1549465220-1a8b9238cd48', 'photo-1513201099705-a9746e1e201f'), '?auto=format&fit=crop&w=700&q=80')
        WHEN 'kitchen-dining' THEN CONCAT('https://images.unsplash.com/', ELT(MOD(items.item_no - 1, 4) + 1,
            'photo-1556911220-bff31c812dba', 'photo-1556912172-45b7abe8b7e1',
            'photo-1490645935967-10de6ba17061', 'photo-1547592180-85f173990554'), '?auto=format&fit=crop&w=700&q=80')
        WHEN 'books-paper' THEN CONCAT('https://images.unsplash.com/', ELT(MOD(items.item_no - 1, 4) + 1,
            'photo-1544947950-fa07a98d237f', 'photo-1512820790803-83ca734da794',
            'photo-1519682337058-a94d519337bc', 'photo-1543002588-bfa74002ed7e'), '?auto=format&fit=crop&w=700&q=80')
        WHEN 'plants-garden' THEN CONCAT('https://images.unsplash.com/', ELT(MOD(items.item_no - 1, 4) + 1,
            'photo-1485955900006-10f4d324d411', 'photo-1501004318641-b39e6451bec6',
            'photo-1497250681960-ef046c08a56e', 'photo-1416879595882-3373a0480b5b'), '?auto=format&fit=crop&w=700&q=80')
        WHEN 'accessories' THEN CONCAT('https://images.unsplash.com/', ELT(MOD(items.item_no - 1, 4) + 1,
            'photo-1584917865442-de89df76afd3', 'photo-1611652022419-a9419f74343d',
            'photo-1542291026-7eec264c27ff', 'photo-1505740420928-5e560c06d30e'), '?auto=format&fit=crop&w=700&q=80')
    END,
    'approved',
    0,
    CURRENT_TIMESTAMP
FROM categories category
INNER JOIN users store ON store.email = 'catalog@drazoe.invalid'
INNER JOIN seller_profiles seller ON seller.user_id = store.id
CROSS JOIN (
    SELECT 1 AS item_no, 149.00 AS price
    UNION ALL SELECT 2, 199.00
    UNION ALL SELECT 3, 249.00
    UNION ALL SELECT 4, 299.00
    UNION ALL SELECT 5, 349.00
    UNION ALL SELECT 6, 399.00
    UNION ALL SELECT 7, 449.00
    UNION ALL SELECT 8, 499.00
    UNION ALL SELECT 9, 599.00
    UNION ALL SELECT 10, 699.00
    UNION ALL SELECT 11, 799.00
    UNION ALL SELECT 12, 999.00
) items
WHERE category.slug IN (
    'home-living', 'clothing', 'beauty-wellness', 'gifts',
    'kitchen-dining', 'books-paper', 'plants-garden', 'accessories'
);
