<?php

declare(strict_types=1);

function create_database_connection(?string $databaseName = 'tripnaija'): ?mysqli
{
    $host = getenv('DB_HOST') ?: 'localhost';
    $username = getenv('DB_USERNAME') ?: 'root';
    $password = getenv('DB_PASSWORD') ?: '';
    $database = $databaseName ?? '';
    $configuredPort = getenv('DB_PORT');
    $ports = [];

    if (is_string($configuredPort) && trim($configuredPort) !== '') {
        $ports[] = (int) $configuredPort;
    }

    foreach ([3306, 3305] as $fallbackPort) {
        if (!in_array($fallbackPort, $ports, true)) {
            $ports[] = $fallbackPort;
        }
    }

    foreach ($ports as $port) {
        $connection = @new mysqli($host, $username, $password, $database, $port);

        if (!$connection->connect_error) {
            return $connection;
        }
    }

    return $connection ?? null;
}

function get_db_connection(): mysqli
{
    static $connection = null;

    if ($connection instanceof mysqli) {
        return $connection;
    }

    mysqli_report(MYSQLI_REPORT_OFF);

    $connection = create_database_connection('tripnaija');

    if ($connection instanceof mysqli && $connection->connect_errno === 1049) {
        $bootstrap = create_database_connection(null);

        if (!$bootstrap instanceof mysqli || $bootstrap->connect_error) {
            http_response_code(500);
            $message = $bootstrap instanceof mysqli ? $bootstrap->connect_error : 'Unable to create database bootstrap connection.';
            die('Database bootstrap failed: ' . htmlspecialchars($message));
        }

        $bootstrap->query('CREATE DATABASE IF NOT EXISTS tripnaija CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $bootstrap->close();

        $connection = create_database_connection('tripnaija');
    }

    if (!$connection instanceof mysqli || $connection->connect_error) {
        http_response_code(500);
        $message = $connection instanceof mysqli ? $connection->connect_error : 'Unable to establish a database connection.';
        die('Database connection failed: ' . htmlspecialchars($message));
    }

    $connection->set_charset('utf8mb4');

    return $connection;
}

function initialize_database(mysqli $db): void
{
    $queries = [
        "CREATE TABLE IF NOT EXISTS users (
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
            role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS tours (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(150) NOT NULL,
            departure VARCHAR(150) NOT NULL DEFAULT 'Lagos',
            destination VARCHAR(150) NOT NULL,
            travel_date DATE DEFAULT NULL,
            price DECIMAL(10,2) NOT NULL DEFAULT 0,
            image VARCHAR(255) DEFAULT NULL,
            description TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS bookings (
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
            CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_bookings_tour FOREIGN KEY (tour_id) REFERENCES tours(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS payments (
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
            CONSTRAINT fk_payments_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS notifications (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS password_reset_tokens (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS location_cache (
            id INT AUTO_INCREMENT PRIMARY KEY,
            normalized_name VARCHAR(190) NOT NULL UNIQUE,
            display_name VARCHAR(255) NOT NULL,
            latitude DECIMAL(10,7) NOT NULL,
            longitude DECIMAL(10,7) NOT NULL,
            location_type VARCHAR(30) NOT NULL DEFAULT 'city',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS route_cache (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS route_logs (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ];

    foreach ($queries as $query) {
        $db->query($query);
    }

    sync_database_schema($db);
    seed_flights($db);
}

function sync_database_schema(mysqli $db): void
{
    if (!column_exists($db, 'users', 'fullname')) {
        if (column_exists($db, 'users', 'name')) {
            $db->query('ALTER TABLE users CHANGE COLUMN name fullname VARCHAR(100) NOT NULL');
        } else {
            $db->query("ALTER TABLE users ADD COLUMN fullname VARCHAR(100) NOT NULL DEFAULT 'Traveler'");
        }
    }

    if (!column_exists($db, 'users', 'role')) {
        $db->query("ALTER TABLE users ADD COLUMN role ENUM('user', 'admin') NOT NULL DEFAULT 'user'");
    }

    if (!column_exists($db, 'users', 'created_at')) {
        $db->query('ALTER TABLE users ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP');
    }

    if (!column_exists($db, 'users', 'username')) {
        $db->query('ALTER TABLE users ADD COLUMN username VARCHAR(30) NULL AFTER fullname');
    }

    if (!column_exists($db, 'users', 'phone_number')) {
        $db->query("ALTER TABLE users ADD COLUMN phone_number VARCHAR(25) NOT NULL DEFAULT '' AFTER email");
    }

    if (!column_exists($db, 'users', 'gender')) {
        $db->query("ALTER TABLE users ADD COLUMN gender VARCHAR(30) NOT NULL DEFAULT 'prefer-not-to-say' AFTER phone_number");
    }

    if (!column_exists($db, 'users', 'date_of_birth')) {
        $db->query("ALTER TABLE users ADD COLUMN date_of_birth DATE NOT NULL DEFAULT '1990-01-01' AFTER gender");
    }

    if (!column_exists($db, 'users', 'nationality')) {
        $db->query("ALTER TABLE users ADD COLUMN nationality VARCHAR(80) NOT NULL DEFAULT 'Nigerian' AFTER date_of_birth");
    }

    if (!column_exists($db, 'users', 'residential_address')) {
        $db->query("ALTER TABLE users ADD COLUMN residential_address VARCHAR(255) NOT NULL DEFAULT '' AFTER nationality");
    }

    if (!column_exists($db, 'users', 'state_name')) {
        $db->query("ALTER TABLE users ADD COLUMN state_name VARCHAR(80) NOT NULL DEFAULT 'Federal Capital Territory' AFTER residential_address");
    }

    if (!column_exists($db, 'users', 'city')) {
        $db->query("ALTER TABLE users ADD COLUMN city VARCHAR(80) NOT NULL DEFAULT 'Abuja' AFTER state_name");
    }

    if (!column_exists($db, 'users', 'postal_code')) {
        $db->query("ALTER TABLE users ADD COLUMN postal_code VARCHAR(20) NOT NULL DEFAULT '900001' AFTER city");
    }

    if (!column_exists($db, 'users', 'preferred_departure_location')) {
        $db->query('ALTER TABLE users ADD COLUMN preferred_departure_location VARCHAR(150) DEFAULT NULL AFTER postal_code');
    }

    if (!column_exists($db, 'users', 'updated_at')) {
        $db->query('ALTER TABLE users ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at');
    }

    backfill_usernames($db);

    if (!index_exists($db, 'users', 'uniq_users_username') && !index_exists($db, 'users', 'username')) {
        $db->query('CREATE UNIQUE INDEX uniq_users_username ON users (username)');
    }

    $db->query("UPDATE users SET
        phone_number = CASE
            WHEN phone_number IS NULL OR TRIM(phone_number) = '' THEN CONCAT('+2348', LPAD(id, 9, '0'))
            ELSE phone_number
        END,
        residential_address = CASE
            WHEN residential_address IS NULL OR TRIM(residential_address) = '' THEN 'Address to be updated'
            ELSE residential_address
        END,
        state_name = CASE
            WHEN state_name IS NULL OR TRIM(state_name) = '' THEN 'Federal Capital Territory'
            ELSE state_name
        END,
        city = CASE
            WHEN city IS NULL OR TRIM(city) = '' THEN 'Abuja'
            ELSE city
        END,
        postal_code = CASE
            WHEN postal_code IS NULL OR TRIM(postal_code) = '' THEN '900001'
            ELSE postal_code
        END,
        nationality = CASE
            WHEN nationality IS NULL OR TRIM(nationality) = '' THEN 'Nigerian'
            ELSE nationality
        END");

    if (!column_exists($db, 'tours', 'departure')) {
        $db->query("ALTER TABLE tours ADD COLUMN departure VARCHAR(150) NOT NULL DEFAULT 'Lagos' AFTER title");
    }

    if (!column_exists($db, 'tours', 'travel_date')) {
        $db->query('ALTER TABLE tours ADD COLUMN travel_date DATE DEFAULT NULL AFTER destination');
    }

    if (!column_exists($db, 'tours', 'image')) {
        $db->query('ALTER TABLE tours ADD COLUMN image VARCHAR(255) DEFAULT NULL');
    }

    if (!column_exists($db, 'tours', 'description')) {
        $db->query('ALTER TABLE tours ADD COLUMN description TEXT');
    }

    $db->query("UPDATE tours SET departure = 'Abuja' WHERE departure IN ('FCT Abuja', 'Abuja')");
    $db->query("UPDATE tours SET destination = 'Abuja' WHERE destination IN ('FCT Abuja', 'Abuja')");
    $db->query("UPDATE tours SET departure = 'Port Harcourt' WHERE departure IN ('Rivers', 'Port Harcourt')");
    $db->query("UPDATE tours SET destination = 'Port Harcourt' WHERE destination IN ('Rivers', 'Port Harcourt')");
    $db->query("UPDATE tours SET departure = 'Cross River' WHERE departure = 'Calabar'");
    $db->query("UPDATE tours SET destination = 'Cross River' WHERE destination = 'Calabar'");
    $db->query("UPDATE tours SET departure = 'Akwa Ibom' WHERE departure = 'Uyo'");
    $db->query("UPDATE tours SET destination = 'Akwa Ibom' WHERE destination = 'Uyo'");
    $db->query("UPDATE tours SET departure = 'Lagos' WHERE departure IS NULL OR TRIM(departure) = ''");
    $db->query('UPDATE tours SET travel_date = DATE_ADD(CURDATE(), INTERVAL 7 DAY) WHERE travel_date IS NULL');

    if (!column_exists($db, 'bookings', 'departure_state')) {
        $db->query('ALTER TABLE bookings ADD COLUMN departure_state VARCHAR(150) DEFAULT NULL AFTER tour_id');
    }

    if (!column_exists($db, 'bookings', 'destination_state')) {
        $db->query('ALTER TABLE bookings ADD COLUMN destination_state VARCHAR(150) DEFAULT NULL AFTER departure_state');
    }

    if (!column_exists($db, 'bookings', 'date')) {
        $db->query('ALTER TABLE bookings ADD COLUMN date DATE NULL');

        if (column_exists($db, 'bookings', 'travel_date')) {
            $db->query('UPDATE bookings SET date = travel_date WHERE date IS NULL');
        } else {
            $db->query('UPDATE bookings SET date = CURDATE() WHERE date IS NULL');
        }

        $db->query('ALTER TABLE bookings MODIFY COLUMN date DATE NOT NULL');
    }

    if (!column_exists($db, 'bookings', 'departure_lat')) {
        $db->query('ALTER TABLE bookings ADD COLUMN departure_lat DECIMAL(10,7) DEFAULT NULL AFTER destination_state');
    }

    if (!column_exists($db, 'bookings', 'departure_lng')) {
        $db->query('ALTER TABLE bookings ADD COLUMN departure_lng DECIMAL(10,7) DEFAULT NULL AFTER departure_lat');
    }

    if (!column_exists($db, 'bookings', 'destination_lat')) {
        $db->query('ALTER TABLE bookings ADD COLUMN destination_lat DECIMAL(10,7) DEFAULT NULL AFTER departure_lng');
    }

    if (!column_exists($db, 'bookings', 'destination_lng')) {
        $db->query('ALTER TABLE bookings ADD COLUMN destination_lng DECIMAL(10,7) DEFAULT NULL AFTER destination_lat');
    }

    if (!column_exists($db, 'bookings', 'distance_km')) {
        $db->query('ALTER TABLE bookings ADD COLUMN distance_km DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER destination_lng');
    }

    if (!column_exists($db, 'bookings', 'duration_minutes')) {
        $db->query('ALTER TABLE bookings ADD COLUMN duration_minutes INT NOT NULL DEFAULT 0 AFTER distance_km');
    }

    if (!column_exists($db, 'bookings', 'route_provider')) {
        $db->query("ALTER TABLE bookings ADD COLUMN route_provider VARCHAR(40) NOT NULL DEFAULT 'flight' AFTER duration_minutes");
    }

    if (!column_exists($db, 'bookings', 'route_source')) {
        $db->query("ALTER TABLE bookings ADD COLUMN route_source VARCHAR(30) NOT NULL DEFAULT 'calculated' AFTER route_provider");
    }

    if (!column_exists($db, 'bookings', 'fare_rate_per_100km')) {
        $db->query("ALTER TABLE bookings ADD COLUMN fare_rate_per_100km DECIMAL(10,2) NOT NULL DEFAULT 30000.00 AFTER route_source");
    }

    if (!column_exists($db, 'bookings', 'price_per_seat')) {
        $db->query('ALTER TABLE bookings ADD COLUMN price_per_seat DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER fare_rate_per_100km');
    }

    if (!column_exists($db, 'bookings', 'departure_amount')) {
        $db->query('ALTER TABLE bookings ADD COLUMN departure_amount DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER price_per_seat');
    }

    if (!column_exists($db, 'bookings', 'return_amount')) {
        $db->query('ALTER TABLE bookings ADD COLUMN return_amount DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER departure_amount');
    }

    if (!column_exists($db, 'bookings', 'seat_number')) {
        $db->query('ALTER TABLE bookings ADD COLUMN seat_number VARCHAR(20) DEFAULT NULL AFTER return_amount');
    }

    if (!column_exists($db, 'bookings', 'trip_type')) {
        $db->query("ALTER TABLE bookings ADD COLUMN trip_type VARCHAR(20) NOT NULL DEFAULT 'one_way' AFTER seat_number");
    }

    if (!column_exists($db, 'bookings', 'return_date')) {
        $db->query('ALTER TABLE bookings ADD COLUMN return_date DATE DEFAULT NULL AFTER trip_type');
    }

    if (!column_exists($db, 'bookings', 'return_time')) {
        $db->query('ALTER TABLE bookings ADD COLUMN return_time VARCHAR(20) DEFAULT NULL AFTER return_date');
    }

    if (!column_exists($db, 'bookings', 'departure_time')) {
        $db->query('ALTER TABLE bookings ADD COLUMN departure_time VARCHAR(20) DEFAULT NULL AFTER return_time');
    }

    if (!column_exists($db, 'bookings', 'persons')) {
        $db->query('ALTER TABLE bookings ADD COLUMN persons INT NOT NULL DEFAULT 1');
    }

    if (!column_exists($db, 'bookings', 'total_amount')) {
        $db->query('ALTER TABLE bookings ADD COLUMN total_amount DECIMAL(10,2) NOT NULL DEFAULT 0');
    }

    if (!column_exists($db, 'bookings', 'booking_reference')) {
        $db->query('ALTER TABLE bookings ADD COLUMN booking_reference VARCHAR(60) DEFAULT NULL');
        $db->query("UPDATE bookings SET booking_reference = CONCAT('TRP-LEGACY-', id) WHERE booking_reference IS NULL");
        $db->query('ALTER TABLE bookings MODIFY booking_reference VARCHAR(60) NOT NULL');
        $db->query('ALTER TABLE bookings ADD UNIQUE KEY uniq_booking_reference (booking_reference)');
    }

    if (!column_exists($db, 'bookings', 'notification_email')) {
        $db->query('ALTER TABLE bookings ADD COLUMN notification_email VARCHAR(120) DEFAULT NULL AFTER booking_reference');
    }

    if (!column_exists($db, 'bookings', 'payment_status')) {
        $db->query("ALTER TABLE bookings ADD COLUMN payment_status VARCHAR(30) NOT NULL DEFAULT 'pending'");
    }

    if (!column_exists($db, 'bookings', 'status')) {
        $db->query("ALTER TABLE bookings ADD COLUMN status VARCHAR(30) NOT NULL DEFAULT 'confirmed'");
    }

    if (!column_exists($db, 'bookings', 'expires_at')) {
        $db->query('ALTER TABLE bookings ADD COLUMN expires_at DATETIME DEFAULT NULL AFTER status');
    }

    if (!column_exists($db, 'bookings', 'notes')) {
        $db->query('ALTER TABLE bookings ADD COLUMN notes TEXT DEFAULT NULL');
    }

    if (!column_exists($db, 'bookings', 'confirmation_message')) {
        $db->query('ALTER TABLE bookings ADD COLUMN confirmation_message TEXT DEFAULT NULL');
    }

    if (!column_exists($db, 'bookings', 'confirmation_email_status')) {
        $db->query("ALTER TABLE bookings ADD COLUMN confirmation_email_status VARCHAR(30) NOT NULL DEFAULT 'pending'");
    }

    if (!column_exists($db, 'bookings', 'confirmation_sent_at')) {
        $db->query('ALTER TABLE bookings ADD COLUMN confirmation_sent_at DATETIME DEFAULT NULL');
    }

    $db->query("UPDATE bookings b
                INNER JOIN tours t ON t.id = b.tour_id
                SET b.departure_state = COALESCE(NULLIF(b.departure_state, ''), t.departure),
                    b.destination_state = COALESCE(NULLIF(b.destination_state, ''), t.destination)
                WHERE b.departure_state IS NULL
                   OR TRIM(b.departure_state) = ''
                   OR b.destination_state IS NULL
                   OR TRIM(b.destination_state) = ''");

    $db->query("UPDATE bookings SET departure_state = 'Abuja' WHERE departure_state IN ('FCT Abuja', 'Abuja')");
    $db->query("UPDATE bookings SET destination_state = 'Abuja' WHERE destination_state IN ('FCT Abuja', 'Abuja')");
    $db->query("UPDATE bookings SET departure_state = 'Port Harcourt' WHERE departure_state IN ('Rivers', 'Port Harcourt')");
    $db->query("UPDATE bookings SET destination_state = 'Port Harcourt' WHERE destination_state IN ('Rivers', 'Port Harcourt')");
    $db->query("UPDATE bookings SET seat_number = NULL WHERE seat_number = ''");
    $db->query("UPDATE bookings SET trip_type = CASE
                    WHEN return_date IS NOT NULL THEN 'round_trip'
                    ELSE 'one_way'
                END
                WHERE trip_type IS NULL OR TRIM(trip_type) = '' OR trip_type NOT IN ('one_way', 'round_trip')");
    $db->query("UPDATE bookings SET return_date = NULL WHERE return_date = ''");
    $db->query("UPDATE bookings SET return_time = NULL WHERE return_time = ''");
    $db->query("UPDATE bookings SET departure_time = NULL WHERE departure_time = ''");
    $db->query("UPDATE bookings SET payment_status = 'pending' WHERE payment_status IS NULL OR payment_status = '' OR payment_status = 'unpaid'");
    $db->query("UPDATE bookings SET status = 'pending' WHERE status IS NULL OR status = ''");
    $db->query("UPDATE bookings SET fare_rate_per_100km = 30000.00 WHERE fare_rate_per_100km IS NULL OR fare_rate_per_100km = 0");
    $db->query("UPDATE bookings
                SET route_provider = CASE
                        WHEN route_provider IS NULL OR TRIM(route_provider) = '' THEN 'legacy'
                        ELSE route_provider
                    END,
                    route_source = CASE
                        WHEN route_source IS NULL OR TRIM(route_source) = '' THEN 'legacy'
                        ELSE route_source
                    END");
    $db->query("UPDATE bookings
                SET price_per_seat = ROUND((distance_km / 100) * 30000, 2),
                    departure_amount = ROUND(((distance_km / 100) * 30000) * persons, 2),
                    return_amount = CASE
                        WHEN trip_type = 'round_trip' THEN ROUND(((distance_km / 100) * 30000) * persons, 2)
                        ELSE 0
                    END,
                    total_amount = ROUND((((distance_km / 100) * 30000) * persons) * CASE
                        WHEN trip_type = 'round_trip' THEN 2
                        ELSE 1
                    END, 2)
                WHERE distance_km > 0
                  AND payment_status <> 'paid'");

    $db->query("UPDATE bookings
                SET confirmation_email_status = 'queued'
                WHERE confirmation_email_status = 'failed'
                  AND notification_email IS NOT NULL
                  AND TRIM(notification_email) <> ''
                  AND confirmation_sent_at IS NULL");

    $db->query("UPDATE bookings
                SET seat_number = NULL,
                    expires_at = NULL
                WHERE status IN ('cancelled', 'expired', 'payment_failed')");

    $db->query("UPDATE bookings
                SET expires_at = DATE_ADD(created_at, INTERVAL " . BOOKING_HOLD_MINUTES . " MINUTE)
                WHERE seat_number IS NOT NULL
                  AND TRIM(seat_number) <> ''
                  AND status = 'pending'
                  AND COALESCE(payment_status, 'pending') IN ('pending', 'unpaid')
                  AND expires_at IS NULL");

    if (index_exists($db, 'bookings', 'uniq_booking_route_seat')) {
        $db->query('DROP INDEX uniq_booking_route_seat ON bookings');
    }

    if (!index_exists($db, 'bookings', 'uniq_booking_trip_seat')) {
        $db->query('CREATE UNIQUE INDEX uniq_booking_trip_seat ON bookings (tour_id, seat_number)');
    }

    if (!index_exists($db, 'bookings', 'idx_booking_trip_status_expiry')) {
        $db->query('CREATE INDEX idx_booking_trip_status_expiry ON bookings (tour_id, status, payment_status, expires_at)');
    }

    $db->query("CREATE TABLE IF NOT EXISTS payments (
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
        CONSTRAINT fk_payments_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    if (!column_exists($db, 'payments', 'provider')) {
        $db->query("ALTER TABLE payments ADD COLUMN provider VARCHAR(30) NOT NULL DEFAULT 'simulation'");
    }

    if (!column_exists($db, 'payments', 'payer_name')) {
        $db->query('ALTER TABLE payments ADD COLUMN payer_name VARCHAR(120) DEFAULT NULL');
    }

    if (!column_exists($db, 'payments', 'payer_email')) {
        $db->query('ALTER TABLE payments ADD COLUMN payer_email VARCHAR(120) DEFAULT NULL');
    }

    $db->query("UPDATE payments SET provider = 'simulation' WHERE provider IS NULL OR TRIM(provider) = ''");

    $db->query("CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        type VARCHAR(40) NOT NULL,
        title VARCHAR(150) NOT NULL,
        message TEXT NOT NULL,
        action_url VARCHAR(255) DEFAULT NULL,
        is_read TINYINT(1) NOT NULL DEFAULT 0,
        read_at DATETIME DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_notifications_user_read_created (user_id, is_read, created_at),
        CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    if (!column_exists($db, 'notifications', 'action_url')) {
        $db->query('ALTER TABLE notifications ADD COLUMN action_url VARCHAR(255) DEFAULT NULL AFTER message');
    }

    if (!column_exists($db, 'notifications', 'is_read')) {
        $db->query('ALTER TABLE notifications ADD COLUMN is_read TINYINT(1) NOT NULL DEFAULT 0 AFTER action_url');
    }

    if (!column_exists($db, 'notifications', 'read_at')) {
        $db->query('ALTER TABLE notifications ADD COLUMN read_at DATETIME DEFAULT NULL AFTER is_read');
    }

    if (!index_exists($db, 'notifications', 'idx_notifications_user_read_created')) {
        $db->query('CREATE INDEX idx_notifications_user_read_created ON notifications (user_id, is_read, created_at)');
    }

    $db->query("CREATE TABLE IF NOT EXISTS password_reset_tokens (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        email VARCHAR(120) NOT NULL,
        token_hash VARCHAR(64) NOT NULL UNIQUE,
        expires_at DATETIME NOT NULL,
        used_at DATETIME DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_password_reset_tokens_email (email),
        INDEX idx_password_reset_tokens_user_used (user_id, used_at, expires_at),
        CONSTRAINT fk_password_reset_tokens_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    if (!column_exists($db, 'password_reset_tokens', 'used_at')) {
        $db->query('ALTER TABLE password_reset_tokens ADD COLUMN used_at DATETIME DEFAULT NULL AFTER expires_at');
    }

    if (!index_exists($db, 'password_reset_tokens', 'idx_password_reset_tokens_email')) {
        $db->query('CREATE INDEX idx_password_reset_tokens_email ON password_reset_tokens (email)');
    }

    if (!index_exists($db, 'password_reset_tokens', 'idx_password_reset_tokens_user_used')) {
        $db->query('CREATE INDEX idx_password_reset_tokens_user_used ON password_reset_tokens (user_id, used_at, expires_at)');
    }

    $db->query("CREATE TABLE IF NOT EXISTS location_cache (
        id INT AUTO_INCREMENT PRIMARY KEY,
        normalized_name VARCHAR(190) NOT NULL UNIQUE,
        display_name VARCHAR(255) NOT NULL,
        latitude DECIMAL(10,7) NOT NULL,
        longitude DECIMAL(10,7) NOT NULL,
        location_type VARCHAR(30) NOT NULL DEFAULT 'city',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $db->query("CREATE TABLE IF NOT EXISTS route_cache (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    if (!column_exists($db, 'route_cache', 'route_source')) {
        $db->query("ALTER TABLE route_cache ADD COLUMN route_source VARCHAR(30) NOT NULL DEFAULT 'calculated' AFTER provider");
    }

    if (!column_exists($db, 'route_cache', 'response_code')) {
        $db->query('ALTER TABLE route_cache ADD COLUMN response_code INT DEFAULT NULL AFTER route_source');
    }

    if (!column_exists($db, 'route_cache', 'route_payload')) {
        $db->query('ALTER TABLE route_cache ADD COLUMN route_payload MEDIUMTEXT DEFAULT NULL AFTER response_code');
    }

    $db->query("DELETE FROM route_cache WHERE provider = 'fallback' OR route_source = 'fallback'");
    $db->query("DELETE FROM route_cache WHERE provider IS NULL OR TRIM(provider) = '' OR provider <> 'flight'");
    $db->query("UPDATE route_cache SET provider = 'flight' WHERE provider IS NULL OR TRIM(provider) = ''");
    $db->query("UPDATE route_cache SET route_source = 'calculated' WHERE route_source IS NULL OR TRIM(route_source) = ''");

    $db->query("CREATE TABLE IF NOT EXISTS route_logs (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    seed_admin_account($db);
}

function column_exists(mysqli $db, string $table, string $column): bool
{
    $table = $db->real_escape_string($table);
    $column = $db->real_escape_string($column);
    $result = $db->query("SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");

    if (!$result) {
        return false;
    }

    return $result->num_rows > 0;
}

function index_exists(mysqli $db, string $table, string $index): bool
{
    $table = $db->real_escape_string($table);
    $index = $db->real_escape_string($index);
    $result = $db->query("SHOW INDEX FROM `{$table}` WHERE Key_name = '{$index}'");

    if (!$result) {
        return false;
    }

    return $result->num_rows > 0;
}

function normalize_username_for_db(string $value): string
{
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9._-]+/', '', $value);
    $value = $value !== null ? substr($value, 0, 30) : '';

    return $value !== null ? $value : '';
}

function build_username_base(array $user): string
{
    $username = normalize_username_for_db((string) ($user['username'] ?? ''));

    if ($username !== '') {
        return $username;
    }

    $email = strtolower(trim((string) ($user['email'] ?? '')));

    if ($email !== '' && str_contains($email, '@')) {
        $emailBase = explode('@', $email)[0] ?? '';
        $emailBase = normalize_username_for_db($emailBase);

        if ($emailBase !== '') {
            return $emailBase;
        }
    }

    $fullname = strtolower(trim((string) ($user['fullname'] ?? 'traveler')));
    $fullname = preg_replace('/[^a-z0-9]+/', '', $fullname);

    return $fullname !== null && $fullname !== '' ? $fullname : 'traveler';
}

function backfill_usernames(mysqli $db): void
{
    $result = $db->query('SELECT id, fullname, username, email FROM users ORDER BY id ASC');

    if (!$result) {
        return;
    }

    $seen = [];

    while ($row = $result->fetch_assoc()) {
        $base = build_username_base($row);
        $candidate = $base;
        $suffix = 1;

        while ($candidate === '' || isset($seen[$candidate])) {
            $suffixText = (string) $suffix;
            $candidate = substr($base, 0, max(1, 30 - strlen($suffixText))) . $suffixText;
            $suffix++;
        }

        $seen[$candidate] = true;

        if ((string) ($row['username'] ?? '') === $candidate) {
            continue;
        }

        $statement = $db->prepare('UPDATE users SET username = ? WHERE id = ?');

        if (!$statement) {
            continue;
        }

        $id = (int) $row['id'];
        $statement->bind_param('si', $candidate, $id);
        $statement->execute();
        $statement->close();
    }
}

function seed_admin_account(mysqli $db): void
{
    $account = [
        'fullname' => 'TripNaija Admin',
        'username' => 'tripnaijaadmin',
        'email' => 'admin@tripnaija.com',
        'phone_number' => '+2348000000000',
        'gender' => 'prefer-not-to-say',
        'date_of_birth' => '1990-01-01',
        'nationality' => 'Nigerian',
        'residential_address' => 'TripNaija HQ',
        'state_name' => 'Federal Capital Territory',
        'city' => 'Abuja',
        'postal_code' => '900001',
        'preferred_departure_location' => 'Abuja',
        'password' => password_hash('admin123', PASSWORD_DEFAULT),
        'role' => 'admin',
    ];

    $existingStatement = $db->prepare('SELECT id FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1');

    if (!$existingStatement) {
        return;
    }

    $existingStatement->bind_param('s', $account['email']);
    $existingStatement->execute();
    $result = $existingStatement->get_result();
    $existingUser = $result ? $result->fetch_assoc() : null;
    $existingStatement->close();

    if ($existingUser) {
        $updateStatement = $db->prepare(
            'UPDATE users
             SET fullname = ?, username = ?, password = ?, role = ?, email = ?, phone_number = ?, gender = ?, date_of_birth = ?, nationality = ?, residential_address = ?, state_name = ?, city = ?, postal_code = ?, preferred_departure_location = ?
             WHERE id = ?'
        );

        if (!$updateStatement) {
            return;
        }

        $id = (int) $existingUser['id'];
        $fullname = $account['fullname'];
        $username = $account['username'];
        $password = $account['password'];
        $role = $account['role'];
        $email = $account['email'];
        $phoneNumber = $account['phone_number'];
        $gender = $account['gender'];
        $dateOfBirth = $account['date_of_birth'];
        $nationality = $account['nationality'];
        $residentialAddress = $account['residential_address'];
        $stateName = $account['state_name'];
        $city = $account['city'];
        $postalCode = $account['postal_code'];
        $preferredDepartureLocation = $account['preferred_departure_location'];
        $updateStatement->bind_param(
            'ssssssssssssssi',
            $fullname,
            $username,
            $password,
            $role,
            $email,
            $phoneNumber,
            $gender,
            $dateOfBirth,
            $nationality,
            $residentialAddress,
            $stateName,
            $city,
            $postalCode,
            $preferredDepartureLocation,
            $id
        );
        $updateStatement->execute();
        $updateStatement->close();
        return;
    }

    $insertStatement = $db->prepare(
        'INSERT INTO users (
            fullname,
            username,
            email,
            phone_number,
            gender,
            date_of_birth,
            nationality,
            residential_address,
            state_name,
            city,
            postal_code,
            preferred_departure_location,
            password,
            role
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );

    if (!$insertStatement) {
        return;
    }

    $fullname = $account['fullname'];
    $username = $account['username'];
    $email = $account['email'];
    $phoneNumber = $account['phone_number'];
    $gender = $account['gender'];
    $dateOfBirth = $account['date_of_birth'];
    $nationality = $account['nationality'];
    $residentialAddress = $account['residential_address'];
    $stateName = $account['state_name'];
    $city = $account['city'];
    $postalCode = $account['postal_code'];
    $preferredDepartureLocation = $account['preferred_departure_location'];
    $password = $account['password'];
    $role = $account['role'];
    $insertStatement->bind_param(
        'ssssssssssssss',
        $fullname,
        $username,
        $email,
        $phoneNumber,
        $gender,
        $dateOfBirth,
        $nationality,
        $residentialAddress,
        $stateName,
        $city,
        $postalCode,
        $preferredDepartureLocation,
        $password,
        $role
    );
    $insertStatement->execute();
    $insertStatement->close();
}

function seed_flights(mysqli $db): void
{
    $seedFlights = [
        ['Sunrise Shuttle', 'Lagos', 'Abuja', date('Y-m-d', strtotime('+12 days')), 98500, 'https://images.unsplash.com/photo-1436491865332-7a61a109cc05?auto=format&fit=crop&w=900&q=80', 'Morning domestic shuttle with fast boarding, cabin refreshment, and strong same-day turnaround for busy travelers.'],
        ['Capital Connector', 'Abuja', 'Port Harcourt', date('Y-m-d', strtotime('+14 days')), 112000, 'https://images.unsplash.com/photo-1517479149777-5f3b1511d5ad?auto=format&fit=crop&w=900&q=80', 'Business-friendly route with streamlined check-in and reliable timing for capital-to-south travel.'],
        ['Atlantic Hop', 'Port Harcourt', 'Lagos', date('Y-m-d', strtotime('+15 days')), 106500, 'https://images.unsplash.com/photo-1529074963764-98f45c47344b?auto=format&fit=crop&w=900&q=80', 'Fast afternoon hop for travelers returning to Lagos or connecting onward through the commercial hub.'],
        ['Northern Link', 'Kano', 'Lagos', date('Y-m-d', strtotime('+16 days')), 118000, 'https://images.unsplash.com/photo-1504198453319-5ce911bafcde?auto=format&fit=crop&w=900&q=80', 'Cross-country route designed for family trips, trade missions, and flexible baggage handling.'],
        ['Heritage Air', 'Enugu', 'Abuja', date('Y-m-d', strtotime('+17 days')), 94500, 'https://images.unsplash.com/photo-1502920917128-1aa500764b8a?auto=format&fit=crop&w=900&q=80', 'Comfort-focused flight package ideal for conferences, official travel, and short city stays.'],
        ['Coastal Breeze', 'Cross River', 'Lagos', date('Y-m-d', strtotime('+18 days')), 123000, 'https://images.unsplash.com/photo-1540339832862-474599807836?auto=format&fit=crop&w=900&q=80', 'Direct domestic route with premium boarding support and family-friendly airport pacing.'],
        ['Savannah Express', 'Kaduna', 'Abuja', date('Y-m-d', strtotime('+19 days')), 76500, 'https://images.unsplash.com/photo-1500462918059-b1a0cb512f1d?auto=format&fit=crop&w=900&q=80', 'Short-haul executive flight package for quick northern and central Nigeria turnarounds.'],
        ['Rainforest Return', 'Akwa Ibom', 'Abuja', date('Y-m-d', strtotime('+20 days')), 108000, 'https://images.unsplash.com/photo-1494412519320-aa613dfb7738?auto=format&fit=crop&w=900&q=80', 'Balanced comfort and value package with streamlined departure for leisure and corporate flyers.'],
        ['Arewa Connect', 'Katsina', 'Lagos', date('Y-m-d', strtotime('+21 days')), 127500, 'https://images.unsplash.com/photo-1500530855697-b586d89ba3ee?auto=format&fit=crop&w=900&q=80', 'Long-haul domestic option built for northern commerce, relocation journeys, and efficient baggage support.'],
        ['Desert Link', 'Jigawa', 'Abuja', date('Y-m-d', strtotime('+22 days')), 101000, 'https://images.unsplash.com/photo-1464037866556-6812c9d1c72e?auto=format&fit=crop&w=900&q=80', 'Steady midweek service connecting Jigawa travelers to the capital with easy morning schedules.'],
        ['Savanna Gateway', 'Adamawa', 'Lagos', date('Y-m-d', strtotime('+23 days')), 132000, 'https://images.unsplash.com/photo-1474302770737-173ee21bab63?auto=format&fit=crop&w=900&q=80', 'Extended domestic route with traveler-first support for business, relocation, and family visits.'],
        ['Emerald Corridor', 'Bauchi', 'Port Harcourt', date('Y-m-d', strtotime('+24 days')), 121500, 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=900&q=80', 'North-east to south-south corridor with balanced pricing and reliable afternoon departures.'],
        ['Lakefront Service', 'Borno', 'Abuja', date('Y-m-d', strtotime('+25 days')), 109500, 'https://images.unsplash.com/photo-1444927714506-8492d94b4e3d?auto=format&fit=crop&w=900&q=80', 'Structured capital access for public sector travel, family movement, and time-sensitive bookings.'],
        ['Southwest Star', 'Osun', 'Abuja', date('Y-m-d', strtotime('+26 days')), 91500, 'https://images.unsplash.com/photo-1500534314209-a25ddb2bd429?auto=format&fit=crop&w=900&q=80', 'Smooth southwest-to-capital route that works well for short notice meetings and weekend returns.'],
        ['Central Pulse', 'Niger', 'Lagos', date('Y-m-d', strtotime('+27 days')), 96800, 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?auto=format&fit=crop&w=900&q=80', 'Efficient mid-range service pairing comfortable pricing with a mobile-friendly booking and confirmation flow.'],
    ];

    $statement = $db->prepare(
        'INSERT INTO tours (title, departure, destination, travel_date, price, image, description) VALUES (?, ?, ?, ?, ?, ?, ?)'
    );

    if (!$statement) {
        return;
    }

    $existingFlights = [];
    $existingResult = $db->query('SELECT title, departure, destination FROM tours');

    if ($existingResult) {
        while ($row = $existingResult->fetch_assoc()) {
            $existingFlights[] = strtolower(trim((string) $row['title'])) . '|' . strtolower(trim((string) $row['departure'])) . '|' . strtolower(trim((string) $row['destination']));
        }
    }

    foreach ($seedFlights as [$title, $departure, $destination, $travelDate, $price, $image, $description]) {
        $key = strtolower($title) . '|' . strtolower($departure) . '|' . strtolower($destination);

        if (in_array($key, $existingFlights, true)) {
            continue;
        }

        $statement->bind_param('ssssdss', $title, $departure, $destination, $travelDate, $price, $image, $description);
        $statement->execute();
    }

    $statement->close();
}
