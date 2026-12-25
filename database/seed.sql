-- ============================================================================
-- Haramaya University | SEng 4121 Web Services | Final Course Project
-- Group 4 — Taxi Service Management System (Seed Data)
--
-- Demo Login Credentials:
--   Admin:    admin@g4taxi.et    / Admin@123
--   Manager:  manager@g4taxi.et  / Manager@123
--   Driver 1: driver1@g4taxi.et  / Driver@123
--   Driver 2: driver2@g4taxi.et  / Driver@123
--   Tourist:  tourist@g4taxi.et  / Tourist@123
--
-- Peer Group Integration API Keys (sent in header X-API-Key):
--   G1 -> g4_key_for_g1_tour      G6 -> g4_key_for_g6_hotel
--   G2 -> g4_key_for_g2_hotel     G7 -> g4_key_for_g7_rest
--   G3 -> g4_key_for_g3_rest      G8 -> g4_key_for_g8_taxi
--   G5 -> g4_key_for_g5_tour      G9 -> g4_key_for_g9_tour
-- ============================================================================

USE taxi_service_db;

INSERT INTO users (id, full_name, email, password_hash, phone, role, professional_details) VALUES
(1, 'Pawulos Diriba',   'admin@g4taxi.et',   '$2y$10$ZiM1PIx0w8Zt/1EQL0tl3ObjwGVxKtLJbAdvMSbCscfpC9/ZbB2nK', '+251911000001', 'ADMIN',    'System Administrator — Group 4 Fleet'),
(2, 'Marta Tesema',     'manager@g4taxi.et', '$2y$10$tLYXHUCY8DJ25z2Alr6Px.NY4vRjgbEuBXOoGtUMNNrXr8OgK02hu', '+251911000002', 'MANAGER',  'Operations & Dispatch Manager'),
(3, 'Dawit Alemu',      'driver1@g4taxi.et', '$2y$10$6gO5JK1TwxjMnu9/SUjeAOj5749ZJPBvl87vRXdp7dB3qOmD9zsFO', '+251911223344', 'DRIVER',   'Senior City & Airport Driver (8 yrs exp, EN/AM/OM)'),
(4, 'Hanna Bekele',     'driver2@g4taxi.et', '$2y$10$6gO5JK1TwxjMnu9/SUjeAOj5749ZJPBvl87vRXdp7dB3qOmD9zsFO', '+251922334455', 'DRIVER',   'Tourism Charter SUV Specialist (5 yrs exp)'),
(5, 'Samuel Girma',     'tourist@g4taxi.et', '$2y$10$RlvRCMQMM3oUlTfqa6tuiezWKVR7ImLb5sBECyMH32WpjD.JJ82bm', '+251933445566', 'CUSTOMER', 'Demo Tourist Account');

INSERT INTO api_clients (id, group_code, client_name, api_key_hash, is_active) VALUES
(1, 'G1', 'Group 1 - Tour Management',       '79c61419d867cae221a5cd669e523e62157ca0cd681ee6ec55e442e65a433c0e', 1),
(2, 'G2', 'Group 2 - Hotel Management',      '999116da347b9b518fb30f58fcfdf25f275f6e632f061c95f258e0bd88e7569a', 1),
(3, 'G3', 'Group 3 - Restaurant Management', '0a2452c5cb5327d8a9e60da9e310b896b172a36d96d4acc6580c4682b1676f04', 1),
(4, 'G5', 'Group 5 - Tour Management',       'bce0722c6c15f4f6b632f59702cabe379c0a8739b57beac4d8c21ead42addfbb', 1),
(5, 'G6', 'Group 6 - Hotel Management',      'd4562e1abe0ac6f7b9aed350fa70aa293acd31015ddb8f23af7882bcb19636d3', 1),
(6, 'G7', 'Group 7 - Restaurant Management', 'cbbfe7217a476a170152164be3f8de123c66a6546da93332ec2f513993f86c1a', 1),
(7, 'G8', 'Group 8 - Taxi Service (Peer)',   '41770815a821bd87ebfd14b01aa226347fd6004c80933d1c00869098536b4914', 1),
(8, 'G9', 'Group 9 - Tour Management',       'e06b23b03b066e5f4266b93d81f83447b0b5a172739ea8ee37a6877a94c8e9d6', 1);

