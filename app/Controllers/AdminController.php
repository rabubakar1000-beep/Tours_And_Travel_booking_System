<?php

declare(strict_types=1);

class AdminController
{
    private Tour $tours;
    private Booking $bookings;
    private User $users;
    private Payment $payments;
    private Notification $notifications;

    public function __construct(private mysqli $db)
    {
        $this->tours = new Tour($db);
        $this->bookings = new Booking($db);
        $this->users = new User($db);
        $this->payments = new Payment($db);
        $this->notifications = new Notification($db);
    }

    public function dashboard(): void
    {
        render('admin/dashboard', [
            'title' => 'Admin Dashboard',
            'layout' => 'admin',
            'stats' => array_merge(
                $this->tours->stats(),
                $this->bookings->stats(),
                $this->users->stats(),
                $this->payments->stats()
            ),
            'recentBookings' => array_slice($this->bookings->all(), 0, 6),
            'recentUsers' => array_slice($this->users->all(), 0, 6),
            'message' => flash('message'),
            'error' => flash('error'),
        ]);
    }

    public function tours(): void
    {
        render('admin/tours', [
            'title' => 'Manage Travel Packages',
            'layout' => 'admin',
            'tours' => $this->tours->all(),
            'editTour' => isset($_GET['id']) ? $this->tours->find((int) $_GET['id']) : null,
            'message' => flash('message'),
            'error' => flash('error'),
            'states' => nigerian_states(),
        ]);
    }

    public function saveTour(): void
    {
        $existingFlight = null;
        $flightId = (int) ($_POST['id'] ?? 0);
        $uploadedImagePath = null;

        if ($flightId > 0) {
            $existingFlight = $this->tours->find($flightId);
        }

        $data = [
            'id' => $flightId,
            'title' => trim($_POST['title'] ?? ''),
            'departure' => trim($_POST['departure'] ?? ''),
            'destination' => trim($_POST['destination'] ?? ''),
            'travel_date' => trim($_POST['travel_date'] ?? ''),
            'price' => (float) ($_POST['price'] ?? 0),
            'image' => trim($_POST['image'] ?? ($existingFlight['image'] ?? '')),
            'description' => trim($_POST['description'] ?? ''),
        ];

        if (
            $data['title'] === ''
            || $data['departure'] === ''
            || $data['destination'] === ''
            || $data['travel_date'] === ''
        ) {
            flash('error', 'Title, departure, destination, and travel date are required.');
            redirect('admin-tours');
        }

        $states = nigerian_states();

        if (!in_array($data['departure'], $states, true) || !in_array($data['destination'], $states, true)) {
            flash('error', 'Please choose valid Nigerian flight locations for the route.');
            redirect('admin-tours');
        }

        if ($data['departure'] === $data['destination']) {
            flash('error', 'Departure and destination must be different locations.');
            redirect('admin-tours');
        }

        if (!empty($_FILES['image_upload'])) {
            $upload = upload_flight_image($_FILES['image_upload']);

            if (!($upload['success'] ?? false)) {
                flash('error', (string) ($upload['error'] ?? 'Unable to upload the flight image.'));
                redirect('admin-tours', $data['id'] > 0 ? ['id' => $data['id']] : []);
            }

            if (!empty($upload['path'])) {
                $uploadedImagePath = (string) $upload['path'];
                $data['image'] = $uploadedImagePath;
            }
        }

        $success = $this->tours->save($data);

        if (!$success && $uploadedImagePath !== null) {
            delete_local_flight_image($uploadedImagePath);
        }

        if (
            $success
            && !empty($existingFlight['image'])
            && $existingFlight['image'] !== $data['image']
        ) {
            delete_local_flight_image((string) $existingFlight['image']);
        }

        flash($success ? 'message' : 'error', $success ? 'Flight saved successfully.' : 'Unable to save flight.');
        redirect('admin-tours');
    }

    public function deleteTour(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $flight = $id > 0 ? $this->tours->find($id) : null;
        $success = $id > 0 ? $this->tours->delete($id) : false;

        if ($success && !empty($flight['image'])) {
            delete_local_flight_image((string) $flight['image']);
        }

        flash($success ? 'message' : 'error', $success ? 'Flight deleted.' : 'Unable to delete flight.');
        redirect('admin-tours');
    }

    public function users(): void
    {
        render('admin/users', [
            'title' => 'Manage Users',
            'layout' => 'admin',
            'users' => $this->users->all(),
            'message' => flash('message'),
            'error' => flash('error'),
        ]);
    }

    public function updateUserRole(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $role = in_array($_POST['role'] ?? 'user', ['user', 'admin'], true) ? $_POST['role'] : 'user';
        $success = $id > 0 ? $this->users->updateRole($id, $role) : false;
        flash($success ? 'message' : 'error', $success ? 'User role updated.' : 'Unable to update user role.');
        redirect('admin-users');
    }

