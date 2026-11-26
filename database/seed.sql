-- Starter content: destinations, images, interests and hotels. Safe to run again.
USE vb_site;
SET NAMES utf8mb4;

-- destinations
INSERT INTO destinations (slug, name, region, location, subtitle, description, latitude, longitude, featured, sort_order, status)
VALUES ('coxsbazar', 'Cox''s Bazar', 'Chattogram', 'Cox''s Bazar District', 'World''s Longest Natural Sea Beach', 'Stretching over 120 kilometres along the Bay of Bengal, Cox''s Bazar is the crown jewel of Bangladesh''s coastline. The unbroken shoreline, golden sands, rolling waves, and fiery sunsets make it one of the most breathtaking natural wonders in all of Asia. Beyond the beach, explore the nearby Himchari waterfalls, Inani rocks, and the colourful fishing villages that line the coast.', 21.4272, 91.997, 1, 10, 1)
ON DUPLICATE KEY UPDATE name = VALUES(name), region = VALUES(region), location = VALUES(location),
  subtitle = VALUES(subtitle), description = VALUES(description), latitude = VALUES(latitude),
  longitude = VALUES(longitude), featured = VALUES(featured), sort_order = VALUES(sort_order), status = VALUES(status);

INSERT INTO destinations (slug, name, region, location, subtitle, description, latitude, longitude, featured, sort_order, status)
VALUES ('sundarbans', 'Sundarbans', 'Khulna', 'Khulna, Satkhira and Bagerhat', 'The World''s Largest Mangrove Forest', 'A UNESCO World Heritage Site and home to the legendary Royal Bengal Tiger, the Sundarbans is a labyrinth of tidal waterways, mudflats, and dense mangrove forest shared between Bangladesh and India. Glide through the silent creeks on a boat, listen to the chorus of wildlife at dawn, and witness one of the most biologically diverse ecosystems on the planet — a place where nature reigns supreme.', 21.9497, 89.1833, 1, 20, 1)
ON DUPLICATE KEY UPDATE name = VALUES(name), region = VALUES(region), location = VALUES(location),
  subtitle = VALUES(subtitle), description = VALUES(description), latitude = VALUES(latitude),
  longitude = VALUES(longitude), featured = VALUES(featured), sort_order = VALUES(sort_order), status = VALUES(status);

INSERT INTO destinations (slug, name, region, location, subtitle, description, latitude, longitude, featured, sort_order, status)
VALUES ('saint-martin', 'Saint Martin', 'Chattogram', 'Teknaf, Bay of Bengal', NULL, NULL, 20.6275, 92.3229, 1, 30, 1)
ON DUPLICATE KEY UPDATE name = VALUES(name), region = VALUES(region), location = VALUES(location),
  subtitle = VALUES(subtitle), description = VALUES(description), latitude = VALUES(latitude),
  longitude = VALUES(longitude), featured = VALUES(featured), sort_order = VALUES(sort_order), status = VALUES(status);

INSERT INTO destinations (slug, name, region, location, subtitle, description, latitude, longitude, featured, sort_order, status)
VALUES ('sajek', 'Sajek Valley', 'Chattogram', 'Rangamati District', 'The Queen of the Hills', 'Nestled in the Rangamati district of the Chittagong Hill Tracts, Sajek Valley sits at 1,800 feet above sea level where the clouds drift through your window and the hills glow amber at sunrise. Home to the Chakma and Tripura hill communities, this remote paradise offers lush green ridges, misty mornings, and a cultural richness unlike anywhere else in Bangladesh.', 23.3817, 92.2937, 0, 40, 1)
ON DUPLICATE KEY UPDATE name = VALUES(name), region = VALUES(region), location = VALUES(location),
  subtitle = VALUES(subtitle), description = VALUES(description), latitude = VALUES(latitude),
  longitude = VALUES(longitude), featured = VALUES(featured), sort_order = VALUES(sort_order), status = VALUES(status);

