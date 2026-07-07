<?php

declare(strict_types=1);

class BookingController
{
    private const LEAVING_TIMES = ['8AM', '11AM', '4PM', '8PM'];

    private Booking $bookings;
    private Tour $tours;
    private Payment $payments;
    private Notification $notifications;
    private TravelRouteService $travelRoutes;
    private PaystackService $paystack;

    public function __construct(private mysqli $db)
    {
        $this->bookings = new Booking($db);
        $this->tours = new Tour($db);
        $this->payments = new Payment($db);
        $this->notifications = new Notification($db);
        $this->travelRoutes = new TravelRouteService($db);
        $this->paystack = new PaystackService();
    }

    public function dashboard(): void
    {
        $this->bookings->purgeExpiredReservations();

        $user = current_user();
        $userId = (int) ($user['id'] ?? 0);

        render('dashboard/index', [
            'title' => 'Dashboard',
            'user' => $user,
            'bookings' => $this->bookings->getByUser($userId),
            'stats' => $this->bookings->getStatsForUser($userId),
            'notificationCount' => current_user_unread_notification_count(),
            'recentNotifications' => current_user_recent_notifications(5),
            'message' => flash('message'),
            'error' => flash('error'),
        ]);
    }

    public function create(): void
    {
        $user = current_user();
        $tourId = (int) ($_POST['tour_id'] ?? 0);
        $tripType = trim($_POST['trip_type'] ?? 'one_way');
        $departureInput = trim($_POST['departure'] ?? '');
        $destinationInput = trim($_POST['destination'] ?? '');
        $date = trim($_POST['date'] ?? '');
        $returnDate = trim($_POST['return_date'] ?? '');
        $returnTimeInput = trim($_POST['return_time'] ?? '');
        $persons = max(1, (int) ($_POST['persons'] ?? 1));
        $notificationEmail = trim($_POST['notification_email'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        $token = trim($_POST['form_token'] ?? '');
        $tour = $this->tours->find($tourId);
        $formInput = [
            'trip_type' => $tripType,
            'departure' => $departureInput,
            'destination' => $destinationInput,
            'date' => $date,
            'return_date' => $returnDate,
            'return_time' => $returnTimeInput,
            'persons' => (string) $persons,
            'notification_email' => $notificationEmail,
            'notes' => $notes,
        ];

        if (!consume_form_token('booking', $token)) {
            flash('error', 'This booking form was already submitted. Please review your existing reservation.');
            redirect('dashboard');
        }

        if (!$tour) {
            flash('error', 'The selected travel package could not be found.');
            redirect('tours');
        }

        if ($tripType === '') {
            $tripType = 'one_way';
        }

        if (!in_array($tripType, ['one_way', 'round_trip'], true)) {
            $this->redirectToTourDetailsError($tourId, 'Please choose a valid trip type.', $formInput);
        }

        if ($date === '') {
            $date = (string) ($tour['travel_date'] ?? '');
            $formInput['date'] = $date;
        }

        if ($departureInput === '' || $destinationInput === '') {
            $this->redirectToTourDetailsError($tourId, 'Please choose both departure and destination.', $formInput);
        }

        if ($date === '') {
            $this->redirectToTourDetailsError($tourId, 'Please choose a valid travel date.', $formInput);
        }

        if ($date < date('Y-m-d')) {
            $this->redirectToTourDetailsError($tourId, 'Departure date cannot be in the past.', $formInput);
        }

        if ($tripType === 'round_trip') {
            if ($returnDate === '') {
                $this->redirectToTourDetailsError($tourId, 'Please choose a return date for your round trip.', $formInput);
            }

            if (strtotime($returnDate) === false) {
                $this->redirectToTourDetailsError($tourId, 'Please choose a valid return date.', $formInput);
            }

            if ($returnDate < $date) {
                $this->redirectToTourDetailsError($tourId, 'Return date cannot be earlier than departure date.', $formInput);
            }

            $returnTime = $this->normalizeTravelTime($returnTimeInput);

            if ($returnTime === null) {
                $this->redirectToTourDetailsError($tourId, 'Please choose a return time for your round trip.', $formInput);
            }

            $returnTimeInput = $returnTime;
        } else {
            $returnDate = '';
            $returnTimeInput = '';
        }

        if ($persons !== 1) {
            $this->redirectToTourDetailsError($tourId, 'Each booking currently reserves one seat only. Please create separate bookings for additional travelers.', $formInput);
        }

        if ($notificationEmail !== '' && !filter_var($notificationEmail, FILTER_VALIDATE_EMAIL)) {
            $this->redirectToTourDetailsError($tourId, 'Please enter a valid email address or leave the field empty.', $formInput);
        }

        $quote = $this->travelRoutes->quote($departureInput, $destinationInput);

        if (!($quote['success'] ?? false)) {
            $this->redirectToTourDetailsError($tourId, (string) ($quote['message'] ?? 'We could not calculate this route right now.'), $formInput);
        }

        $resolvedDeparture = (string) ($quote['departure']['value'] ?? $departureInput);
        $resolvedDestination = (string) ($quote['destination']['value'] ?? $destinationInput);
        $availability = $this->bookings->getSeatAvailability($tourId);

        if (!empty($availability['sold_out'])) {
            $this->redirectToTourDetailsError($tourId, 'This trip is sold out right now. Please choose another trip.', $formInput);
        }

        $pricePerSeat = round((float) ($quote['price_per_seat'] ?? 0), 2);
        $distanceKm = round((float) ($quote['distance_km'] ?? 0), 2);
        $durationMinutes = (int) ($quote['duration_minutes'] ?? 0);
        $expectedPricePerSeat = $this->travelRoutes->calculateFare($distanceKm);

        if (!$this->travelRoutes->fareMatches($distanceKm, $pricePerSeat) || abs($expectedPricePerSeat - $pricePerSeat) >= 0.01) {
            $this->redirectToTourDetailsError($tourId, 'Fare validation failed for this route. Please recalculate and try again.', $formInput);
        }

        $departureAmount = round($pricePerSeat * $persons, 2);
        $returnAmount = $tripType === 'round_trip' ? round($pricePerSeat * $persons, 2) : 0.0;
        $totalAmount = round($departureAmount + $returnAmount, 2);
        $bookingReference = $this->generateUniqueBookingReference();
        $confirmationMessage = 'Route fare calculated successfully. TripNaija has saved your trip type, travel dates, travel times, and fare breakdown and will assign the next available seat automatically while you complete payment.';

        $bookingPayload = [
            'user_id' => (int) $user['id'],
            'tour_id' => $tourId,
            'trip_type' => $tripType,
            'departure_state' => $resolvedDeparture,
            'destination_state' => $resolvedDestination,
            'departure_lat' => (float) ($quote['departure']['lat'] ?? 0),
            'departure_lng' => (float) ($quote['departure']['lon'] ?? 0),
            'destination_lat' => (float) ($quote['destination']['lat'] ?? 0),
            'destination_lng' => (float) ($quote['destination']['lon'] ?? 0),
            'distance_km' => $distanceKm,
            'duration_minutes' => $durationMinutes,
            'route_provider' => (string) ($quote['provider'] ?? 'flight'),
            'route_source' => (string) ($quote['route_source'] ?? 'calculated'),
            'fare_rate_per_100km' => (float) ($quote['fare_rate_per_100km'] ?? TRAVEL_PRICE_PER_100KM),
            'price_per_seat' => $pricePerSeat,
            'departure_amount' => $departureAmount,
            'return_amount' => $returnAmount,
            'date' => $date,
            'return_date' => $returnDate,
            'return_time' => $returnTimeInput,
            'persons' => $persons,
            'total_amount' => $totalAmount,
            'booking_reference' => $bookingReference,
            'notification_email' => $notificationEmail,
            'payment_status' => 'pending',
            'status' => 'pending',
            'notes' => $notes,
            'confirmation_message' => $confirmationMessage,
            'confirmation_email_status' => 'pending',
            'confirmation_sent_at' => null,
        ];

        $bookingResult = $this->bookings->createWithAutomaticSeat($bookingPayload);

        if (!($bookingResult['success'] ?? false)) {
            $this->redirectToTourDetailsError(
                $tourId,
                (string) ($bookingResult['message'] ?? 'We could not create your booking right now.'),
                $formInput
            );
        }

        $bookingReference = (string) ($bookingResult['booking_reference'] ?? $bookingReference);
        $seatNumber = (string) ($bookingResult['seat_number'] ?? 'your assigned seat');
        $this->queueNotification(
            (int) $user['id'],
            'booking_success',
            'Booking successful',
            'Your flight booking ' . $bookingReference . ' has been created successfully. Seat ' . $seatNumber . ' is reserved while payment is pending.',
            route_url('booking-confirmation', ['reference' => $bookingReference])
        );
        $this->queueNotification(
            (int) $user['id'],
            'payment_pending',
            'Payment pending',
            'Your ' . booking_trip_type_label($tripType) . ' booking from ' . $resolvedDeparture . ' to ' . $resolvedDestination . ' is awaiting payment. Departure date: ' . format_booking_date($date) . ($tripType === 'round_trip' ? '. Return date: ' . format_booking_date($returnDate) . ' at ' . $returnTimeInput . '. Fare breakdown: Departure ' . format_money($departureAmount) . ' | Return ' . format_money($returnAmount) : '') . '. Total amount: ' . format_money($totalAmount) . '.',
            route_url('checkout', ['reference' => $bookingReference])
        );
        flash('message', 'Trip created successfully. Seat ' . $seatNumber . ' has been assigned automatically and reserved briefly while you complete payment.');
        redirect('booking-confirmation', ['reference' => $bookingReference]);
    }

    public function confirmation(): void
    {
        $this->bookings->purgeExpiredReservations();

        $reference = trim($_GET['reference'] ?? '');
        $booking = $this->bookings->getByReference($reference);
        $user = current_user();

        if (!$booking || (int) $booking['user_id'] !== (int) ($user['id'] ?? 0)) {
            flash('error', 'Booking confirmation not found.');
            redirect('dashboard');
        }

        render('booking/confirmation', [
            'title' => 'Booking Confirmation',
            'booking' => $booking,
            'message' => flash('message'),
            'error' => flash('error'),
        ]);
    }

    public function checkout(): void
    {
        $this->bookings->purgeExpiredReservations();

        $reference = trim($_GET['reference'] ?? '');
        $booking = $this->bookings->getByReference($reference);
        $user = current_user();

        if (!$booking || (int) $booking['user_id'] !== (int) ($user['id'] ?? 0)) {
            flash('error', 'Booking not found.');
            redirect('dashboard');
        }

        if ($booking['payment_status'] === 'paid') {
            flash('message', 'This booking has already been paid for.');
            redirect('booking-confirmation', ['reference' => $reference]);
        }

        if (!$this->bookingCanProceedToPayment($booking)) {
            flash('error', 'This booking no longer has an active seat hold. Please create a new booking to continue.');
            redirect('booking-confirmation', ['reference' => $reference]);
        }

        render('booking/checkout', [
            'title' => 'Checkout',
            'booking' => $booking,
            'message' => flash('message'),
            'error' => flash('error'),
            'token' => generate_form_token('payment'),
            'paystackConfigured' => paystack_is_configured(),
            'leavingTimes' => self::LEAVING_TIMES,
        ]);
    }

    public function pay(): void
    {
        $this->bookings->purgeExpiredReservations();

        $reference = trim($_POST['booking_reference'] ?? '');
        $name = trim($_POST['fullname'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $departureTimeInput = trim($_POST['departure_time'] ?? '');
        $token = trim($_POST['form_token'] ?? '');
        $paymentMethod = trim($_POST['payment_method'] ?? 'paystack');
        $booking = $this->bookings->getByReference($reference);
        $user = current_user();
        $existingPayment = $booking ? $this->payments->findByBookingId((int) $booking['id']) : null;

        if (!consume_form_token('payment', $token)) {
            flash('error', 'This payment form was already submitted.');
            redirect('booking-confirmation', ['reference' => $reference]);
        }

        if (!$booking || (int) $booking['user_id'] !== (int) ($user['id'] ?? 0)) {
            flash('error', 'Booking not found.');
            redirect('dashboard');
        }

        if ($booking['payment_status'] === 'paid' || ($existingPayment['status'] ?? '') === 'success') {
            flash('message', 'Payment successful.');
            redirect('booking-confirmation', ['reference' => $reference]);
        }

        if (!$this->bookingCanProceedToPayment($booking)) {
            flash('error', 'This booking no longer has an active seat hold. Please create a new booking to continue.');
            redirect('booking-confirmation', ['reference' => $reference]);
        }

        if ($name === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash_input([
                'fullname' => $name,
                'email' => $email,
                'departure_time' => $departureTimeInput,
            ]);
            flash('error', 'Please provide a valid name and email for payment.');
            redirect('checkout', ['reference' => $reference]);
        }

        $departureTime = $this->normalizeLeavingTime($departureTimeInput);

        if ($departureTime === null) {
            flash_input([
                'fullname' => $name,
                'email' => $email,
                'departure_time' => $departureTimeInput,
            ]);
            flash('error', 'Please select a valid leaving time.');
            redirect('checkout', ['reference' => $reference]);
        }

        if (
            !$this->bookings->updateDepartureTime((int) $booking['id'], $departureTime) ||
            !$this->bookings->updateNotificationEmail((int) $booking['id'], $email)
        ) {
            flash_input([
                'fullname' => $name,
                'email' => $email,
                'departure_time' => $departureTime,
            ]);
            flash('error', 'We could not save your leaving time right now. Please try again.');
            redirect('checkout', ['reference' => $reference]);
        }

        if ($paymentMethod === 'simulation' || !paystack_is_configured()) {
            $this->completeSandboxPayment($booking, $name, $email);
            return;
        }

        $paymentReference = $this->generateUniquePaymentReference();
        $amountKobo = (int) round(((float) $booking['total_amount']) * 100);
        $response = $this->paystack->initializeTransaction([
            'email' => $email,
            'amount' => $amountKobo,
            'reference' => $paymentReference,
            'callback_url' => app_url_for_page('paystack-callback'),
            'metadata' => [
                'booking_reference' => $booking['booking_reference'],
                'booking_id' => (int) $booking['id'],
                'traveler_name' => $name,
                'seat_number' => $booking['seat_number'],
                'departure_time' => $departureTime,
                'departure' => $booking['departure'],
                'destination' => $booking['destination'],
            ],
        ]);

        if (!($response['status'] ?? false) || empty($response['data']['authorization_url'])) {
            flash('error', (string) ($response['message'] ?? 'Unable to initialize Paystack right now.'));
            redirect('checkout', ['reference' => $reference]);
        }

        $this->payments->createOrUpdate([
            'booking_id' => (int) $booking['id'],
            'reference' => $paymentReference,
            'amount' => $amountKobo,
            'currency' => 'NGN',
            'provider' => 'paystack',
            'status' => 'pending',
            'channel' => 'paystack',
            'payer_name' => $name,
            'payer_email' => $email,
            'paid_at' => '',
            'gateway_response' => 'Paystack transaction initialized.',
        ]);

        redirect_to_url((string) $response['data']['authorization_url']);
    }

    public function paystackCallback(): void
    {
        $paymentReference = trim($_GET['reference'] ?? $_GET['trxref'] ?? '');

        if ($paymentReference === '') {
            flash('error', 'Paystack did not return a payment reference.');
            redirect('dashboard');
        }

        $payment = $this->payments->findByReference($paymentReference);

        if (!$payment) {
            flash('error', 'Payment record not found.');
            redirect('dashboard');
        }

        $booking = $this->bookings->getById((int) $payment['booking_id']);

        if (!$booking) {
            flash('error', 'The linked booking could not be found.');
            redirect('dashboard');
        }

        $verification = $this->paystack->verifyTransaction($paymentReference);
        $status = strtolower((string) ($verification['data']['status'] ?? 'failed'));

        if (!($verification['status'] ?? false) || $status !== 'success') {
            $this->bookings->updatePaymentStatus(
                (int) $booking['id'],
                'failed',
                'payment_failed'
            );
            $this->payments->createOrUpdate([
                'booking_id' => (int) $booking['id'],
                'reference' => $paymentReference,
                'amount' => (int) ($payment['amount'] ?? 0),
                'currency' => (string) ($payment['currency'] ?? 'NGN'),
                'provider' => 'paystack',
                'status' => 'failed',
                'channel' => 'paystack',
                'payer_name' => (string) ($payment['payer_name'] ?? ''),
                'payer_email' => (string) ($payment['payer_email'] ?? ''),
                'paid_at' => '',
                'gateway_response' => (string) ($verification['message'] ?? 'Paystack verification failed.'),
            ]);
            $this->queueNotification(
                (int) $booking['user_id'],
                'payment_failed',
                'Payment failed',
                'Payment attempt ' . $paymentReference . ' could not be verified. ' . (string) ($verification['message'] ?? 'Payment could not be verified.'),
                route_url('booking-confirmation', ['reference' => $booking['booking_reference']])
            );
            flash('error', (string) ($verification['message'] ?? 'Payment could not be verified.'));
            redirect('booking-confirmation', ['reference' => $booking['booking_reference']]);
        }

        $paidAt = date('Y-m-d H:i:s', (int) (($verification['data']['paid_at'] ?? '') !== '' ? strtotime((string) $verification['data']['paid_at']) : time()));
        $channel = (string) ($verification['data']['channel'] ?? 'paystack');
        $amount = (int) ($verification['data']['amount'] ?? (int) ($payment['amount'] ?? 0));
        $gatewayResponse = (string) ($verification['data']['gateway_response'] ?? 'Payment approved by Paystack.');

        if ($amount !== (int) round(((float) ($booking['total_amount'] ?? 0)) * 100)) {
            $this->bookings->updatePaymentStatus(
                (int) $booking['id'],
                'failed',
                'payment_failed'
            );
            $this->payments->createOrUpdate([
                'booking_id' => (int) $booking['id'],
                'reference' => $paymentReference,
                'amount' => $amount,
                'currency' => (string) ($verification['data']['currency'] ?? 'NGN'),
                'provider' => 'paystack',
                'status' => 'failed',
                'channel' => $channel,
                'payer_name' => (string) ($verification['data']['metadata']['traveler_name'] ?? $payment['payer_name'] ?? ''),
                'payer_email' => (string) ($verification['data']['customer']['email'] ?? $payment['payer_email'] ?? ''),
                'paid_at' => $paidAt,
                'gateway_response' => 'Paystack amount mismatch detected during verification.',
            ]);
            $this->queueNotification(
                (int) $booking['user_id'],
                'payment_failed',
                'Payment failed',
                'Payment verification failed for reference ' . $paymentReference . ' because the returned amount did not match the booking total.',
                route_url('booking-confirmation', ['reference' => $booking['booking_reference']])
            );
            flash('error', 'Payment verification failed because the returned amount did not match the booking total.');
            redirect('booking-confirmation', ['reference' => $booking['booking_reference']]);
        }

        $this->payments->createOrUpdate([
            'booking_id' => (int) $booking['id'],
            'reference' => $paymentReference,
            'amount' => $amount,
            'currency' => (string) ($verification['data']['currency'] ?? 'NGN'),
            'provider' => 'paystack',
            'status' => 'success',
            'channel' => $channel,
            'payer_name' => (string) ($verification['data']['metadata']['traveler_name'] ?? $payment['payer_name'] ?? ''),
            'payer_email' => (string) ($verification['data']['customer']['email'] ?? $payment['payer_email'] ?? ''),
            'paid_at' => $paidAt,
            'gateway_response' => $gatewayResponse,
        ]);

        $this->finalizeSuccessfulBooking((int) $booking['id']);
        $this->queueNotification(
            (int) $booking['user_id'],
            'payment_success',
            'Payment successful',
            'Your payment ' . $paymentReference . ' was verified successfully via ' . ucfirst($channel) . '. Amount paid: ' . format_money($amount / 100) . '.',
            route_url('receipt', ['reference' => $booking['booking_reference']])
        );
        flash('message', 'Payment successful. Your booking is now confirmed.');
        redirect('booking-confirmation', ['reference' => $booking['booking_reference']]);
    }

    public function receipt(): void
    {
        $reference = trim($_GET['reference'] ?? '');
        $booking = $this->bookings->getByReference($reference);
        $user = current_user();

        if (!$booking || (int) $booking['user_id'] !== (int) ($user['id'] ?? 0)) {
            flash('error', 'Receipt not found.');
            redirect('dashboard');
        }

        if (($booking['payment_status'] ?? '') !== 'paid') {
            flash('error', 'Receipt is available only after successful payment.');
            redirect('booking-confirmation', ['reference' => $reference]);
        }

        render('booking/receipt', [
            'title' => 'Receipt',
            'booking' => $booking,
            'message' => flash('message'),
            'error' => flash('error'),
        ]);
    }

    public function downloadReceipt(): void
    {
        $reference = trim($_GET['reference'] ?? '');
        $booking = $this->bookings->getByReference($reference);
        $user = current_user();

        if (!$booking || (int) $booking['user_id'] !== (int) ($user['id'] ?? 0)) {
            flash('error', 'Receipt not found.');
            redirect('dashboard');
        }

        if (($booking['payment_status'] ?? '') !== 'paid') {
            flash('error', 'Receipt is available only after successful payment.');
            redirect('booking-confirmation', ['reference' => $reference]);
        }

        $safeReference = preg_replace('/[^A-Za-z0-9\-]/', '', $reference) ?: 'tripnaija-receipt';
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $safeReference . '-receipt.pdf"');
        echo $this->buildReceiptPdf($booking);
        exit;
    }

    private function completeSandboxPayment(array $booking, string $name, string $email): void
    {
        $paymentReference = $this->generateUniquePaymentReference();
        $paidAt = date('Y-m-d H:i:s');
        $amount = (int) round(((float) $booking['total_amount']) * 100);

        $saved = $this->payments->createOrUpdate([
            'booking_id' => (int) $booking['id'],
            'reference' => $paymentReference,
            'amount' => $amount,
            'currency' => 'NGN',
            'provider' => 'simulation',
            'status' => 'success',
            'channel' => 'simulated-web-form',
            'payer_name' => $name,
            'payer_email' => $email,
            'paid_at' => $paidAt,
            'gateway_response' => 'Payment approved by the TripNaija sandbox payment flow.',
        ]);

        if (!$saved) {
            flash('error', 'Payment could not be recorded right now.');
            redirect('checkout', ['reference' => $booking['booking_reference']]);
        }

        $this->finalizeSuccessfulBooking((int) $booking['id']);
        $this->queueNotification(
            (int) $booking['user_id'],
            'payment_success',
            'Payment successful',
            'Your sandbox payment for booking ' . $booking['booking_reference'] . ' was approved successfully. Amount paid: ' . format_money(((float) $booking['total_amount'])). '.',
            route_url('receipt', ['reference' => $booking['booking_reference']])
        );
        flash('message', 'Sandbox payment successful. Your booking is now confirmed.');
        redirect('booking-confirmation', ['reference' => $booking['booking_reference']]);
    }

    private function finalizeSuccessfulBooking(int $bookingId): void
    {
        $this->bookings->updatePaymentStatus($bookingId, 'paid', 'confirmed');
        $booking = $this->bookings->getById($bookingId);

        if (!$booking) {
            return;
        }

        $confirmationMessage = 'Payment received successfully. Your route, fare, seat, and receipt are now ready.';
        $emailStatus = 'dashboard';
        $sentAt = null;

        if (!empty($booking['notification_email'])) {
            $delivery = $this->sendBookingConfirmationEmail($booking);
            $emailStatus = (string) ($delivery['status'] ?? 'failed');
            $sentAt = $delivery['sent_at'] ?? null;
        }

        $this->bookings->updateConfirmationMeta($bookingId, $confirmationMessage, $emailStatus, $sentAt);
    }

    private function generateUniqueBookingReference(): string
    {
        do {
            $reference = generate_reference('TRP');
        } while ($this->bookings->getByReference($reference));

        return $reference;
    }

    private function generateUniquePaymentReference(): string
    {
        do {
            $reference = generate_reference('PAY');
        } while ($this->payments->findByReference($reference));

        return $reference;
    }

    private function sendBookingConfirmationEmail(array $booking): array
    {
        $recipient = trim((string) ($booking['notification_email'] ?? ''));

        if ($recipient === '') {
            return [
                'status' => 'dashboard',
                'sent_at' => null,
            ];
        }

        $subject = 'TripNaija Booking Confirmed - ' . ($booking['booking_reference'] ?? '');
        $paymentStatus = ucfirst((string) ($booking['payment_status'] ?? 'paid'));
        $receiptUrl = app_url_for_page('download-receipt', ['reference' => (string) ($booking['booking_reference'] ?? '')]);
        $message = implode("\n", [
            'Hello ' . (($booking['fullname'] ?? '') !== '' ? $booking['fullname'] : 'Traveler') . ',',
            '',
            'Your booking and payment have been confirmed successfully.',
            '',
            'Booking Details:',
            '- Booking Reference: ' . ($booking['booking_reference'] ?? ''),
            '- Departure: ' . ($booking['departure'] ?? ''),
            '- Destination: ' . ($booking['destination'] ?? ''),
            '- Distance: ' . format_distance_km((float) ($booking['distance_km'] ?? 0)),
            '- Estimated Duration: ' . format_duration_minutes((int) ($booking['duration_minutes'] ?? 0)),
            '- Trip Type: ' . booking_trip_type_label((string) ($booking['trip_type'] ?? 'one_way')),
            '- Departure Travel: ' . $this->bookingTravelTimeLabel($booking, 'departure'),
            (($booking['trip_type'] ?? '') === 'round_trip' ? '- Return Travel: ' . $this->bookingTravelTimeLabel($booking, 'return') : ''),
            '- Leaving Time: ' . $this->displayLeavingTime($booking),
            '- Seat Number: ' . (($booking['seat_number'] ?? '') !== '' ? $booking['seat_number'] : 'Released'),
            '- Fare Breakdown: ' . $this->bookingFareBreakdownLabel($booking),
            '- Fare Amount: ' . format_money((float) ($booking['total_amount'] ?? 0)),
            '- Payment Status: ' . $paymentStatus,
            '',
            'Receipt Download: ' . $receiptUrl,
            '',
            'Thank you for choosing TripNaija.',
        ]);

        return deliver_email_notification($recipient, $subject, $message);
    }

    private function queueNotification(int $userId, string $type, string $title, string $message, ?string $actionUrl = null): void
    {
        if ($userId <= 0) {
            return;
        }

        $this->notifications->create([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'action_url' => $actionUrl ?? '',
        ]);
    }

    private function buildReceiptPdf(array $booking): string
    {
        $data = $this->receiptData($booking);

        $objects = [];
        $offsets = [];
        $pdf = "%PDF-1.4\n";
        $stream = $this->buildReceiptPdfStream($data);

        $objects[] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';
        $objects[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>';
        $objects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $objects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>';
        $objects[] = '<< /Length ' . strlen($stream) . " >>\nstream\n" . $stream . "endstream";

        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1) . " 0 obj\n" . $object . "\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= sprintf('%010d 00000 n ', $offset) . "\n";
        }

        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n" . $xrefOffset . "\n%%EOF";

        return $pdf;
    }

    private function receiptData(array $booking): array
    {
        return [
            'company_name' => APP_NAME,
            'booking_reference' => (string) ($booking['booking_reference'] ?? ''),
            'payment_reference' => (string) ($booking['payment_reference'] ?? 'n/a'),
            'passenger_name' => (string) ($booking['fullname'] ?? 'Traveler'),
            'departure_state' => (string) ($booking['departure'] ?? ''),
            'destination_state' => (string) ($booking['destination'] ?? ''),
            'trip_type' => booking_trip_type_label((string) ($booking['trip_type'] ?? 'one_way')),
            'departure_date' => format_booking_date((string) ($booking['date'] ?? '')),
            'return_date' => format_booking_date((string) ($booking['return_date'] ?? '')),
            'return_time' => $this->displayReturnTime($booking),
            'fare_breakdown' => $this->bookingFareBreakdownLabel($booking),
            'travel_times' => $this->bookingTravelTimesLabel($booking),
            'travel_dates' => $this->bookingTravelDatesLabel($booking),
            'departure_time' => $this->displayLeavingTime($booking),
            'duration' => format_duration_minutes((int) ($booking['duration_minutes'] ?? 0)),
            'amount_paid' => $this->receiptMoney((float) ($booking['total_amount'] ?? 0)),
            'payment_status' => ucfirst((string) ($booking['payment_status'] ?? 'paid')),
            'generated_at' => date('d M Y, h:i A'),
            'seat_number' => (string) (($booking['seat_number'] ?? '') !== '' ? $booking['seat_number'] : 'Released'),
        ];
    }

    private function buildReceiptPdfStream(array $data): string
    {
        $escape = static function (string $value): string {
            return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $value);
        };

        $content = ['q'];

        $rect = static function (array &$content, float $x, float $y, float $w, float $h, array $fill, ?array $stroke = null): void {
            $content[] = sprintf('%.3f %.3f %.3f rg', $fill[0] / 255, $fill[1] / 255, $fill[2] / 255);
            if ($stroke !== null) {
                $content[] = sprintf('%.3f %.3f %.3f RG', $stroke[0] / 255, $stroke[1] / 255, $stroke[2] / 255);
            }

            $content[] = sprintf('%.2f %.2f %.2f %.2f re', $x, $y, $w, $h);
            $content[] = $stroke === null ? 'f' : 'B';
        };

        $line = static function (array &$content, float $x1, float $y1, float $x2, float $y2, array $color, float $width = 1.0): void {
            $content[] = sprintf('%.3f %.3f %.3f RG', $color[0] / 255, $color[1] / 255, $color[2] / 255);
            $content[] = sprintf('%.2f w', $width);
            $content[] = sprintf('%.2f %.2f m', $x1, $y1);
            $content[] = sprintf('%.2f %.2f l', $x2, $y2);
            $content[] = 'S';
        };

        $text = static function (array &$content, float $x, float $y, string $font, float $size, array $color, string $value) use ($escape): void {
            $content[] = sprintf('%.3f %.3f %.3f rg', $color[0] / 255, $color[1] / 255, $color[2] / 255);
            $content[] = 'BT';
            $content[] = '/' . $font . ' ' . $size . ' Tf';
            $content[] = sprintf('1 0 0 1 %.2f %.2f Tm', $x, $y);
            $content[] = '(' . $escape($value) . ') Tj';
            $content[] = 'ET';
        };

        $textBlock = static function (
            array &$content,
            float $x,
            float $y,
            string $label,
            string $value,
            array $labelColor,
            array $valueColor,
            float $labelSize = 10.5,
            float $valueSize = 12
        ) use ($text): void {
            $text($content, $x, $y, 'F2', $labelSize, $labelColor, $label);
            $text($content, $x, $y - 17, 'F1', $valueSize, $valueColor, $value);
        };

        $rect($content, 24, 24, 547, 794, [255, 255, 255], [226, 232, 240]);
        $rect($content, 24, 742, 547, 76, [15, 23, 42], null);
        $rect($content, 46, 758, 46, 46, [29, 78, 216], [255, 255, 255]);
        $text($content, 58, 786, 'F2', 14, [255, 255, 255], 'TN');
        $text($content, 108, 796, 'F2', 22, [255, 255, 255], $data['company_name']);
        $text($content, 108, 776, 'F1', 11.5, [191, 219, 254], 'Domestic flight booking system');
        $text($content, 386, 796, 'F2', 20, [255, 255, 255], 'PAYMENT RECEIPT');
        $text($content, 386, 776, 'F1', 10.5, [226, 232, 240], 'Generated ' . $data['generated_at']);

        $rect($content, 34, 648, 527, 72, [248, 250, 252], [226, 232, 240]);
        $textBlock($content, 52, 706, 'Passenger name', $data['passenger_name'], [71, 85, 105], [15, 23, 42]);
        $textBlock($content, 268, 706, 'Booking reference', $data['booking_reference'], [71, 85, 105], [15, 23, 42]);
        $textBlock($content, 438, 706, 'Payment reference', $data['payment_reference'], [71, 85, 105], [15, 23, 42], 10.0, 10.5);

        $rect($content, 34, 548, 527, 82, [255, 255, 255], [226, 232, 240]);
        $textBlock($content, 52, 618, 'Departure state', $data['departure_state'], [71, 85, 105], [15, 23, 42]);
        $textBlock($content, 228, 618, 'Destination state', $data['destination_state'], [71, 85, 105], [15, 23, 42]);
        $textBlock($content, 416, 618, 'Trip type', $data['trip_type'], [71, 85, 105], [15, 23, 42]);

        $rect($content, 34, 438, 527, 84, [248, 250, 252], [226, 232, 240]);
        $textBlock($content, 52, 508, 'Travel dates', $data['travel_dates'], [71, 85, 105], [15, 23, 42], 10.0, 10.3);
        $textBlock($content, 228, 508, 'Flight duration', $data['duration'], [71, 85, 105], [15, 23, 42]);
        $textBlock($content, 416, 508, 'Amount paid', $data['amount_paid'], [71, 85, 105], [29, 78, 216]);

        $rect($content, 34, 334, 527, 82, [255, 255, 255], [226, 232, 240]);
        $textBlock($content, 52, 404, 'Seat number', $data['seat_number'], [71, 85, 105], [15, 23, 42]);
        $textBlock($content, 228, 404, 'Fare breakdown', $data['fare_breakdown'], [71, 85, 105], [15, 23, 42], 10.0, 10.0);
        $textBlock($content, 416, 404, 'Date generated', $data['generated_at'], [71, 85, 105], [15, 23, 42], 10.0, 10.5);

        $rect($content, 34, 248, 527, 58, [239, 246, 255], [191, 219, 254]);
        $text($content, 52, 285, 'F1', 10.3, [30, 41, 59], 'This receipt is system-generated for travel verification, project defense, and record keeping.');
        $line($content, 52, 226, 543, 226, [226, 232, 240], 0.8);
        $text($content, 52, 208, 'F1', 9.4, [100, 116, 139], 'Keep your booking reference and payment reference safe.');
        $text($content, 52, 190, 'F1', 9.4, [100, 116, 139], 'TripNaija thanks you for choosing our domestic flight service.');

        $rect($content, 34, 116, 527, 58, [15, 23, 42], null);
        $text($content, 52, 151, 'F2', 12, [255, 255, 255], 'Payment reference: ' . $data['payment_reference']);
        $text($content, 52, 132, 'F1', 9.5, [226, 232, 240], 'Present this receipt with your booking details during boarding or project review.');

        $content[] = 'Q';

        return implode("\n", $content) . "\n";
    }

    private function receiptMoney(float $amount): string
    {
        return format_money($amount);
    }

    private function redirectToTourDetailsError(int $tourId, string $message, array $input): void
    {
        flash_input($input);
        flash('error', $message);
        redirect('tour-details', ['id' => $tourId]);
    }

    private function bookingCanProceedToPayment(array $booking): bool
    {
        $status = strtolower(trim((string) ($booking['status'] ?? 'pending')));
        $paymentStatus = strtolower(trim((string) ($booking['payment_status'] ?? 'pending')));
        $seatNumber = trim((string) ($booking['seat_number'] ?? ''));

        if ($paymentStatus === 'paid') {
            return true;
        }

        if ($seatNumber === '') {
            return false;
        }

        return booking_reserves_seat($status, $paymentStatus);
    }

    private function bookingTravelDatesLabel(array $booking): string
    {
        $departureDate = $this->bookingTravelTimeLabel($booking, 'departure');

        if (booking_is_round_trip((string) ($booking['trip_type'] ?? 'one_way'))) {
            return $departureDate . ' | Return: ' . $this->bookingTravelTimeLabel($booking, 'return');
        }

        return $departureDate;
    }

    private function bookingTravelTimesLabel(array $booking): string
    {
        $departureTime = $this->displayLeavingTime($booking);

        if (booking_is_round_trip((string) ($booking['trip_type'] ?? 'one_way'))) {
            return 'Departure: ' . $departureTime . ' | Return: ' . $this->displayReturnTime($booking);
        }

        return 'Departure: ' . $departureTime;
    }

    private function bookingFareBreakdownLabel(array $booking): string
    {
        $departureAmount = (float) ($booking['departure_amount'] ?? $booking['price_per_seat'] ?? 0);
        $returnAmount = (float) ($booking['return_amount'] ?? 0);

        if (booking_is_round_trip((string) ($booking['trip_type'] ?? 'one_way'))) {
            return 'Departure: ' . format_money($departureAmount) . ' | Return: ' . format_money($returnAmount);
        }

        return 'Departure: ' . format_money($departureAmount);
    }

    private function bookingTravelTimeLabel(array $booking, string $direction): string
    {
        if ($direction === 'return') {
            $date = format_booking_date((string) ($booking['return_date'] ?? ''));
            $time = $this->displayReturnTime($booking);

            return $date . ($time !== 'To be selected' ? ' at ' . $time : '');
        }

        $date = format_booking_date((string) ($booking['date'] ?? $booking['travel_date'] ?? ''));
        $time = $this->displayLeavingTime($booking);

        return $date . ($time !== 'To be selected' ? ' at ' . $time : '');
    }

    private function normalizeLeavingTime(string $value): ?string
    {
        $normalized = strtoupper(str_replace(' ', '', trim($value)));

        foreach (self::LEAVING_TIMES as $leavingTime) {
            if ($normalized === strtoupper(str_replace(' ', '', $leavingTime))) {
                return $leavingTime;
            }
        }

        return null;
    }

    private function normalizeTravelTime(string $value): ?string
    {
        return $this->normalizeLeavingTime($value);
    }

    private function displayLeavingTime(array $booking): string
    {
        $departureTime = trim((string) ($booking['departure_time'] ?? ''));

        return $departureTime !== '' ? $departureTime : 'To be selected';
    }

    private function displayReturnTime(array $booking): string
    {
        $returnTime = trim((string) ($booking['return_time'] ?? ''));

        return $returnTime !== '' ? $returnTime : 'To be selected';
    }
}
