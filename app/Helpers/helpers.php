<?php

declare(strict_types=1);

function base_url(string $path = ''): string
{
    $normalized = ltrim($path, '/');
    return rtrim(BASE_URL, '/') . ($normalized !== '' ? '/' . $normalized : '');
}

function route_url(string $page, array $params = []): string
{
    $query = http_build_query(array_merge(['page' => $page], $params));
    return base_url('index.php?' . $query);
}

function redirect(string $page, array $params = []): void
{
    header('Location: ' . route_url($page, $params));
    exit;
}

function redirect_to_url(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    return [
        'id' => (int) $_SESSION['user_id'],
        'fullname' => $_SESSION['fullname'] ?? 'Guest',
        'email' => $_SESSION['email'] ?? '',
        'role' => $_SESSION['role'] ?? 'user',
    ];
}

function tripnaija_logo_markup(int $size = 48): string
{
    static $instance = 0;
    $instance++;
    $size = max(24, min($size, 96));
    $inner = (int) round($size * 0.38);
    $bgId = 'tripnaijaLogoBg-' . $instance;
    $accentId = 'tripnaijaLogoAccent-' . $instance;

    return sprintf(
        '<svg width="%1$d" height="%1$d" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" role="img">
            <defs>
                <linearGradient id="%2$s" x1="10" y1="8" x2="56" y2="58" gradientUnits="userSpaceOnUse">
                    <stop stop-color="#0F172A"/>
                    <stop offset="1" stop-color="#1D4ED8"/>
                </linearGradient>
                <linearGradient id="%3$s" x1="18" y1="20" x2="48" y2="46" gradientUnits="userSpaceOnUse">
                    <stop stop-color="#F8FAFC"/>
                    <stop offset="1" stop-color="#BFDBFE"/>
                </linearGradient>
            </defs>
            <rect x="4" y="4" width="56" height="56" rx="18" fill="url(#%2$s)"/>
            <path d="M16 39.5C25.5 27.5 36.5 21.5 49 18" stroke="url(#%3$s)" stroke-width="4" stroke-linecap="round"/>
            <path d="M22 44.5C30.5 38.5 38.5 35 49 31" stroke="url(#%3$s)" stroke-width="3.2" stroke-linecap="round" opacity="0.88"/>
            <circle cx="46" cy="18.5" r="3.5" fill="#F8FAFC"/>
            <path d="M20 17.5H34L29.5 24H21.5L20 17.5Z" fill="#F8FAFC" opacity="0.95"/>
            <path d="M28 41H40" stroke="#F8FAFC" stroke-width="3.2" stroke-linecap="round"/>
            <path d="M29 48H36" stroke="#F8FAFC" stroke-width="3.2" stroke-linecap="round" opacity="0.92"/>
            <text x="18" y="53" fill="#F8FAFC" font-size="%4$d" font-family="Arial, sans-serif" font-weight="700">TN</text>
        </svg>',
        $size,
        $bgId,
        $accentId,
        $inner
    );
}

function current_user_unread_notification_count(): int
{
    $user = current_user();

    if (!$user) {
        return 0;
    }

    if (!class_exists('Notification')) {
        return 0;
    }

    $notifications = new Notification(get_db_connection());

    return $notifications->countUnreadForUser((int) $user['id']);
}

function current_user_recent_notifications(int $limit = 5): array
{
    $user = current_user();

    if (!$user || !class_exists('Notification')) {
        return [];
    }

    $notifications = new Notification(get_db_connection());

    return $notifications->forUser((int) $user['id'], $limit);
}

function create_user_notification(int $userId, string $type, string $title, string $message, ?string $actionUrl = null): bool
{
    if ($userId <= 0 || !class_exists('Notification')) {
        return false;
    }

    $notifications = new Notification(get_db_connection());

    return $notifications->create([
        'user_id' => $userId,
        'type' => $type,
        'title' => $title,
        'message' => $message,
        'action_url' => $actionUrl,
    ]);
}

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }

    $value = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);

    return $value;
}