INSERT INTO vehicle_types (id, name, seat_capacity, luggage_capacity, fare_multiplier, description) VALUES
(1, 'Sedan',            4,  2, 1.00, 'Comfortable AC sedan for solo travelers, couples, and business transfers.'),
(2, 'SUV',              6,  4, 1.35, 'Spacious 4x4 SUV ideal for family trips, Jugol hills, and highway charters.'),
(3, 'Minivan',          10, 8, 1.65, 'Tour-group minivan suited for multi-stop city and hotel shuttle packages.'),
(4, 'Airport Shuttle',  14, 12, 1.90, 'High-capacity shuttle linking Dire Dawa / Bole airports with partner hotels.'),
(5, 'Electric Compact', 4,  2, 0.90, 'Eco-friendly quiet compact taxi for short city rides.');

INSERT INTO drivers (id, user_id, vehicle_type_id, full_name, phone, license_number, vehicle_plate, city, status, rating) VALUES
(1, 3,    1, 'Dawit Alemu',    '+251911223344', 'ET-HR-2021-1042', 'OR-2-48120', 'Harar',      'AVAILABLE', 4.92),
(2, 4,    2, 'Hanna Bekele',   '+251922334455', 'ET-DD-2022-2091', 'DD-2-77314', 'Dire Dawa',  'AVAILABLE', 4.88),
(3, NULL, 3, 'Roba Tadesse',   '+251944556677', 'ET-HR-2020-3381', 'OR-2-55902', 'Haramaya',   'AVAILABLE', 4.85),
(4, NULL, 4, 'Selamawit Kasa', '+251955667788', 'ET-AA-2019-4410', 'AA-2-90123', 'Addis Ababa','AVAILABLE', 4.95),
(5, NULL, 5, 'Yared Mekonnen', '+251966778899', 'ET-DD-2023-5520', 'DD-2-11284', 'Dire Dawa',  'OFFLINE',   4.79);

INSERT INTO taxi_services (id, owner_user_id, vehicle_type_id, driver_id, title, description, city, zone_route, base_fare, per_km_rate, view_count, is_active) VALUES
(1, 2, 1, 1, 'Haramaya - Harar Jugol Express Sedan',    'Direct air-conditioned sedan transfer between Haramaya University Main Gate and Harar Jugol Old Town.', 'Harar',      'Haramaya University <-> Harar Jugol Gate',      150.00, 26.00, 48, 1),
(2, 2, 2, 2, 'Dire Dawa Airport VIP SUV Transfer',      'Meet-and-greet 4x4 SUV transfer from Dire Dawa International Airport to city hotels or Harar.',       'Dire Dawa',  'Dire Dawa Airport <-> City Hotels / Harar',     250.00, 32.00, 62, 1),
(3, 2, 3, 3, 'Haramaya Group Tour Minivan (Up to 10)',  'Ideal partner ride for Tour Management groups visiting Lake Haramaya, Aweday, and Harar museums.',  'Haramaya',   'Haramaya <-> Aweday <-> Harar Tour Loop',       350.00, 38.00, 31, 1),
(4, 2, 4, 4, 'Bole Airport Hotel Shuttle',              'Scheduled and on-demand 14-seat shuttle for hotel check-ins and conference delegates in Addis Ababa.', 'Addis Ababa','Bole Airport <-> Kazanchis / Bole Hotels',     400.00, 30.00, 79, 1),
(5, 2, 5, 5, 'Eco City Hop — Dire Dawa Electric Taxi',  'Affordable quiet electric taxi for restaurant hopping and short inner-city errands.',                'Dire Dawa',  'Kezira <-> Sabian <-> Taiwan Market',           100.00, 18.00, 19, 1),
(6, 2, 1, 1, 'Harar Heritage Evening Restaurant Ride',  'Round-trip evening drop-off and pickup tailored for Restaurant Management table reservations.',       'Harar',      'Hotels <-> Jugol Restaurants (Round-trip)',     140.00, 24.00, 27, 1);

