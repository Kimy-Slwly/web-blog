-- ============================================================================
-- Explore More — Malaysian Travel, Hidden Gems & Food-Hunting Blog
-- BIT21503 Web Development Project Database Schema & Seed Data
-- Engine: InnoDB | Charset: utf8mb4 | Collation: utf8mb4_unicode_ci
-- ============================================================================
-- Seeded Test Login Credentials (bcrypt password_hash compatible):
--   Admin  : admin@exploremore.my   / Admin123!
--   Writer : aisyah@exploremore.my  / Writer123!
--   Writer : daniel@exploremore.my  / Writer123!
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `explore_more_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `explore_more_db`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `saved_trips`;
DROP TABLE IF EXISTS `comments`;
DROP TABLE IF EXISTS `posts`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. Users Table
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `user_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(80) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `bio` TEXT NULL,
  `avatar_path` VARCHAR(255) NOT NULL DEFAULT 'assets/images/default-avatar.svg',
  `role` ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uniq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Categories Table (Food / Travel Taxonomy)
-- ----------------------------------------------------------------------------
CREATE TABLE `categories` (
  `category_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `slug` VARCHAR(90) NOT NULL,
  `description` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `uniq_categories_name` (`name`),
  UNIQUE KEY `uniq_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Posts Table (Travelogues, Food Trails & Coordinates for Weather API)
-- ----------------------------------------------------------------------------
CREATE TABLE `posts` (
  `post_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `location_name` VARCHAR(150) NOT NULL,
  `state` VARCHAR(60) NOT NULL,
  `latitude` DECIMAL(9,6) NOT NULL,
  `longitude` DECIMAL(9,6) NOT NULL,
  `est_budget` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `duration_days` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `content` LONGTEXT NOT NULL,
  `cover_image` VARCHAR(255) NOT NULL DEFAULT 'assets/images/placeholder-cover.svg',
  `views` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`post_id`),
  KEY `idx_posts_user` (`user_id`),
  KEY `idx_posts_filter` (`state`, `category_id`, `est_budget`),
  KEY `idx_posts_created` (`created_at`),
  CONSTRAINT `fk_posts_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_posts_category`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Comments & Star Ratings Table
-- ----------------------------------------------------------------------------
CREATE TABLE `comments` (
  `comment_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `post_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `comment_text` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`comment_id`),
  KEY `idx_comments_post` (`post_id`),
  KEY `idx_comments_user` (`user_id`),
  CONSTRAINT `chk_comments_rating` CHECK (`rating` BETWEEN 1 AND 5),
  CONSTRAINT `fk_comments_post`
    FOREIGN KEY (`post_id`) REFERENCES `posts` (`post_id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_comments_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Saved Trips Table (Trip Bucket List / REST API Resource)
-- ----------------------------------------------------------------------------
CREATE TABLE `saved_trips` (
  `saved_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `post_id` INT UNSIGNED NOT NULL,
  `trip_note` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`saved_id`),
  UNIQUE KEY `uniq_user_post` (`user_id`, `post_id`),
  KEY `idx_saved_trips_post` (`post_id`),
  CONSTRAINT `fk_saved_trips_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_saved_trips_post`
    FOREIGN KEY (`post_id`) REFERENCES `posts` (`post_id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED DATA
-- ============================================================================

-- ----------------------------------------------------------------------------
-- Seed Users (1 Admin, 2 Writers)
-- ----------------------------------------------------------------------------
INSERT INTO `users` (`user_id`, `username`, `email`, `password_hash`, `bio`, `avatar_path`, `role`, `created_at`) VALUES
(1, 'Amirul Hakim', 'admin@exploremore.my', '$2y$10$XJZszFNg0aeFLQLuoyXwWe4qZJeb2LviHQzhrLbB2LGoh8hgHLQkG', 'Lead editor at Explore More based in Johor. Weekend road-tripper obsessed with heritage towns, coastal sunrises, and honest RM 10 hawker meals.', 'assets/images/default-avatar.svg', 'admin', '2026-09-01 09:00:00'),
(2, 'Aisyah Rahman', 'aisyah@exploremore.my', '$2y$10$7uMpmWlJSlGMyzGsgQ8j0eVEpoyVWIytmw7AHB2xOebvz/R0dFoVm', 'Malaysian street-food hunter and kopitiam regular documenting family-run eateries from Penang to Melaka.', 'assets/images/default-avatar.svg', 'user', '2026-09-03 10:30:00'),
(3, 'Daniel Tan', 'daniel@exploremore.my', '$2y$10$yjq/XpzWJn8PsSyNDr5JJ.XH4UCJc2Hm.Nx7mluy/.FfXtwKlqlCe', 'Borneo trail runner, island hopper, and budget itinerary planner sharing realistic student-friendly escapes across Malaysia.', 'assets/images/default-avatar.svg', 'user', '2026-09-05 14:15:00');

-- ----------------------------------------------------------------------------
-- Seed Categories (5 Food & Travel Categories)
-- ----------------------------------------------------------------------------
INSERT INTO `categories` (`category_id`, `name`, `slug`, `description`) VALUES
(1, 'Street Food', 'street-food', 'Night markets, charcoal-fired hawker stalls, heritage kopitiams, and iconic regional dishes.'),
(2, 'Hidden Gems', 'hidden-gems', 'Quiet rural valleys, misty highlands, and coastal kampung trails off the usual tourist loop.'),
(3, 'Islands & Beaches', 'islands-beaches', 'Snorkelling reefs, golden sunrise jetties, and turquoise waters across Peninsular and East Malaysia.'),
(4, 'Heritage & Culture', 'heritage-culture', 'Historic Peranakan shophouses, old mining towns, street murals, and living local crafts.'),
(5, 'Budget Weekend Trips', 'budget-weekend-trips', 'Practical 2D1N and 3D2N road-trip itineraries built for students and spontaneous weekenders.');

-- ----------------------------------------------------------------------------
-- Seed Posts (10 Malaysian Destinations with Real Coordinates)
-- ----------------------------------------------------------------------------
INSERT INTO `posts` (
  `post_id`, `user_id`, `category_id`, `title`, `location_name`, `state`,
  `latitude`, `longitude`, `est_budget`, `duration_days`, `content`, `cover_image`, `views`, `created_at`
) VALUES
(
  1, 2, 1,
  'Batu Pahat & Parit Raja Supper Trail: Mee Racun, Nasi Briyani & Kopi O',
  'Batu Pahat Town Centre', 'Johor',
  1.854800, 102.932500, 65.00, 1,
  'Ask any university student in Parit Raja or lifelong Batu Pahat local where to take a first-time visitor, and the conversation turns to supper within thirty seconds. Batu Pahat moves at an unhurried southern pace by afternoon, then comes alive after sunset with sizzling woks and fragrant saffron rice.

Start your early lunch at a classic Johor nasi briyani gam spot along Jalan Rahmat. The tender lamb shank is slow-cooked beneath fluffy basmati rice, paired with tangy acar buah and warm dalca. Expect to spend around RM 18 to RM 22 per plate, leaving plenty of room in both your appetite and wallet.

As dusk settles, head toward Taman Sri Jaya for a steaming plate of Batu Pahat signature Mee Racun. Despite the dramatic name, the dish is deeply comforting: yellow noodles tossed in a sweet-spicy tomato and dried chilli gravy topped with crispy fritters, boiled egg, and seared beef slices. Finish the evening at an old-school kopitiam near Jalan Penggaram with Hainanese toast, half-boiled kampung eggs, and thick kopi O kosong before driving home along the quiet riverfront.',
  'assets/images/post-01-batu-pahat.jpg', 342, '2026-10-02 08:15:00'
),
(
  2, 1, 3,
  'Desaru Coast & Tanjung Balau: Sunrise Fishermen Jetty and Quiet Breezes',
  'Tanjung Balau Beach', 'Johor',
  1.611900, 104.259700, 220.00, 2,
  'While luxury resorts have put Desaru Coast on international maps, ten minutes north lies Tanjung Balau — a breezy coastal stretch where weathered wooden fishing boats still launch at first light. Reaching the wooden jetty by 6:45 AM rewards you with pastel pink horizons over the South China Sea and cool salt air.

After watching the morning catch come ashore, stroll into the Tanjung Balau Fishermen Museum right by the bay (entry is just a few ringgit) to learn about traditional Johor boatbuilding and monsoon navigation. For lunch, stop at Sungai Rengit for freshly steamed seafood or peppery crab if you are sharing costs with a group of four.

Spend the late afternoon walking the wide casuarina-lined beach at Desaru Public Beach, where gentle waves and shady trees make an easy picnic stop. Stay overnight at a budget chalet in Bandar Penawar to keep your two-day coastal escape comfortably under RM 220 per person.',
  'assets/images/post-02-desaru.jpg', 289, '2026-10-06 09:40:00'
),
(
  3, 2, 4,
  'Beyond Jonker Street: Quiet Peranakan Alleys and Authentic Nyonya Laksa',
  'Jalan Tun Tan Cheng Lock', 'Melaka',
  2.195100, 102.248400, 150.00, 2,
  'Most weekenders crowd into Jonker Walk at night and leave thinking they have seen all of historic Melaka. Step one street parallel onto Jalan Tun Tan Cheng Lock (Heeren Street) at 8:00 AM, and the atmosphere shifts completely. Sunbeams hit carved timber doors, porcelain air vents, and hand-painted Peranakan tiles without a single tour bus in sight.

Book a morning guided walk at the Baba & Nyonya Heritage Museum to understand how Straits Chinese families blended Malay hospitality with Fujian craftsmanship. Follow the Melaka River promenade north toward Kampung Morten, where traditional wooden Malay houses stand painted in bright greens and yellows along manicured gardens.

When hunger strikes, skip the tourist traps and seek out a neighbourhood bowl of Nyonya laksa rich with coconut milk, sambal belacan, tau pok, and cockles. Pair it with gula Melaka cendol shaved fresh to order. With boutique hostels near Bukit Cina costing under RM 70 a night, Melaka remains one of the easiest cultural weekend trips in Peninsular Malaysia.',
  'assets/images/post-03-melaka.jpg', 418, '2026-10-10 11:20:00'
),
(
  4, 2, 1,
  'George Town 48-Hour Hawker Map: Charcoal Char Kuey Teow to Teochew Cendol',
  'George Town Heritage Core', 'Penang',
  5.414100, 100.328800, 120.00, 2,
  'George Town does not reward rigid schedules; it rewards comfortable walking shoes and an empty stomach. Every corner of the UNESCO heritage zone holds a third-generation stall guarding a single perfected recipe over glowing charcoal embers.

Begin at Lebuh Kimberley or Jalan Siam before the midday queue peaks for smoky char kuey teow tossed with duck egg, plump prawns, crunchy bean sprouts, and charred wok hei. Cool off on Lebuh Keng Kwee with a bowl of Penang Road Teochew cendol, where pandan jelly and red beans melt into fragrant palm sugar and fresh coconut cream.

Between meals, wander Armenian Street and Chew Jetty to spot faded heritage murals and wooden stilt walkways leaning into the Penang Strait. By 6:30 PM, make your way to Cecil Street Market or New Lane Hawker Centre for Penang assam laksa, crispy lobak, and warm apom manis. Even eating six small meals a day, your food budget stays remarkably friendly.',
  'assets/images/post-04-georgetown.jpg', 512, '2026-10-14 07:50:00'
),
(
  5, 3, 2,
  'Balik Pulau Slow Loop: Emerald Paddy Fields, Nutmeg Orchards & Cycling Lanes',
  'Balik Pulau Valley', 'Penang',
  5.351900, 100.236700, 95.00, 1,
  'Cross the winding hill pass to the western side of Penang Island and the city skyline vanishes into durian hills, mangrove estuaries, and flat rural cycling tracks. Balik Pulau is Penang at half speed, best explored on a rented bicycle starting from Kampung Terang.

Pedal early in the morning along narrow bunds cutting through emerald paddy fields while egrets skim over the irrigation canals. Stop at a family-run nutmeg farm on the hillside to taste chilled nutmeg juice — crisp, slightly spiced, and unbeatable in tropical humidity.

Around midday, ride toward Kampung Sungai Burong for a bowl of spicy Balik Pulau Siam laksa topped with torch ginger flower, then finish near Pantai Malindo to watch fishing trawlers drift past mangrove roots as the late afternoon light softens.',
  'assets/images/post-05-balik-pulau.jpg', 196, '2026-10-18 16:05:00'
),
(
  6, 1, 5,
  'Sekinchan 2D1N Road Trip: Golden Rice Terraces, Wishing Tree & Bagan Seafood',
  'Sekinchan Paddy Fields', 'Selangor',
  3.504900, 101.100300, 140.00, 2,
  'Less than two hours northwest of Kuala Lumpur along the coastal trunk road, Sekinchan delivers wide-open horizons that feel worlds away from expressway traffic. Depending on the planting calendar — March to May or September to November — the fields shimmer either neon green or harvest gold.

Rent a tandem bike or electric scooter near Site B to cruise past rustic wooden paddy huts and visit the Paddy Processing Factory & Gallery, where you can climb to the upper viewing deck and buy freshly milled pearl rice. By 5:30 PM, head to Pantai Redang behind the fishing village to tie a red ribbon at the Wishing Tree and catch the glowing west-coast sunset.

Dinner belongs at the Bagan fishing jetty: order shark porridge, steamed pomfret with ginger, and crispy baby squid straight from the afternoon boats. Split between friends, dinner and a clean container-style homestay overlooking the rice fields easily fit a RM 140 weekend budget.',
  'assets/images/post-06-sekinchan.jpg', 376, '2026-10-22 13:10:00'
),
(
  7, 2, 4,
  'Ipoh Old Town Trail: Limestone Cave Temples, Concubine Lane & White Coffee',
  'Ipoh Old Town', 'Perak',
  4.597500, 101.090100, 165.00, 2,
  'Framed by sheer karst limestone cliffs rising straight out of the Kinta Valley, Ipoh pairs colonial-era charm with some of Malaysia''s finest comfort food. Taking the ETS train straight into the grand whitewashed Ipoh Railway Station sets the tone before you even drop your backpack.

Start at Kedai Kopi Sin Yoon Loong or Nam Heong for frothy, caramelised Ipoh white coffee alongside flaky kaya puffs and silky caramel egg custard. Walk five minutes into Concubine Lane (Lorong Panglima) early in the morning before souvenir stalls crowd the narrow heritage passage, then follow the Old Town mural trail past Birch Memorial Clock Tower.

In the afternoon, grab a short e-hailing ride out to Kek Lok Tong Cave Temple. Walk through the vast cool limestone cavern until it opens onto a secret zen garden ringed by vertical rock walls and lotus ponds. End the day with Ipoh''s signature tauge ayam — poached kampung chicken paired with plump, crunchy limestone-water bean sprouts.',
  'assets/images/post-07-ipoh.jpg', 445, '2026-10-27 10:00:00'
),
(
  8, 3, 2,
  'Kundasang Misty Highlands: Crisp 17°C Mornings Below Mount Kinabalu',
  'Kundasang Valley', 'Sabah',
  5.986600, 116.576800, 380.00, 3,
  'Two hours uphill from Kota Kinabalu along the Tamparuli–Ranau highway, the tropical heat breaks into pine-scented mountain air. Kundasang sits at roughly 1,900 metres on the shoulder of Mount Kinabalu, and waking up at 6:00 AM is essential — clouds usually roll across the jagged granite peak by mid-morning.

Spend your first morning at Desa Dairy Farm sipping fresh local milk and sampling gelato while Friesian cows graze against the dramatic backdrop of Low''s Peak. Continue to the Kundasang War Memorial, whose four terraced rose gardens offer quiet reflection and sweeping views across the vegetable terraces below.

For dinner, browse the roadside vegetable market for sweet highland strawberries and avocados, then warm up with grilled chicken wings and hot ginger tea at a wooden cabin homestay overlooking Mesilau. Pack a fleece jacket — night temperatures regularly dip to 15°C.',
  'assets/images/post-08-kundasang.jpg', 534, '2026-11-01 06:45:00'
),
(
  9, 3, 3,
  'Semporna Island Hopping: Bohey Dulang Ridge Hike & Mabul Coral Gardens',
  'Semporna & Tun Sakaran Marine Park', 'Sabah',
  4.481800, 118.611200, 620.00, 3,
  'Few panoramas in Southeast Asia rival the view from the summit of Bohey Dulang. After a steep 600-metre rainforest climb (wear proper gripped shoes — sandals are not allowed by Sabah Parks rangers), the canopy opens onto an ancient flooded volcanic crater glowing in bands of cobalt, emerald, and turquoise.

Base yourself in Semporna town to save on accommodation and join licensed day boats into Tun Sakaran Marine Park. Pair Bohey Dulang with Mantabuan and Sibuan Islands on day one, where powdery sandbars stretch into calm shallows teeming with clownfish and sea stars.

On day two, head south to Mabul and Kapalai for drift snorkelling over steep reef walls where green sea turtles glide effortlessly beneath your fins. Back at Semporna jetty at dusk, treat yourself to butter prawns and grilled stingray at the waterfront seafood stalls.',
  'assets/images/post-09-semporna.jpg', 489, '2026-11-08 15:30:00'
),
(
  10, 1, 5,
  'Kuching Riverfront & Bako National Park: Sarawak Laksa, Proboscis Monkeys & Sea Stacks',
  'Kuching & Bako Peninsula', 'Sarawak',
  1.553300, 110.359200, 410.00, 3,
  'Kuching feels instantly welcoming — a walkable riverfront capital where historic Carpenter Street shophouses sit across the Sarawak River from the golden-roofed State Legislative Assembly and the sweeping Darul Hana Pedestrian Bridge.

Start day one with a fragrant bowl of Sarawak laksa spiced with lemongrass, belacan, and tamarind, followed by springy kolo mee tossed in fragrant shallot oil. Spend the afternoon exploring the world-class Borneo Cultures Museum before boarding a traditional wooden sampan across the river at sunset to pick up colourful kek lapis Sarawak in Kampung Boyan.

Reserve day two entirely for Bako National Park, just 45 minutes from town plus a scenic 20-minute boat ride past mangrove cliffs. Follow the Telok Paku and Telok Pandan Kecil trails to spot wild proboscis monkeys in the treetops, bearded pigs along the beach, and the iconic sculpted sandstone sea stack rising out of the South China Sea.',
  'assets/images/post-10-kuching.jpg', 398, '2026-11-15 12:00:00'
);

-- ----------------------------------------------------------------------------
-- Seed Comments & Star Ratings
-- ----------------------------------------------------------------------------
INSERT INTO `comments` (`comment_id`, `post_id`, `user_id`, `rating`, `comment_text`, `created_at`) VALUES
(1, 1, 1, 5, 'Mee Racun after evening studio sessions at UTHM is practically a rite of passage. Spot-on recommendation for Jalan Penggaram coffee too!', '2026-10-03 19:20:00'),
(2, 1, 3, 4, 'Tried the briyani gam on a weekend drive down from KL. Generous portion and easy on the wallet, though parking gets busy around 1 PM.', '2026-10-05 14:10:00'),
(3, 2, 2, 5, 'Caught the 6:50 AM sunrise at Tanjung Balau jetty last Saturday — barely ten people around and the breeze was wonderful.', '2026-10-08 09:05:00'),
(4, 3, 1, 5, 'Walking Heeren Street before 9 AM completely changed how I experience Melaka. Thank you for the Kampung Morten tip.', '2026-10-12 16:40:00'),
(5, 3, 3, 4, 'Loved the Nyonya laksa and river promenade. Weekdays are definitely calmer if you can swing a Friday off.', '2026-10-15 11:25:00'),
(6, 4, 1, 5, 'Six small hawker stops in one day and we still spent less than RM 55 each. The duck-egg char kuey teow was unforgettable.', '2026-10-16 20:15:00'),
(7, 4, 3, 5, 'Great pacing between meals and murals. Cecil Street Market around noon had almost no tourists and incredible pasembur.', '2026-10-19 13:50:00'),
(8, 5, 2, 4, 'Rented bikes at Kampung Terang and the paddy fields were vibrant green. Bring sunscreen because there is very little shade mid-morning!', '2026-10-21 17:30:00'),
(9, 6, 2, 5, 'Visited in early November just before harvest and the golden fields looked unreal. Bagan shark porridge was surprisingly comforting.', '2026-10-25 18:10:00'),
(10, 7, 3, 5, 'Taking the ETS train straight into Ipoh Old Town saved us four hours of highway stress. Kek Lok Tong garden at the back is magical.', '2026-10-29 15:00:00'),
(11, 7, 1, 4, 'Sin Yoon Loong white coffee and caramel custard never disappoint. Expect a 15-minute wait on Sunday mornings.', '2026-11-02 10:12:00'),
(12, 8, 2, 5, 'Woke up at 5:45 AM as advised and got crystal-clear views of Mount Kinabalu before the clouds rolled in at 9:30 AM!', '2026-11-05 08:45:00'),
(13, 8, 1, 5, 'Fresh yogurt at Desa Dairy Farm and 16°C air — felt like another country entirely. Great budget breakdown too.', '2026-11-09 21:05:00'),
(14, 9, 2, 5, 'Bohey Dulang hike was sweaty but the crater lagoon view from the top is the prettiest sight I have seen in Malaysia.', '2026-11-12 19:30:00'),
(15, 10, 3, 5, 'Spotted a whole troupe of proboscis monkeys along Telok Paku trail and tried Sarawak laksa twice in one day. Kuching is a gem.', '2026-11-18 17:45:00');

-- ----------------------------------------------------------------------------
-- Seed Saved Trips (Trip Bucket List)
-- ----------------------------------------------------------------------------
INSERT INTO `saved_trips` (`saved_id`, `user_id`, `post_id`, `trip_note`, `created_at`) VALUES
(1, 1, 8, 'Book 3D2N Mesilau cabin for semester break — pack windbreaker and early sunrise alarm.', '2026-11-03 10:00:00'),
(2, 1, 9, 'Check Sabah Parks permit slot for Bohey Dulang and bring waterproof dry bag.', '2026-11-10 11:30:00'),
(3, 2, 10, 'Try Choon Hui Sarawak Laksa and book Bako boat transfer before 8 AM.', '2026-11-16 09:15:00'),
(4, 2, 6, 'Aim for early May before paddy harvest; split seafood dinner with 4 friends.', '2026-10-26 14:20:00'),
(5, 3, 1, 'Road trip to Batu Pahat for Mee Racun and Briyani Gam on Friday night.', '2026-10-06 20:00:00'),
(6, 3, 4, '2D1N food hunt in George Town — stay near Armenian Street so everything is walkable.', '2026-10-17 16:45:00');