function render(string $view, array $data = []): void
{
    $viewFile = BASE_PATH . '/resources/views/' . $view . '.php';

    if (!file_exists($viewFile)) {
        http_response_code(500);
        echo 'View not found: ' . htmlspecialchars($view);
        exit;
    }

    extract($data, EXTR_SKIP);
    $layoutFile = BASE_PATH . '/resources/views/layouts/' . ($data['layout'] ?? 'app') . '.php';

    if (!file_exists($layoutFile)) {
        http_response_code(500);
        echo 'Layout not found.';
        exit;
    }

    require $layoutFile;

    unset($_SESSION['_old_input']);
}

function format_money(float|int|string $amount): string
{
    return '₦' . number_format((float) $amount, 2);
}

function format_booking_date(?string $date): string
{
    $date = trim((string) $date);

    if ($date === '') {
        return 'To be selected';
    }

    $timestamp = strtotime($date);

    return $timestamp !== false ? date('d M Y', $timestamp) : $date;
}

function booking_trip_type_label(?string $tripType): string
{
    return match (strtolower(trim((string) $tripType))) {
        'round_trip' => 'Round Trip (Return)',
        'one_way' => 'One Way',
        default => ucfirst(trim((string) $tripType)),
    };
}

function booking_is_round_trip(?string $tripType): bool
{
    return strtolower(trim((string) $tripType)) === 'round_trip';
}

function app_url_for_page(string $page, array $params = []): string
{
    return app_origin_url() . route_url($page, $params);
}

function app_origin_url(): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    return $scheme . '://' . $host;
}

function flash_input(array $input): void
{
    $_SESSION['_old_input'] = $input;
}

function old_input(string $key, string $default = ''): string
{
    $value = $_SESSION['_old_input'][$key] ?? $default;

    return is_scalar($value) ? trim((string) $value) : $default;
}

function generate_form_token(string $form): string
{
    $token = bin2hex(random_bytes(16));
    $_SESSION['_form_tokens'][$form][$token] = time();

    return $token;
}

function consume_form_token(string $form, string $token): bool
{
    if ($token === '' || empty($_SESSION['_form_tokens'][$form][$token])) {
        return false;
    }

    unset($_SESSION['_form_tokens'][$form][$token]);
    return true;
}

function generate_reference(string $prefix): string
{
    return strtoupper($prefix) . '-' . strtoupper(bin2hex(random_bytes(4))) . '-' . date('YmdHis');
}

function flight_location_aliases(): array
{
    return [
        'abia' => 'Abia',
        'abia state' => 'Abia',
        'adamawa' => 'Adamawa',
        'adamawa state' => 'Adamawa',
        'akwa ibom' => 'Akwa Ibom',
        'akwa ibom state' => 'Akwa Ibom',
        'anambra' => 'Anambra',
        'anambra state' => 'Anambra',
        'bauchi' => 'Bauchi',
        'bauchi state' => 'Bauchi',
        'bayelsa' => 'Bayelsa',
        'bayelsa state' => 'Bayelsa',
        'benue' => 'Benue',
        'benue state' => 'Benue',
        'borno' => 'Borno',
        'borno state' => 'Borno',
        'cross river' => 'Cross River',
        'cross river state' => 'Cross River',
        'delta' => 'Delta',
        'delta state' => 'Delta',
        'ebonyi' => 'Ebonyi',
        'ebonyi state' => 'Ebonyi',
        'edo' => 'Edo',
        'edo state' => 'Edo',
        'ekiti' => 'Ekiti',
        'ekiti state' => 'Ekiti',
        'enugu' => 'Enugu',
        'enugu state' => 'Enugu',
        'abuja' => 'Abuja',
        'abuja fct' => 'Abuja',
        'fct abuja' => 'Abuja',
        'fct' => 'Abuja',
        'federal capital territory' => 'Abuja',
        'federal capital territory abuja' => 'Abuja',
        'gombe' => 'Gombe',
        'gombe state' => 'Gombe',
        'imo' => 'Imo',
        'imo state' => 'Imo',
        'jigawa' => 'Jigawa',
        'jigawa state' => 'Jigawa',
        'kaduna' => 'Kaduna',
        'kaduna state' => 'Kaduna',
        'kano' => 'Kano',
        'kano state' => 'Kano',
        'katsina' => 'Katsina',
        'katsina state' => 'Katsina',
        'kebbi' => 'Kebbi',
        'kebbi state' => 'Kebbi',
        'kogi' => 'Kogi',
        'kogi state' => 'Kogi',
        'kwara' => 'Kwara',
        'kwara state' => 'Kwara',
        'lagos' => 'Lagos',
        'lagos state' => 'Lagos',
        'nasarawa' => 'Nasarawa',
        'nasarawa state' => 'Nasarawa',
        'niger' => 'Niger',
        'niger state' => 'Niger',
        'ogun' => 'Ogun',
        'ogun state' => 'Ogun',
        'ondo' => 'Ondo',
        'ondo state' => 'Ondo',
        'osun' => 'Osun',
        'osun state' => 'Osun',
        'oyo' => 'Oyo',
        'oyo state' => 'Oyo',
        'plateau' => 'Plateau',
        'plateau state' => 'Plateau',
        'port harcourt' => 'Port Harcourt',
        'port harcourt state' => 'Port Harcourt',
        'rivers' => 'Port Harcourt',
        'rivers state' => 'Port Harcourt',
        'sokoto' => 'Sokoto',
        'sokoto state' => 'Sokoto',
        'taraba' => 'Taraba',
        'taraba state' => 'Taraba',
        'yobe' => 'Yobe',
        'yobe state' => 'Yobe',
        'zamfara' => 'Zamfara',
        'zamfara state' => 'Zamfara',
    ];
}