INSERT INTO destinations (slug, name, region, location, subtitle, description, latitude, longitude, featured, sort_order, status)
VALUES ('sylhet', 'Sylhet', 'Sylhet', 'Sylhet and Moulvibazar', 'The Land of Tea and Spirituality', 'Sylhet is a region of extraordinary beauty — rolling emerald tea gardens, the mysterious swamp forest of Ratargul, the turquoise waters of Bichanakandi, and sacred shrines that draw pilgrims from across the world. The air is cool, the landscape impossibly green, and the warmth of the people here is something you carry home long after you leave.', 24.8949, 91.8687, 0, 50, 1)
ON DUPLICATE KEY UPDATE name = VALUES(name), region = VALUES(region), location = VALUES(location),
  subtitle = VALUES(subtitle), description = VALUES(description), latitude = VALUES(latitude),
  longitude = VALUES(longitude), featured = VALUES(featured), sort_order = VALUES(sort_order), status = VALUES(status);

INSERT INTO destinations (slug, name, region, location, subtitle, description, latitude, longitude, featured, sort_order, status)
VALUES ('paharpur', 'Paharpur', 'Rajshahi', 'Naogaon District', NULL, NULL, 25.0314, 88.9772, 0, 60, 0)
ON DUPLICATE KEY UPDATE name = VALUES(name), region = VALUES(region), location = VALUES(location),
  subtitle = VALUES(subtitle), description = VALUES(description), latitude = VALUES(latitude),
  longitude = VALUES(longitude), featured = VALUES(featured), sort_order = VALUES(sort_order), status = VALUES(status);

INSERT INTO destinations (slug, name, region, location, subtitle, description, latitude, longitude, featured, sort_order, status)
VALUES ('lalbagh', 'Lalbagh Fort', 'Dhaka', 'Old Dhaka', NULL, NULL, 23.7194, 90.3881, 0, 70, 0)
ON DUPLICATE KEY UPDATE name = VALUES(name), region = VALUES(region), location = VALUES(location),
  subtitle = VALUES(subtitle), description = VALUES(description), latitude = VALUES(latitude),
  longitude = VALUES(longitude), featured = VALUES(featured), sort_order = VALUES(sort_order), status = VALUES(status);

-- images (cover = big image, gallery = the two small ones in order, card = homepage/grid card)
INSERT INTO destination_images (destination_id, path, alt_text, role, sort_order)
SELECT id, 'assets/images/destinations/coxsbazar-cover.jpg', 'Cox''s Bazar', 'cover', 0 FROM destinations WHERE slug = 'coxsbazar'
ON DUPLICATE KEY UPDATE alt_text = VALUES(alt_text), role = VALUES(role), sort_order = VALUES(sort_order);
INSERT INTO destination_images (destination_id, path, alt_text, role, sort_order)
SELECT id, 'assets/images/destinations/coxsbazar-gallery-1.jpg', 'Cox''s Bazar Beach', 'gallery', 1 FROM destinations WHERE slug = 'coxsbazar'
ON DUPLICATE KEY UPDATE alt_text = VALUES(alt_text), role = VALUES(role), sort_order = VALUES(sort_order);
INSERT INTO destination_images (destination_id, path, alt_text, role, sort_order)
SELECT id, 'assets/images/destinations/coxsbazar-gallery-2.jpg', 'Cox''s Bazar Sunset', 'gallery', 2 FROM destinations WHERE slug = 'coxsbazar'
ON DUPLICATE KEY UPDATE alt_text = VALUES(alt_text), role = VALUES(role), sort_order = VALUES(sort_order);
INSERT INTO destination_images (destination_id, path, alt_text, role, sort_order)
SELECT id, 'assets/images/destinations/coxsbazar-card.jpg', 'Cox''s Bazar', 'card', 0 FROM destinations WHERE slug = 'coxsbazar'
ON DUPLICATE KEY UPDATE alt_text = VALUES(alt_text), role = VALUES(role), sort_order = VALUES(sort_order);

