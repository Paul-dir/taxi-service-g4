-- ============================================================================
-- Haramaya University | SEng 4121 Web Services | Final Course Project
-- Group 4 — Taxi Service Management System (MySQL Schema)
-- Engine: InnoDB | Charset: utf8mb4_unicode_ci
-- ============================================================================

CREATE DATABASE IF NOT EXISTS taxi_service_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE taxi_service_db;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS visitor_logs;
DROP TABLE IF EXISTS external_booking_logs;
DROP TABLE IF EXISTS external_services_registry;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS taxi_services;
DROP TABLE IF EXISTS drivers;
DROP TABLE IF EXISTS vehicle_types;
DROP TABLE IF EXISTS auth_tokens;
DROP TABLE IF EXISTS api_clients;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Users (RBAC: ADMIN, MANAGER, DRIVER, CUSTOMER)
CREATE TABLE users (
    id                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name             VARCHAR(120) NOT NULL,
    email                 VARCHAR(160) NOT NULL UNIQUE,
    password_hash         VARCHAR(255) NOT NULL,
    phone                 VARCHAR(30)  DEFAULT NULL,
    role                  ENUM('ADMIN','MANAGER','DRIVER','CUSTOMER') NOT NULL DEFAULT 'CUSTOMER',
    professional_details  VARCHAR(255) DEFAULT NULL,
    is_active             TINYINT(1)   NOT NULL DEFAULT 1,
    created_at            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Persistent Bearer Auth Tokens (revoked cleanly on logout)
CREATE TABLE auth_tokens (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    token_hash  CHAR(64)     NOT NULL UNIQUE,
    expires_at  DATETIME     NOT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_tokens_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_tokens_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. API Clients (Registered peer groups consuming Group 4 services)
CREATE TABLE api_clients (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    group_code    VARCHAR(10)  NOT NULL UNIQUE,
    client_name   VARCHAR(120) NOT NULL,
    api_key_hash  CHAR(64)     NOT NULL UNIQUE,
    is_active     TINYINT(1)   NOT NULL DEFAULT 1,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Vehicle Types
CREATE TABLE vehicle_types (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name              VARCHAR(60)   NOT NULL UNIQUE,
    seat_capacity     TINYINT UNSIGNED NOT NULL,
    luggage_capacity  TINYINT UNSIGNED NOT NULL DEFAULT 2,
    fare_multiplier   DECIMAL(5,2)  NOT NULL DEFAULT 1.00,
    description       TEXT          DEFAULT NULL,
    created_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Drivers
CREATE TABLE drivers (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id          INT UNSIGNED DEFAULT NULL,
    vehicle_type_id  INT UNSIGNED NOT NULL,
    full_name        VARCHAR(120) NOT NULL,
    phone            VARCHAR(30)  NOT NULL,
    license_number   VARCHAR(60)  NOT NULL UNIQUE,
    vehicle_plate    VARCHAR(40)  NOT NULL UNIQUE,
    city             VARCHAR(80)  NOT NULL,
    status           ENUM('AVAILABLE','ON_TRIP','OFFLINE','SUSPENDED') NOT NULL DEFAULT 'AVAILABLE',
    rating           DECIMAL(3,2) NOT NULL DEFAULT 4.80,
    created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_drivers_user    FOREIGN KEY (user_id)         REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_drivers_vehicle FOREIGN KEY (vehicle_type_id) REFERENCES vehicle_types(id) ON DELETE RESTRICT,
    INDEX idx_drivers_city_status (city, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Taxi Service Offerings (CRUD catalog exposed to peer groups)
CREATE TABLE taxi_services (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    owner_user_id    INT UNSIGNED NOT NULL,
    vehicle_type_id  INT UNSIGNED NOT NULL,
    driver_id        INT UNSIGNED DEFAULT NULL,
    title            VARCHAR(150) NOT NULL,
    description      TEXT         DEFAULT NULL,
    city             VARCHAR(80)  NOT NULL,
    zone_route       VARCHAR(160) NOT NULL,
    base_fare        DECIMAL(10,2) NOT NULL DEFAULT 100.00,
    per_km_rate      DECIMAL(10,2) NOT NULL DEFAULT 25.00,
    view_count       INT UNSIGNED  NOT NULL DEFAULT 0,
    is_active        TINYINT(1)    NOT NULL DEFAULT 1,
    created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_services_owner   FOREIGN KEY (owner_user_id)   REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_services_vehicle FOREIGN KEY (vehicle_type_id) REFERENCES vehicle_types(id) ON DELETE RESTRICT,
    CONSTRAINT fk_services_driver  FOREIGN KEY (driver_id)       REFERENCES drivers(id) ON DELETE SET NULL,
    INDEX idx_services_city_active (city, is_active),
    INDEX idx_services_price (base_fare, per_km_rate)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Taxi Bookings (Transactional double-booking prevention)
CREATE TABLE bookings (
    id                     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_code           VARCHAR(32)   NOT NULL UNIQUE,
    user_id                INT UNSIGNED  DEFAULT NULL,
    service_id             INT UNSIGNED  NOT NULL,
    driver_id              INT UNSIGNED  DEFAULT NULL,
    api_client_id          INT UNSIGNED  DEFAULT NULL,
    passenger_name         VARCHAR(120)  NOT NULL,
    passenger_phone        VARCHAR(30)   NOT NULL,
    pickup_location        VARCHAR(200)  NOT NULL,
    dropoff_location       VARCHAR(200)  NOT NULL,
    pickup_datetime        DATETIME      NOT NULL,
    passenger_count        TINYINT UNSIGNED NOT NULL DEFAULT 1,
    estimated_distance_km  DECIMAL(8,2)  NOT NULL DEFAULT 10.00,
    estimated_fare         DECIMAL(10,2) NOT NULL,
    external_ref           VARCHAR(80)   DEFAULT NULL,
    notes                  TEXT          DEFAULT NULL,
    status                 ENUM('PENDING','CONFIRMED','ON_TRIP','COMPLETED','CANCELLED') NOT NULL DEFAULT 'CONFIRMED',
    created_at             DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at             DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_bookings_user    FOREIGN KEY (user_id)       REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_bookings_service FOREIGN KEY (service_id)    REFERENCES taxi_services(id) ON DELETE RESTRICT,
    CONSTRAINT fk_bookings_driver  FOREIGN KEY (driver_id)     REFERENCES drivers(id) ON DELETE SET NULL,
    CONSTRAINT fk_bookings_client  FOREIGN KEY (api_client_id) REFERENCES api_clients(id) ON DELETE SET NULL,
    INDEX idx_bookings_driver_time (driver_id, pickup_datetime, status),
    INDEX idx_bookings_status (status),
    INDEX idx_bookings_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. External Peer Services Registry (Groups 1..9)
CREATE TABLE external_services_registry (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    domain              ENUM('TOUR','HOTEL','RESTAURANT','TAXI') NOT NULL,
    group_code          VARCHAR(10)  NOT NULL UNIQUE,
    group_name          VARCHAR(120) NOT NULL,
    base_url            VARCHAR(255) NOT NULL,
    protocol            ENUM('REST_JSON','REST_XML','SOAP') NOT NULL DEFAULT 'REST_JSON',
    api_key             VARCHAR(160) DEFAULT NULL,
    is_enabled          TINYINT(1)   NOT NULL DEFAULT 1,
    last_health_status  VARCHAR(40)  NOT NULL DEFAULT 'UNKNOWN',
    last_checked_at     DATETIME     DEFAULT NULL,
    created_at          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_registry_domain (domain, is_enabled)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. External Booking Logs (Audit trail for Group 4 as a Consumer)
CREATE TABLE external_booking_logs (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    registry_id       INT UNSIGNED DEFAULT NULL,
    target_group      VARCHAR(10)  NOT NULL,
    local_user_id     INT UNSIGNED DEFAULT NULL,
    booking_type      ENUM('TOUR','HOTEL','RESTAURANT','TAXI') NOT NULL,
    remote_booking_ref VARCHAR(100) DEFAULT NULL,
    http_status       SMALLINT     DEFAULT NULL,
    status            VARCHAR(30)  NOT NULL,
    request_payload   TEXT         DEFAULT NULL,
    response_excerpt  TEXT         DEFAULT NULL,
    created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_extlog_registry FOREIGN KEY (registry_id)   REFERENCES external_services_registry(id) ON DELETE SET NULL,
    CONSTRAINT fk_extlog_user     FOREIGN KEY (local_user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_extlog_type_group (booking_type, target_group)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Visitor & API Usage Statistics Logs
CREATE TABLE visitor_logs (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    api_client_id   INT UNSIGNED DEFAULT NULL,
    consumer_group  VARCHAR(20)  NOT NULL DEFAULT 'WEB',
    endpoint        VARCHAR(200) NOT NULL,
    http_method     VARCHAR(10)  NOT NULL,
    response_code   SMALLINT     NOT NULL,
    latency_ms      INT UNSIGNED NOT NULL DEFAULT 0,
    ip_address      VARCHAR(45)  DEFAULT NULL,
    visited_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_visitor_client FOREIGN KEY (api_client_id) REFERENCES api_clients(id) ON DELETE SET NULL,
    INDEX idx_visitor_group_time (consumer_group, visited_at),
    INDEX idx_visitor_endpoint (endpoint)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