function normalize_flight_location(string $value): string
{
    $normalized = strtolower(trim(preg_replace('/\s+/', ' ', $value)));

    if ($normalized === '') {
        return '';
    }

    return flight_location_aliases()[$normalized] ?? trim($value);
}

function normalize_transport_location_value(string $value): string
{
    $value = strtolower(trim(preg_replace('/\s+/', ' ', $value)));
    $value = str_replace([' airport', ' international airport'], ['', ''], $value);

    return trim($value);
}

function nigerian_states(): array
{
    return [
        'Abia',
        'Adamawa',
        'Akwa Ibom',
        'Anambra',
        'Bauchi',
        'Bayelsa',
        'Benue',
        'Borno',
        'Cross River',
        'Delta',
        'Ebonyi',
        'Edo',
        'Ekiti',
        'Enugu',
        'Federal Capital Territory',
        'Gombe',
        'Imo',
        'Jigawa',
        'Kaduna',
        'Kano',
        'Katsina',
        'Kebbi',
        'Kogi',
        'Kwara',
        'Lagos',
        'Nasarawa',
        'Niger',
        'Ogun',
        'Ondo',
        'Osun',
        'Oyo',
        'Plateau',
        'Rivers',
        'Sokoto',
        'Taraba',
        'Yobe',
        'Zamfara',
    ];
}

function gender_options(): array
{
    return [
        'male' => 'Male',
        'female' => 'Female',
        'non-binary' => 'Non-binary',
        'prefer-not-to-say' => 'Prefer not to say',
    ];
}

function nationality_suggestions(): array
{
    return [
        'Nigerian',
        'Ghanaian',
        'Kenyan',
        'South African',
        'British',
        'American',
        'Canadian',
        'Indian',
        'French',
        'German',
        'Chinese',
        'Emirati',
    ];
}

function major_departure_locations(): array
{
    return [
        'Lagos',
        'Abuja',
        'Port Harcourt',
        'Kano',
        'Enugu',
        'Ibadan',
        'Kaduna',
        'Benin City',
        'Owerri',
        'Calabar',
        'Uyo',
        'Ilorin',
        'Asaba',
        'Murtala Muhammed International Airport',
        'Nnamdi Azikiwe International Airport',
        'Port Harcourt International Airport',
        'Mallam Aminu Kano International Airport',
        'Akanu Ibiam International Airport',
    ];
}

function calculate_transport_fare(float|int|string $distanceKm): float
{
    $distanceKm = max(0, (float) $distanceKm);

    return round(($distanceKm / TRAVEL_DISTANCE_UNIT_KM) * TRAVEL_PRICE_PER_100KM, 2);
}

