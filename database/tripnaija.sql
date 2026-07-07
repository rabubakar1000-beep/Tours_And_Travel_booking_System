CREATE DATABASE tripnaija;
USE tripnaija;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fullname VARCHAR(100) NOT NULL,
    username VARCHAR(30) NOT NULL UNIQUE,
    email VARCHAR(120) NOT NULL UNIQUE,
    phone_number VARCHAR(25) NOT NULL,
    gender VARCHAR(30) NOT NULL DEFAULT 'prefer-not-to-say',
    date_of_birth DATE NOT NULL,
    nationality VARCHAR(80) NOT NULL DEFAULT 'Nigerian',
    residential_address VARCHAR(255) NOT NULL,
    state_name VARCHAR(80) NOT NULL,
    city VARCHAR(80) NOT NULL,
    postal_code VARCHAR(20) NOT NULL,
    preferred_departure_location VARCHAR(150) DEFAULT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('user','admin') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE tours (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    departure VARCHAR(150) NOT NULL,
    destination VARCHAR(150) NOT NULL,
    travel_date DATE DEFAULT NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0,
    image VARCHAR(255) DEFAULT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    tour_id INT NOT NULL,
    departure_state VARCHAR(150) DEFAULT NULL,
    destination_state VARCHAR(150) DEFAULT NULL,
    departure_lat DECIMAL(10,7) DEFAULT NULL,
    departure_lng DECIMAL(10,7) DEFAULT NULL,
    destination_lat DECIMAL(10,7) DEFAULT NULL,
    destination_lng DECIMAL(10,7) DEFAULT NULL,
    distance_km DECIMAL(10,2) NOT NULL DEFAULT 0,
    duration_minutes INT NOT NULL DEFAULT 0,
    route_provider VARCHAR(40) NOT NULL DEFAULT 'flight',
    route_source VARCHAR(30) NOT NULL DEFAULT 'calculated',
    fare_rate_per_100km DECIMAL(10,2) NOT NULL DEFAULT 30000.00,
    price_per_seat DECIMAL(10,2) NOT NULL DEFAULT 0,
    departure_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    return_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    seat_number VARCHAR(20) DEFAULT NULL,
    trip_type VARCHAR(20) NOT NULL DEFAULT 'one_way',
    return_date DATE DEFAULT NULL,
    return_time VARCHAR(20) DEFAULT NULL,
    departure_time VARCHAR(20) DEFAULT NULL,
    date DATE NOT NULL,
    persons INT NOT NULL DEFAULT 1,
    total_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    booking_reference VARCHAR(60) NOT NULL UNIQUE,
    notification_email VARCHAR(120) DEFAULT NULL,
    payment_status VARCHAR(30) NOT NULL DEFAULT 'pending',
    status VARCHAR(30) NOT NULL DEFAULT 'pending',
    expires_at DATETIME DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    confirmation_message TEXT DEFAULT NULL,
    confirmation_email_status VARCHAR(30) NOT NULL DEFAULT 'pending',
    confirmation_sent_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_booking_trip_seat (tour_id, seat_number),
    INDEX idx_booking_trip_status_expiry (tour_id, status, payment_status, expires_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (tour_id) REFERENCES tours(id) ON DELETE CASCADE
);

CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    reference VARCHAR(80) NOT NULL UNIQUE,
    amount INT NOT NULL,
    currency VARCHAR(10) NOT NULL DEFAULT 'NGN',
    provider VARCHAR(30) NOT NULL DEFAULT 'simulation',
    status VARCHAR(30) NOT NULL DEFAULT 'pending',
    channel VARCHAR(50) DEFAULT NULL,
    payer_name VARCHAR(120) DEFAULT NULL,
    payer_email VARCHAR(120) DEFAULT NULL,
    paid_at VARCHAR(60) DEFAULT NULL,
    gateway_response TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
);

CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type VARCHAR(40) NOT NULL,
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    action_url VARCHAR(255) DEFAULT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    read_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_notifications_user_read_created (user_id, is_read, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE password_reset_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    email VARCHAR(120) NOT NULL,
    token_hash VARCHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_password_reset_tokens_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_password_reset_tokens_email (email),
    INDEX idx_password_reset_tokens_user_used (user_id, used_at, expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE location_cache (
    id INT AUTO_INCREMENT PRIMARY KEY,
    normalized_name VARCHAR(190) NOT NULL UNIQUE,
    display_name VARCHAR(255) NOT NULL,
    latitude DECIMAL(10,7) NOT NULL,
    longitude DECIMAL(10,7) NOT NULL,
    location_type VARCHAR(30) NOT NULL DEFAULT 'city',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE route_cache (
    id INT AUTO_INCREMENT PRIMARY KEY,
    origin_key VARCHAR(190) NOT NULL,
    destination_key VARCHAR(190) NOT NULL,
    distance_km DECIMAL(10,2) NOT NULL DEFAULT 0,
    duration_minutes INT NOT NULL DEFAULT 0,
    provider VARCHAR(30) NOT NULL DEFAULT 'flight',
    route_source VARCHAR(30) NOT NULL DEFAULT 'calculated',
    response_code INT DEFAULT NULL,
    route_payload MEDIUMTEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_route_pair (origin_key, destination_key)
);

CREATE TABLE route_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    action VARCHAR(40) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'success',
    origin_input VARCHAR(255) DEFAULT NULL,
    destination_input VARCHAR(255) DEFAULT NULL,
    origin_label VARCHAR(255) DEFAULT NULL,
    destination_label VARCHAR(255) DEFAULT NULL,
    distance_km DECIMAL(10,2) DEFAULT NULL,
    duration_minutes INT DEFAULT NULL,
    fare_amount DECIMAL(10,2) DEFAULT NULL,
    provider VARCHAR(40) DEFAULT NULL,
    route_source VARCHAR(30) DEFAULT NULL,
    route_summary VARCHAR(255) DEFAULT NULL,
    request_url TEXT DEFAULT NULL,
    response_code INT DEFAULT NULL,
    response_body MEDIUMTEXT DEFAULT NULL,
    error_message TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_route_logs_created_at (created_at),
    INDEX idx_route_logs_action (action),
    INDEX idx_route_logs_status (status)
);