INSERT INTO destination_images (destination_id, path, alt_text, role, sort_order)
SELECT id, 'assets/images/destinations/sundarbans-cover.avif', 'Sundarbans', 'cover', 0 FROM destinations WHERE slug = 'sundarbans'
ON DUPLICATE KEY UPDATE alt_text = VALUES(alt_text), role = VALUES(role), sort_order = VALUES(sort_order);
INSERT INTO destination_images (destination_id, path, alt_text, role, sort_order)
SELECT id, 'assets/images/destinations/sundarbans-gallery-1.jpg', 'Sundarbans Mangrove', 'gallery', 1 FROM destinations WHERE slug = 'sundarbans'
ON DUPLICATE KEY UPDATE alt_text = VALUES(alt_text), role = VALUES(role), sort_order = VALUES(sort_order);
INSERT INTO destination_images (destination_id, path, alt_text, role, sort_order)
SELECT id, 'assets/images/destinations/sundarbans-gallery-2.jpg', 'Sundarbans Tiger', 'gallery', 2 FROM destinations WHERE slug = 'sundarbans'
ON DUPLICATE KEY UPDATE alt_text = VALUES(alt_text), role = VALUES(role), sort_order = VALUES(sort_order);
INSERT INTO destination_images (destination_id, path, alt_text, role, sort_order)
SELECT id, 'assets/images/destinations/sundarbans-card.jpeg', 'Sundarbans', 'card', 0 FROM destinations WHERE slug = 'sundarbans'
ON DUPLICATE KEY UPDATE alt_text = VALUES(alt_text), role = VALUES(role), sort_order = VALUES(sort_order);

INSERT INTO destination_images (destination_id, path, alt_text, role, sort_order)
SELECT id, 'assets/images/destinations/sajek-cover.avif', 'Sajek Valley', 'cover', 0 FROM destinations WHERE slug = 'sajek'
ON DUPLICATE KEY UPDATE alt_text = VALUES(alt_text), role = VALUES(role), sort_order = VALUES(sort_order);
INSERT INTO destination_images (destination_id, path, alt_text, role, sort_order)
SELECT id, 'assets/images/destinations/sajek-gallery-1.jpeg', 'Sajek Clouds', 'gallery', 1 FROM destinations WHERE slug = 'sajek'
ON DUPLICATE KEY UPDATE alt_text = VALUES(alt_text), role = VALUES(role), sort_order = VALUES(sort_order);
INSERT INTO destination_images (destination_id, path, alt_text, role, sort_order)
SELECT id, 'assets/images/destinations/sajek-gallery-2.jpg', 'Sajek Tribe', 'gallery', 2 FROM destinations WHERE slug = 'sajek'
ON DUPLICATE KEY UPDATE alt_text = VALUES(alt_text), role = VALUES(role), sort_order = VALUES(sort_order);

INSERT INTO destination_images (destination_id, path, alt_text, role, sort_order)
SELECT id, 'assets/images/destinations/sylhet-cover.webp', 'Sylhet', 'cover', 0 FROM destinations WHERE slug = 'sylhet'
ON DUPLICATE KEY UPDATE alt_text = VALUES(alt_text), role = VALUES(role), sort_order = VALUES(sort_order);
INSERT INTO destination_images (destination_id, path, alt_text, role, sort_order)
SELECT id, 'assets/images/destinations/sylhet-gallery-1.jpeg', 'Sylhet Tea Garden', 'gallery', 1 FROM destinations WHERE slug = 'sylhet'
ON DUPLICATE KEY UPDATE alt_text = VALUES(alt_text), role = VALUES(role), sort_order = VALUES(sort_order);
INSERT INTO destination_images (destination_id, path, alt_text, role, sort_order)
SELECT id, 'assets/images/destinations/sylhet-gallery-2.jpg', 'Sylhet Ratargul', 'gallery', 2 FROM destinations WHERE slug = 'sylhet'
ON DUPLICATE KEY UPDATE alt_text = VALUES(alt_text), role = VALUES(role), sort_order = VALUES(sort_order);