function transport_fare_formula_label(): string
{
    return '(Distance in KM / 100) × ₦30,000';
}

function normalize_username(string $value): string
{
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9._-]+/', '', $value);
    $value = $value !== null ? substr($value, 0, 30) : '';

    return $value !== null ? $value : '';
}

function is_valid_username(string $value): bool
{
    return (bool) preg_match('/^[a-z0-9](?:[a-z0-9._-]{1,28}[a-z0-9])?$/', $value);
}

function normalize_phone_number(string $value): string
{
    $trimmed = trim($value);

    if ($trimmed === '') {
        return '';
    }

    $normalized = preg_replace('/[^\d+]/', '', $trimmed);

    if ($normalized === null || $normalized === '') {
        return '';
    }

    if (str_starts_with($normalized, '00')) {
        $normalized = '+' . substr($normalized, 2);
    }

    if ($normalized[0] !== '+') {
        $digitsOnly = preg_replace('/\D+/', '', $normalized) ?? '';

        if (str_starts_with($digitsOnly, '0') && strlen($digitsOnly) === 11) {
            return '+234' . substr($digitsOnly, 1);
        }

        if (str_starts_with($digitsOnly, '234')) {
            return '+' . $digitsOnly;
        }

        if ($digitsOnly !== '') {
            return '+' . $digitsOnly;
        }
    }

    return $normalized;
}

function is_valid_phone_number(string $value): bool
{
    return (bool) preg_match('/^\+[1-9]\d{7,14}$/', normalize_phone_number($value));
}

function password_strength_error(string $password): ?string
{
    if (strlen($password) < 8) {
        return 'Password must be at least 8 characters long.';
    }

    if (!preg_match('/[A-Z]/', $password)) {
        return 'Password must include at least one uppercase letter.';
    }

    if (!preg_match('/[a-z]/', $password)) {
        return 'Password must include at least one lowercase letter.';
    }

    if (!preg_match('/\d/', $password)) {
        return 'Password must include at least one number.';
    }

    return null;
}

function transport_seat_map(): array
{
    $rows = range(1, 10);
    $letters = ['A', 'B', 'C', 'D'];
    $seats = [];

    foreach ($rows as $row) {
        foreach ($letters as $letter) {
            $seats[] = $row . $letter;
        }
    }

    return $seats;
}

function trip_seat_capacity(): int
{
    return count(transport_seat_map());
}

function reserved_booking_statuses(): array
{
    return ['pending', 'paid', 'confirmed'];
}

function released_booking_statuses(): array
{
    return ['cancelled', 'expired', 'payment_failed'];
}

function booking_status_releases_seat(string $status): bool
{
    return in_array(strtolower(trim($status)), released_booking_statuses(), true);
}

function booking_reserves_seat(string $status, string $paymentStatus = ''): bool
{
    $normalizedStatus = strtolower(trim($status));
    $normalizedPaymentStatus = strtolower(trim($paymentStatus));

    if (booking_status_releases_seat($normalizedStatus)) {
        return false;
    }

    return in_array($normalizedStatus, reserved_booking_statuses(), true)
        || $normalizedPaymentStatus === 'paid';
}

function format_distance_km(float|int|string $distance): string
{
    return number_format((float) $distance, 1) . ' km';
}

function format_duration_minutes(int|float|string $minutes): string
{
    $minutes = max(0, (int) round((float) $minutes));
    $hours = intdiv($minutes, 60);
    $remainingMinutes = $minutes % 60;

    if ($hours <= 0) {
        return $remainingMinutes . ' mins';
    }

    if ($remainingMinutes === 0) {
        return $hours . ' hrs';
    }

    return $hours . ' hrs ' . $remainingMinutes . ' mins';
}

function paystack_is_configured(): bool
{
    return PAYSTACK_PUBLIC_KEY !== 'pk_test_your_public_key'
        && PAYSTACK_SECRET_KEY !== 'sk_test_your_secret_key';
}

function ensure_directory(string $path): bool
{
    if (is_dir($path)) {
        return true;
    }

    return mkdir($path, 0775, true) || is_dir($path);
}

