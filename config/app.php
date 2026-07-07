<?php

declare(strict_types=1);

function detect_base_url(): string
{
    $configuredBaseUrl = getenv('BASE_URL');

    if (is_string($configuredBaseUrl) && trim($configuredBaseUrl) !== '') {
        return '/' . trim(trim($configuredBaseUrl), '/');
    }

    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $basePath = str_replace('\\', '/', dirname($scriptName));

    if ($basePath === '/' || $basePath === '\\' || $basePath === '.') {
        return '';
    }

    return rtrim($basePath, '/');
}

define('APP_NAME', 'TripNaija');
define('BASE_PATH', __DIR__ . '/..');
define('BASE_URL', detect_base_url());
define('PAYSTACK_PUBLIC_KEY', getenv('PAYSTACK_PUBLIC_KEY') ?: 'pk_test_your_public_key');
define('PAYSTACK_SECRET_KEY', getenv('PAYSTACK_SECRET_KEY') ?: 'sk_test_your_secret_key');
define('TRAVEL_PRICE_PER_100KM', 30000.0);
define('TRAVEL_DISTANCE_UNIT_KM', 100.0);
define('BOOKING_HOLD_MINUTES', max(5, (int) (getenv('BOOKING_HOLD_MINUTES') ?: 20)));
define('PASSWORD_RESET_TOKEN_MINUTES', max(15, (int) (getenv('PASSWORD_RESET_TOKEN_MINUTES') ?: 60)));
define('TRAVEL_GEOCODER_URL', getenv('TRAVEL_GEOCODER_URL') ?: 'https://nominatim.openstreetmap.org/search');