INSERT INTO bookings (booking_code, user_id, service_id, driver_id, api_client_id, passenger_name, passenger_phone, pickup_location, dropoff_location, pickup_datetime, passenger_count, estimated_distance_km, estimated_fare, external_ref, notes, status) VALUES
('TX-G4-20261221-0001', 5, 1, 1, NULL, 'Samuel Girma',   '+251933445566', 'Haramaya Main Gate', 'Harar Jugol Gate',      '2026-12-26 09:00:00', 2, 18.50, 631.00, NULL,            'Window seat preferred',        'CONFIRMED'),
('TX-G4-20261221-0002', NULL, 2, 2, 1, 'Liya Tesfaye',   '+251911778899', 'Dire Dawa Airport',  'Ras Hotel Harar',       '2026-12-27 14:30:00', 4, 52.00, 2584.80,'G1-TOUR-204',   'Flight ET-204 arrival pickup', 'CONFIRMED'),
('TX-G4-20261221-0003', NULL, 4, 4, 2, 'Daniel Kassahun','+251922889900', 'Bole Airport T2',    'Skylight Partner Hotel','2026-12-20 11:00:00', 7, 6.00,  1102.00,'G2-HTL-881',    'Hotel VIP delegate shuttle',   'COMPLETED'),
('TX-G4-20261221-0004', 5, 6, 1, 3, 'Samuel Girma',   '+251933445566', 'Harar Grand Hotel',  'Reeyot Traditional Rest','2026-12-28 19:30:00', 3, 5.50,  272.00, 'G3-RST-112',    'Dinner reservation at 20:00',  'PENDING');

INSERT INTO external_services_registry (domain, group_code, group_name, base_url, protocol, api_key, is_enabled, last_health_status) VALUES
('TOUR',       'G1', 'Group 1 - Tour Management',       'http://127.0.0.1:8081/api/v1', 'REST_JSON', NULL, 1, 'UNKNOWN'),
('TOUR',       'G5', 'Group 5 - Tour Management',       'http://127.0.0.1:8085/api/v1', 'REST_JSON', NULL, 1, 'UNKNOWN'),
('TOUR',       'G9', 'Group 9 - Tour Management',       'http://127.0.0.1:8089/api/v1', 'REST_JSON', NULL, 1, 'UNKNOWN'),
('HOTEL',      'G2', 'Group 2 - Hotel Management',      'http://127.0.0.1:8082/api/v1', 'REST_JSON', NULL, 1, 'UNKNOWN'),
('HOTEL',      'G6', 'Group 6 - Hotel Management',      'http://127.0.0.1:8086/api/v1', 'REST_JSON', NULL, 1, 'UNKNOWN'),
('RESTAURANT', 'G3', 'Group 3 - Restaurant Management', 'http://127.0.0.1:8083/api/v1', 'REST_JSON', NULL, 1, 'UNKNOWN'),
('RESTAURANT', 'G7', 'Group 7 - Restaurant Management', 'http://127.0.0.1:8087/api/v1', 'REST_JSON', NULL, 1, 'UNKNOWN'),
('TAXI',       'G8', 'Group 8 - Taxi Service (Peer)',   'http://127.0.0.1:8088/api/v1', 'REST_JSON', NULL, 1, 'UNKNOWN');

INSERT INTO visitor_logs (api_client_id, consumer_group, endpoint, http_method, response_code, latency_ms, ip_address) VALUES
(1, 'G1', '/api/v1/services',      'GET',  200, 18, '127.0.0.1'),
(1, 'G1', '/api/v1/bookings',      'POST', 201, 44, '127.0.0.1'),
(2, 'G2', '/api/v1/availability',  'GET',  200, 22, '127.0.0.1'),
(2, 'G2', '/api/v1/bookings',      'POST', 201, 51, '127.0.0.1'),
(3, 'G3', '/api/v1/services',      'GET',  200, 15, '127.0.0.1'),
(3, 'G3', '/api/v1/bookings',      'POST', 201, 39, '127.0.0.1'),
(NULL, 'WEB', '/api/v1/services',  'GET',  200, 12, '127.0.0.1'),
(NULL, 'WEB', '/api/v1/health',    'GET',  200,  5, '127.0.0.1');