function append_json_log(string $relativePath, array $payload): bool
{
    $absolutePath = BASE_PATH . '/' . ltrim($relativePath, '/');
    $directory = dirname($absolutePath);

    if (!ensure_directory($directory)) {
        return false;
    }

    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    if ($json === false) {
        return false;
    }

    return file_put_contents($absolutePath, $json . PHP_EOL, FILE_APPEND | LOCK_EX) !== false;
}

function queue_email_notification(string $to, string $subject, string $message): bool
{
    $directory = BASE_PATH . '/storage/mail';

    if (!ensure_directory($directory)) {
        return false;
    }

    $filename = 'mail-' . date('Ymd-His') . '-' . strtolower(bin2hex(random_bytes(6))) . '.txt';
    $payload = implode("\n", [
        'To: ' . $to,
        'Subject: ' . $subject,
        'Queued At: ' . date('Y-m-d H:i:s'),
        '',
        $message,
    ]);

    return file_put_contents($directory . '/' . $filename, $payload) !== false;
}

function deliver_email_notification(string $to, string $subject, string $message): array
{
    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return [
            'status' => 'unavailable',
            'sent_at' => null,
        ];
    }

    $headers = [
        'MIME-Version: 1.0',
        'Content-type: text/plain; charset=UTF-8',
        'From: no-reply@tripnaija.local',
    ];

    if (function_exists('mail') && @mail($to, $subject, $message, implode("\r\n", $headers))) {
        return [
            'status' => 'sent',
            'sent_at' => date('Y-m-d H:i:s'),
        ];
    }

    if (queue_email_notification($to, $subject, $message)) {
        return [
            'status' => 'queued',
            'sent_at' => date('Y-m-d H:i:s'),
        ];
    }

    return [
        'status' => 'failed',
        'sent_at' => null,
    ];
}

function send_email_if_available(string $to, string $subject, string $message): bool
{
    $result = deliver_email_notification($to, $subject, $message);

    return in_array($result['status'], ['sent', 'queued'], true);
}

function is_local_flight_image(string $path): bool
{
    return str_starts_with($path, base_url('public/uploads/flights/'));
}

function delete_local_flight_image(string $path): void
{
    if (!is_local_flight_image($path)) {
        return;
    }

    $relativePath = str_replace(base_url(), '', $path);
    $absolutePath = BASE_PATH . '/' . ltrim($relativePath, '/');

    if (is_file($absolutePath)) {
        @unlink($absolutePath);
    }
}

function upload_flight_image(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [
            'success' => true,
            'path' => null,
            'error' => null,
        ];
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return [
            'success' => false,
            'path' => null,
            'error' => 'Image upload failed. Please try again.',
        ];
    }

    $tmpName = $file['tmp_name'] ?? '';

    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        return [
            'success' => false,
            'path' => null,
            'error' => 'Invalid uploaded image.',
        ];
    }

    $imageInfo = @getimagesize($tmpName);
    $allowedExtensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    if (!$imageInfo || !isset($allowedExtensions[$imageInfo['mime']])) {
        return [
            'success' => false,
            'path' => null,
            'error' => 'Please upload a valid JPG, PNG, WEBP, or GIF image.',
        ];
    }

    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        return [
            'success' => false,
            'path' => null,
            'error' => 'Flight image must be 5MB or smaller.',
        ];
    }

    $uploadDirectory = BASE_PATH . '/public/uploads/flights';

    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0775, true) && !is_dir($uploadDirectory)) {
        return [
            'success' => false,
            'path' => null,
            'error' => 'Unable to create the upload directory.',
        ];
    }

    $filename = 'flight-' . strtolower(bin2hex(random_bytes(8))) . '.' . $allowedExtensions[$imageInfo['mime']];
    $destination = $uploadDirectory . '/' . $filename;

    if (!move_uploaded_file($tmpName, $destination)) {
        return [
            'success' => false,
            'path' => null,
            'error' => 'Unable to save the uploaded image.',
        ];
    }

    return [
        'success' => true,
        'path' => base_url('public/uploads/flights/' . $filename),
        'error' => null,
    ];
}