INSERT INTO destination_images (destination_id, path, alt_text, role, sort_order)
SELECT id, 'assets/images/destinations/saint-martin-card.jpg', 'Saint Martin', 'card', 0 FROM destinations WHERE slug = 'saint-martin'
ON DUPLICATE KEY UPDATE alt_text = VALUES(alt_text), role = VALUES(role), sort_order = VALUES(sort_order);

-- interests (homepage tiles and filter chips)
INSERT INTO interests (slug, name, sort_order) VALUES ('beaches', 'Beaches', 10) ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order);
INSERT INTO interests (slug, name, sort_order) VALUES ('forests', 'Forests', 20) ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order);
INSERT INTO interests (slug, name, sort_order) VALUES ('hills', 'Hills', 30) ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order);
INSERT INTO interests (slug, name, sort_order) VALUES ('heritage', 'Heritage', 40) ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order);
INSERT INTO interests (slug, name, sort_order) VALUES ('tea-gardens', 'Tea gardens', 50) ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order);

INSERT IGNORE INTO destination_interests (destination_id, interest_id)
SELECT d.id, i.id FROM (
  SELECT 'coxsbazar' AS ds, 'beaches' AS isl
  UNION ALL
  SELECT 'saint-martin' AS ds, 'beaches' AS isl
  UNION ALL
  SELECT 'sundarbans' AS ds, 'forests' AS isl
  UNION ALL
  SELECT 'sylhet' AS ds, 'tea-gardens' AS isl
  UNION ALL
  SELECT 'sylhet' AS ds, 'forests' AS isl
  UNION ALL
  SELECT 'sajek' AS ds, 'hills' AS isl
  UNION ALL
  SELECT 'paharpur' AS ds, 'heritage' AS isl
  UNION ALL
  SELECT 'lalbagh' AS ds, 'heritage' AS isl
) x JOIN destinations d ON d.slug = x.ds JOIN interests i ON i.slug = x.isl;

-- accommodations (from your homepage trip form; prices left empty on purpose)
INSERT INTO accommodations (destination_id, name, area, sort_order)
SELECT id, 'Sea Pearl Beach Resort', NULL, 10 FROM destinations WHERE slug = 'coxsbazar'
ON DUPLICATE KEY UPDATE area = VALUES(area), sort_order = VALUES(sort_order);
INSERT INTO accommodations (destination_id, name, area, sort_order)
SELECT id, 'Agoda St. Martin Island', NULL, 10 FROM destinations WHERE slug = 'saint-martin'
ON DUPLICATE KEY UPDATE area = VALUES(area), sort_order = VALUES(sort_order);
INSERT INTO accommodations (destination_id, name, area, sort_order)
SELECT id, 'Sundarba Tiger Camp', NULL, 10 FROM destinations WHERE slug = 'sundarbans'
ON DUPLICATE KEY UPDATE area = VALUES(area), sort_order = VALUES(sort_order);
INSERT INTO accommodations (destination_id, name, area, sort_order)
SELECT id, 'Green Leaf Guest House', 'Sreemangal', 10 FROM destinations WHERE slug = 'sylhet'
ON DUPLICATE KEY UPDATE area = VALUES(area), sort_order = VALUES(sort_order);
INSERT INTO accommodations (destination_id, name, area, sort_order)
SELECT id, 'Hotel Naz Garden', NULL, 10 FROM destinations WHERE slug = 'paharpur'
ON DUPLICATE KEY UPDATE area = VALUES(area), sort_order = VALUES(sort_order);
INSERT INTO accommodations (destination_id, name, area, sort_order)
SELECT id, 'Hotel International Residential', 'Dhaka', 10 FROM destinations WHERE slug = 'lalbagh'
ON DUPLICATE KEY UPDATE area = VALUES(area), sort_order = VALUES(sort_order);

