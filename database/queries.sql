-- Reference copy of the demo queries (run one at a time in phpMyAdmin > SQL tab; screenshot each result)

-- 1. JOIN + filtering + sorting + pagination (page 1, 8 per page)
SELECT p.product_id, p.product_name, c.category_name, p.price
FROM products p JOIN categories c ON c.category_id = p.category_id
WHERE p.is_active = 1 AND p.stock > 0 AND p.product_name LIKE '%Pua%' AND p.price BETWEEN 50 AND 500
ORDER BY p.price ASC
LIMIT 8 OFFSET 0;

-- 2. Aggregate functions + GROUP BY
SELECT c.category_name, COUNT(*) AS products, SUM(p.stock) AS total_stock, AVG(p.price) AS avg_price
FROM categories c JOIN products p ON p.category_id = c.category_id
GROUP BY c.category_id, c.category_name;

-- 3. Calculated values (stock value per category)
SELECT c.category_name, SUM(p.price * p.stock) AS stock_value,
       ROUND(SUM(p.price * p.stock) / NULLIF(SUM(p.stock), 0), 2) AS avg_price_per_unit
FROM categories c JOIN products p ON p.category_id = c.category_id
WHERE p.is_active = 1
GROUP BY c.category_id, c.category_name
HAVING SUM(p.stock) > 0
ORDER BY stock_value DESC;

-- 4. Many-to-many: which products have been ordered (orders <-> products via order_items)
SELECT p.product_name, SUM(oi.quantity) AS units_sold, SUM(oi.line_total) AS revenue
FROM order_items oi JOIN products p ON p.product_id = oi.product_id
GROUP BY p.product_id, p.product_name
ORDER BY revenue DESC;
