<?php

return [
    'home' => [
        'methods' => ['GET'],
        'handler' => [$tourController, 'home'],
    ],
    'tours' => [
        'methods' => ['GET'],
        'handler' => [$tourController, 'tours'],
    ],
    'tour-details' => [
        'methods' => ['GET'],
        'handler' => [$tourController, 'show'],
    ],
    'travel-autocomplete' => [
        'methods' => ['GET'],
        'handler' => [$travelController, 'autocomplete'],
    ],
    'fare-quote' => [
        'methods' => ['GET'],
        'handler' => [$travelController, 'quote'],
    ],
    'login' => [
        'methods' => ['GET', 'POST'],
        'handler' => [$authController, ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' ? 'login' : 'showLogin'],
    ],
    'forgot-password' => [
        'methods' => ['GET', 'POST'],
        'handler' => [$authController, ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' ? 'sendPasswordResetLink' : 'showForgotPassword'],
    ],
    'reset-password' => [
        'methods' => ['GET', 'POST'],
        'handler' => [$authController, ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' ? 'resetPassword' : 'showResetPassword'],
    ],
    'register' => [
        'methods' => ['GET', 'POST'],
        'handler' => [$authController, ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' ? 'register' : 'showRegister'],
    ],
    'dashboard' => [
        'methods' => ['GET'],
        'handler' => [$bookingController, 'dashboard'],
        'auth' => true,
    ],
    'notifications' => [
        'methods' => ['GET'],
        'handler' => [$notificationController, 'index'],
        'auth' => true,
    ],
    'notification-open' => [
        'methods' => ['GET'],
        'handler' => [$notificationController, 'open'],
        'auth' => true,
    ],
    'notification-mark-all-read' => [
        'methods' => ['POST'],
        'handler' => [$notificationController, 'markAllRead'],
        'auth' => true,
    ],
    'booking-confirmation' => [
        'methods' => ['GET'],
        'handler' => [$bookingController, 'confirmation'],
        'auth' => true,
    ],
    'receipt' => [
        'methods' => ['GET'],
        'handler' => [$bookingController, 'receipt'],
        'auth' => true,
    ],
    'book-tour' => [
        'methods' => ['POST'],
        'handler' => [$bookingController, 'create'],
        'auth' => true,
    ],
    'checkout' => [
        'methods' => ['GET'],
        'handler' => [$bookingController, 'checkout'],
        'auth' => true,
    ],
    'pay-booking' => [
        'methods' => ['POST'],
        'handler' => [$bookingController, 'pay'],
        'auth' => true,
    ],
    'paystack-callback' => [
        'methods' => ['GET'],
        'handler' => [$bookingController, 'paystackCallback'],
    ],
    'download-receipt' => [
        'methods' => ['GET'],
        'handler' => [$bookingController, 'downloadReceipt'],
        'auth' => true,
    ],
    'admin-dashboard' => [
        'methods' => ['GET'],
        'handler' => [$adminController, 'dashboard'],
        'auth' => true,
        'admin' => true,
    ],
    'admin-tours' => [
        'methods' => ['GET'],
        'handler' => [$adminController, 'tours'],
        'auth' => true,
        'admin' => true,
    ],
    'admin-tour-save' => [
        'methods' => ['POST'],
        'handler' => [$adminController, 'saveTour'],
        'auth' => true,
        'admin' => true,
    ],
    'admin-tour-delete' => [
        'methods' => ['POST'],
        'handler' => [$adminController, 'deleteTour'],
        'auth' => true,
        'admin' => true,
    ],
    'admin-users' => [
        'methods' => ['GET'],
        'handler' => [$adminController, 'users'],
        'auth' => true,
        'admin' => true,
    ],
    'admin-user-role' => [
        'methods' => ['POST'],
        'handler' => [$adminController, 'updateUserRole'],
        'auth' => true,
        'admin' => true,
    ],
    'admin-user-delete' => [
        'methods' => ['POST'],
        'handler' => [$adminController, 'deleteUser'],
        'auth' => true,
        'admin' => true,
    ],
    'admin-bookings' => [
        'methods' => ['GET'],
        'handler' => [$adminController, 'bookings'],
        'auth' => true,
        'admin' => true,
    ],
    'admin-booking-status' => [
        'methods' => ['POST'],
        'handler' => [$adminController, 'updateBookingStatus'],
        'auth' => true,
        'admin' => true,
    ],
    'admin-payments' => [
        'methods' => ['GET'],
        'handler' => [$adminController, 'payments'],
        'auth' => true,
        'admin' => true,
    ],
];
