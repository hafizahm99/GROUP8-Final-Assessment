-- Seed data: 4 categories and 20 Sarawak craft products
INSERT INTO `categories` (`category_id`, `category_name`, `description`) VALUES
(1, 'Traditional Beadworks', 'Sarawak traditional beadwork and accessories.'),
(2, 'Traditional Textiles', 'Traditional woven textiles and textile products.'),
(3, 'Rattan-related Products', 'Traditional products made from woven rattan.'),
(4, 'Wood Carving', 'Decorative and cultural carved wooden products.');

INSERT INTO `products` (`product_id`, `category_id`, `product_name`, `description`, `price`, `stock`, `image_path`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'Marik Empang', 'Traditional beadwork accessory inspired by Sarawak cultural designs.', 85.00, 12, 'marik-empang.jpg', 1, '2026-11-25 12:35:11', '2026-11-25 12:35:11'),
(2, 1, 'Beaded Necklace', 'Decorative necklace featuring traditional bead patterns.', 65.00, 15, 'beaded-necklace.jpg', 1, '2026-11-25 12:35:11', '2026-11-25 12:35:11'),
(3, 1, 'Beaded Keychain', 'Decorative keychain featuring colourful beadwork.', 18.00, 30, 'beaded-keychain.jpg', 1, '2026-11-25 12:35:11', '2026-11-25 12:35:11'),
(4, 1, 'Traditional Beaded Bracelet', 'Bracelet featuring traditional-inspired bead patterns.', 25.00, 25, 'beaded-bracelet.jpg', 1, '2026-11-25 12:35:11', '2026-11-25 12:35:11'),
(5, 1, 'Beaded Anklet', 'Decorative anklet made with assorted beads.', 22.00, 18, 'beaded-anklet.jpg', 1, '2026-11-25 12:35:11', '2026-11-25 12:35:11'),
(6, 2, 'Pua Kumbu', 'Traditional Iban-inspired woven textile with cultural motifs.', 350.00, 5, 'pua-kumbu.jpg', 1, '2026-11-25 12:35:11', '2026-11-25 12:35:11'),
(7, 2, 'Songket', 'Traditional woven fabric with decorative patterns.', 280.00, 7, 'songket.jpg', 1, '2026-11-25 12:35:11', '2026-11-25 12:35:11'),
(8, 2, 'Traditional Woven Fabric', 'Decorative woven fabric for cultural and home use.', 120.00, 10, 'woven-fabric.jpg', 1, '2026-11-25 12:35:11', '2026-11-25 12:35:11'),
(9, 2, 'Pua Kumbu Table Runner', 'Table runner inspired by Pua Kumbu patterns.', 95.00, 8, 'pua-kumbu-runner.jpg', 1, '2026-11-25 12:35:11', '2026-11-25 12:35:11'),
(10, 2, 'Woven Table Mat', 'Decorative woven mat for table settings.', 35.00, 16, 'woven-table-mat.jpg', 1, '2026-11-25 12:35:11', '2026-11-25 12:35:11'),
(11, 3, 'Terendak (Hat/Cap)', 'Traditional conical-style woven hat.', 55.00, 10, 'terendak.jpg', 1, '2026-11-25 12:35:11', '2026-11-25 12:35:11'),
(12, 3, 'Juah/Tambok (Harvest Basket)', 'Traditional woven basket for carrying harvested items.', 90.00, 6, 'juah-tambok.jpg', 1, '2026-11-25 12:35:11', '2026-11-25 12:35:11'),
(13, 3, 'Kasah (Mat)', 'Traditional woven mat for household or cultural use.', 75.00, 9, 'kasah.jpg', 1, '2026-11-25 12:35:11', '2026-11-25 12:35:11'),
(14, 3, 'Lanji (Rice Basket)', 'Traditional basket associated with storing or carrying rice.', 80.00, 7, 'lanji.jpg', 1, '2026-11-25 12:35:11', '2026-11-25 12:35:11'),
(15, 3, 'Rattan Storage Basket', 'Woven rattan basket for storage and decoration.', 48.00, 14, 'rattan-storage-basket.jpg', 1, '2026-11-25 12:35:11', '2026-11-25 12:35:11'),
(16, 4, 'Terabai Shield (Decorative Replica)', 'Decorative replica inspired by the traditional Iban terabai shield; not for use as a weapon.', 180.00, 4, 'terabai-shield.jpg', 1, '2026-11-25 12:35:11', '2026-11-25 12:35:11'),
(17, 4, 'Wooden Cat Figurine', 'Small decorative cat figurine carved from wood.', 45.00, 12, 'wooden-cat.jpg', 1, '2026-11-25 12:35:11', '2026-11-25 12:35:11'),
(18, 4, 'Pela (Paddle)', 'Decorative wooden paddle inspired by traditional craft forms.', 110.00, 5, 'pela-paddle.jpg', 1, '2026-11-25 12:35:11', '2026-11-25 12:35:11'),
(19, 4, 'Traditional Wooden Mask', 'Decorative wooden mask inspired by traditional motifs.', 150.00, 6, 'wooden-mask.jpg', 1, '2026-11-25 12:35:11', '2026-11-25 12:35:11'),
(20, 4, 'Miniature Hornbill Carving', 'Small decorative hornbill carving made from wood.', 95.00, 8, 'hornbill-carving.jpg', 1, '2026-11-25 12:35:11', '2026-11-25 12:35:11');
