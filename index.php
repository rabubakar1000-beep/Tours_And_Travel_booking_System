<?php

declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/app/Helpers/helpers.php';
require_once __DIR__ . '/app/Middleware/AuthMiddleware.php';
require_once __DIR__ . '/app/Models/User.php';
require_once __DIR__ . '/app/Models/Tour.php';
require_once __DIR__ . '/app/Models/Booking.php';
require_once __DIR__ . '/app/Models/Payment.php';
require_once __DIR__ . '/app/Models/Notification.php';
require_once __DIR__ . '/app/Models/PasswordResetToken.php';
require_once __DIR__ . '/app/Services/PaystackService.php';
require_once __DIR__ . '/app/Services/TravelRouteService.php';
require_once __DIR__ . '/app/Controllers/AuthController.php';
require_once __DIR__ . '/app/Controllers/TourController.php';
require_once __DIR__ . '/app/Controllers/TravelController.php';
require_once __DIR__ . '/app/Controllers/BookingController.php';
require_once __DIR__ . '/app/Controllers/NotificationController.php';
require_once __DIR__ . '/app/Controllers/AdminController.php';

$page = $_GET['page'] ?? 'home';
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

$db = get_db_connection();
initialize_database($db);

$authController = new AuthController($db);
$tourController = new TourController($db);
$travelController = new TravelController($db);
$bookingController = new BookingController($db);
$notificationController = new NotificationController($db);
$adminController = new AdminController($db);

$routes = require __DIR__ . '/routes/web.php';

if (!isset($routes[$page])) {
    http_response_code(404);
    render('layouts/error', [
        'title' => 'Page Not Found',
        'code' => 404,
        'message' => 'The page you are looking for could not be found.',
    ]);
    exit;
}

$route = $routes[$page];

if (!in_array($method, $route['methods'], true)) {
    http_response_code(405);
    render('layouts/error', [
        'title' => 'Method Not Allowed',
        'code' => 405,
        'message' => 'That action is not available on this page.',
    ]);
    exit;
}

if (!empty($route['auth'])) {
    require_auth();
}

if (!empty($route['admin'])) {
    require_admin();
}

[$controller, $action] = $route['handler'];
$controller->$action();