    public function deleteUser(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $currentUser = current_user();

        if ($id <= 0) {
            flash('error', 'Unable to delete that user.');
            redirect('admin-users');
        }

        if ($id === (int) ($currentUser['id'] ?? 0)) {
            flash('error', 'You cannot delete the account you are currently logged in with.');
            redirect('admin-users');
        }

        $account = $this->users->findById($id);

        if (!$account) {
            flash('error', 'That user could not be found.');
            redirect('admin-users');
        }

        $success = $this->users->delete($id);
        flash($success ? 'message' : 'error', $success ? 'User deleted successfully.' : 'Unable to delete user.');
        redirect('admin-users');
    }

    public function bookings(): void
    {
        render('admin/bookings', [
            'title' => 'Manage Bookings',
            'layout' => 'admin',
            'bookings' => $this->bookings->all(),
            'message' => flash('message'),
            'error' => flash('error'),
        ]);
    }

    public function updateBookingStatus(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $allowed = ['pending', 'paid', 'confirmed', 'cancelled', 'completed', 'expired', 'payment_failed'];
        $status = in_array($_POST['status'] ?? 'pending', $allowed, true) ? $_POST['status'] : 'pending';
        $success = $id > 0 ? $this->bookings->updateStatus($id, $status) : false;

        if ($success && $id > 0) {
            $booking = $this->bookings->getById($id);

            if ($booking) {
                $this->sendBookingStatusEmail($booking, $status);
                $this->sendBookingStatusNotification($booking, $status);
            }
        }

        flash($success ? 'message' : 'error', $success ? 'Booking status updated.' : 'Unable to update booking status.');
        redirect('admin-bookings');
    }

    public function payments(): void
    {
        render('admin/payments', [
            'title' => 'Payments',
            'layout' => 'admin',
            'payments' => $this->payments->all(),
            'message' => flash('message'),
            'error' => flash('error'),
        ]);
    }

    private function sendBookingStatusEmail(array $booking, string $status): bool
    {
        $recipient = trim((string) ($booking['notification_email'] ?? ''));

        if ($recipient === '') {
            return true;
        }

        $subject = 'TripNaija Booking Status Update - ' . ($booking['booking_reference'] ?? '');
        $message = implode("\n", [
            'Booking Status Update',
            '',
            'Hello ' . ($booking['fullname'] ?? 'Traveler') . ',',
            'Your booking status has been updated.',
            '',
            'Booking Reference: ' . ($booking['booking_reference'] ?? ''),
            'Current Status: ' . ucfirst($status),
            'Flight/Package: ' . ($booking['title'] ?? ''),
            'Departure: ' . ($booking['departure'] ?? ''),
            'Destination: ' . ($booking['destination'] ?? ''),
            'Trip Type: ' . booking_trip_type_label((string) ($booking['trip_type'] ?? 'one_way')),
            'Departure Date: ' . format_booking_date((string) ($booking['date'] ?? '')),
            (($booking['trip_type'] ?? '') === 'round_trip' ? 'Return Date: ' . format_booking_date((string) ($booking['return_date'] ?? '')) . ' at ' . (($booking['return_time'] ?? '') !== '' ? (string) $booking['return_time'] : 'To be selected') : ''),
            'Fare Breakdown: Departure ' . format_money((float) ($booking['departure_amount'] ?? $booking['price_per_seat'] ?? 0)) . (($booking['trip_type'] ?? '') === 'round_trip' ? ' | Return ' . format_money((float) ($booking['return_amount'] ?? 0)) : ''),
            '',
            'TripNaija',
        ]);

        return send_email_if_available($recipient, $subject, $message);
    }

    private function sendBookingStatusNotification(array $booking, string $status): void
    {
        $userId = (int) ($booking['user_id'] ?? 0);

        if ($userId <= 0) {
            return;
        }

        $bookingReference = (string) ($booking['booking_reference'] ?? '');
        $route = trim((string) (($booking['departure'] ?? '') . ' to ' . ($booking['destination'] ?? '')));
        $statusLabel = ucfirst(str_replace('_', ' ', $status));

        $title = match ($status) {
            'cancelled' => 'Booking cancelled',
            'expired' => 'Booking expired',
            'payment_failed' => 'Payment failed',
            'paid' => 'Payment successful',
            'confirmed' => 'Booking confirmed',
            default => 'Booking updated',
        };

        $message = match ($status) {
            'cancelled' => 'Your booking ' . $bookingReference . ' has been cancelled by the admin.',
            'expired' => 'Your booking ' . $bookingReference . ' expired before payment was completed.',
            'payment_failed' => 'Payment for booking ' . $bookingReference . ' was marked as failed.',
            'paid' => 'Payment for booking ' . $bookingReference . ' was marked as successful.',
            'confirmed' => 'Your booking ' . $bookingReference . ' has been confirmed.',
            default => 'Your booking ' . $bookingReference . ' status changed to ' . $statusLabel . '.',
        };

        $this->notifications->create([
            'user_id' => $userId,
            'type' => $status === 'payment_failed' ? 'payment_failed' : ($status === 'cancelled' ? 'booking_cancelled' : 'booking_update'),
            'title' => $title,
            'message' => trim($message . ($route !== '' ? ' Route: ' . $route . '.' : '')),
            'action_url' => route_url('booking-confirmation', ['reference' => $bookingReference]),
        ]);
    }
}
