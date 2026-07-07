<?php

declare(strict_types=1);

class Booking
{
    private int $lastErrorCode = 0;
    private string $lastErrorMessage = '';

    private const MAX_CREATE_ATTEMPTS = 5;

    public function __construct(private mysqli $db)
    {
    }

    public function createWithAutomaticSeat(array $data): array
    {
        $this->resetLastError();

        $tourId = (int) ($data['tour_id'] ?? 0);
        $userId = (int) ($data['user_id'] ?? 0);
        $persons = (int) ($data['persons'] ?? 1);

        if ($tourId <= 0 || $userId <= 0) {
            return $this->fail(422, 'The selected trip could not be validated.');
        }

        if ($persons !== 1) {
            return $this->fail(422, 'Each booking currently reserves exactly one seat. Please create a separate booking for each traveler.');
        }

        $data['persons'] = 1;
        $data['payment_status'] = (string) ($data['payment_status'] ?? 'pending');
        $data['status'] = (string) ($data['status'] ?? 'pending');
        $data['confirmation_email_status'] = (string) ($data['confirmation_email_status'] ?? 'pending');
        $data['seat_number'] = '';
        $data['trip_type'] = $this->normalizeTripType((string) ($data['trip_type'] ?? 'one_way')) ?? 'one_way';
        $data['return_date'] = (string) ($data['return_date'] ?? '');
        $data['return_time'] = (string) ($data['return_time'] ?? '');
        $data['departure_time'] = (string) ($data['departure_time'] ?? '');
        $data['departure_amount'] = (float) ($data['departure_amount'] ?? 0);
        $data['return_amount'] = (float) ($data['return_amount'] ?? 0);

        for ($attempt = 1; $attempt <= self::MAX_CREATE_ATTEMPTS; $attempt++) {
            if ($attempt > 1 || trim((string) ($data['booking_reference'] ?? '')) === '') {
                $data['booking_reference'] = generate_reference('TRP');
            }

            $data['expires_at'] = strtolower((string) $data['status']) === 'pending'
                ? date('Y-m-d H:i:s', strtotime('+' . BOOKING_HOLD_MINUTES . ' minutes'))
                : null;

            if (!$this->db->begin_transaction()) {
                return $this->fail((int) $this->db->errno, 'Unable to start a booking transaction.');
            }

            try {
                if (!$this->lockTripRow($tourId)) {
                    $this->db->rollback();
                    return $this->fail((int) $this->db->errno, 'Unable to lock this trip for seat allocation.');
                }

                $this->expireReservationsForTripWithinTransaction($tourId);

                $reservedSeats = $this->fetchReservedSeatsForUpdate($tourId);
                $capacity = trip_seat_capacity();

                if (count($reservedSeats) >= $capacity) {
                    $this->db->rollback();
                    return $this->fail(409, 'This trip is sold out. No seats are currently available.');
                }

                $seatNumber = $this->nextAvailableSeat($reservedSeats);

                if ($seatNumber === null) {
                    $this->db->rollback();
                    return $this->fail(409, 'Seat allocation failed because the trip is sold out.');
                }

                $data['seat_number'] = $seatNumber;
                $bookingId = $this->insertBookingRow($data);

                if ($bookingId !== null) {
                    if (!$this->db->commit()) {
                        $this->db->rollback();
                        $this->logSeatAllocationError('commit_failed', [
                            'tour_id' => $tourId,
                            'booking_reference' => (string) $data['booking_reference'],
                            'seat_number' => $seatNumber,
                        ]);

                        return $this->fail((int) $this->db->errno, 'We could not finalize the seat allocation. Please try again.');
                    }

                    return [
                        'success' => true,
                        'booking_id' => $bookingId,
                        'booking_reference' => (string) $data['booking_reference'],
                        'seat_number' => $seatNumber,
                    ];
                }

                $errorCode = $this->lastErrorCode;
                $this->db->rollback();

                if ($errorCode === 1062) {
                    $this->logSeatAllocationError('duplicate_key_retry', [
                        'attempt' => $attempt,
                        'tour_id' => $tourId,
                        'booking_reference' => (string) $data['booking_reference'],
                        'seat_number' => $seatNumber,
                    ]);
                    continue;
                }

                $this->logSeatAllocationError('insert_failed', [
                    'attempt' => $attempt,
                    'tour_id' => $tourId,
                    'booking_reference' => (string) $data['booking_reference'],
                    'seat_number' => $seatNumber,
                    'db_error_code' => $errorCode,
                    'db_error_message' => $this->lastErrorMessage,
                ]);

                return $this->fail($errorCode ?: 500, 'We could not save your booking right now. Please try again.');
            } catch (Throwable $exception) {
                $this->db->rollback();
                $this->logSeatAllocationError('transaction_exception', [
                    'tour_id' => $tourId,
                    'booking_reference' => (string) ($data['booking_reference'] ?? ''),
                    'exception' => $exception->getMessage(),
                ]);

                return $this->fail(500, 'Seat allocation failed unexpectedly. Please try again.');
            }
        }

        return $this->fail(409, 'We could not secure a unique seat or booking reference after several attempts. Please try again.');
    }

    public function lastErrorCode(): int
    {
        return $this->lastErrorCode;
    }

    public function lastErrorMessage(): string
    {
        return $this->lastErrorMessage;
    }

    public function purgeExpiredReservations(?int $tourId = null): int
    {
        $sql = "UPDATE bookings
                SET status = 'expired',
                    payment_status = 'expired',
                    seat_number = NULL,
                    expires_at = NULL,
                    confirmation_message = 'Your booking hold expired before payment was completed. Please create a new booking to reserve another seat.'
                WHERE status = 'pending'
                  AND COALESCE(payment_status, 'pending') IN ('pending', 'unpaid')
                  AND expires_at IS NOT NULL
                  AND expires_at <= NOW()";

        if ($tourId !== null) {
            $statement = $this->db->prepare($sql . ' AND tour_id = ?');

            if (!$statement) {
                return 0;
            }

            $statement->bind_param('i', $tourId);
            $statement->execute();
            $affectedRows = $statement->affected_rows;
            $statement->close();

            return max(0, $affectedRows);
        }

        $this->db->query($sql);

        return max(0, (int) $this->db->affected_rows);
    }

    public function getSeatAvailability(int $tourId): array
    {
        $this->purgeExpiredReservations($tourId);

        $reservedSeats = $this->getReservedSeats($tourId);
        $availableSeats = array_values(array_diff(transport_seat_map(), $reservedSeats));

        return [
            'reserved' => $reservedSeats,
            'available' => $availableSeats,
            'next_available_seat' => $availableSeats[0] ?? null,
            'available_count' => count($availableSeats),
            'reserved_count' => count($reservedSeats),
            'capacity' => trip_seat_capacity(),
            'sold_out' => count($availableSeats) === 0,
        ];
    }

    public function getByUser(int $userId): array
    {
        $this->purgeExpiredReservations();

        $statement = $this->db->prepare(
            'SELECT b.*, t.title,
                    COALESCE(NULLIF(b.departure_state, ""), t.departure) AS departure,
                    COALESCE(NULLIF(b.destination_state, ""), t.destination) AS destination,
                    t.travel_date, t.price, t.image,
                    p.reference AS payment_reference, p.status AS payment_record_status, p.paid_at, p.created_at AS payment_created_at
             FROM bookings b
             INNER JOIN tours t ON t.id = b.tour_id
             LEFT JOIN payments p ON p.booking_id = b.id
             WHERE b.user_id = ?
             ORDER BY b.created_at DESC'
        );

        if (!$statement) {
            return [];
        }

        $statement->bind_param('i', $userId);
        $statement->execute();
        $result = $statement->get_result();
        $bookings = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $statement->close();

        return $bookings;
    }

    public function getByReference(string $reference): ?array
    {
        $this->purgeExpiredReservations();

        $statement = $this->db->prepare(
            'SELECT b.*, t.title,
                    COALESCE(NULLIF(b.departure_state, ""), t.departure) AS departure,
                    COALESCE(NULLIF(b.destination_state, ""), t.destination) AS destination,
                    t.travel_date, t.price, t.image, t.description,
                    u.fullname, u.email,
                    p.reference AS payment_reference, p.status AS payment_record_status, p.paid_at,
                    p.payer_name, p.payer_email, p.provider, p.channel, p.amount AS payment_amount
             FROM bookings b
             INNER JOIN tours t ON t.id = b.tour_id
             INNER JOIN users u ON u.id = b.user_id
             LEFT JOIN payments p ON p.booking_id = b.id
             WHERE b.booking_reference = ?
             ORDER BY p.id DESC
             LIMIT 1'
        );

        if (!$statement) {
            return null;
        }

        $statement->bind_param('s', $reference);
        $statement->execute();
        $result = $statement->get_result();
        $booking = $result ? $result->fetch_assoc() : null;
        $statement->close();

        return $booking ?: null;
    }

    public function getById(int $id): ?array
    {
        $this->purgeExpiredReservations();

        $statement = $this->db->prepare(
            'SELECT b.*, t.title,
                    COALESCE(NULLIF(b.departure_state, ""), t.departure) AS departure,
                    COALESCE(NULLIF(b.destination_state, ""), t.destination) AS destination,
                    t.travel_date, t.price, t.image, t.description,
                    u.fullname, u.email,
                    p.reference AS payment_reference, p.status AS payment_record_status, p.paid_at,
                    p.payer_name, p.payer_email, p.provider, p.channel, p.amount AS payment_amount
             FROM bookings b
             INNER JOIN tours t ON t.id = b.tour_id
             INNER JOIN users u ON u.id = b.user_id
             LEFT JOIN payments p ON p.booking_id = b.id
             WHERE b.id = ?
             ORDER BY p.id DESC
             LIMIT 1'
        );

        if (!$statement) {
            return null;
        }

        $statement->bind_param('i', $id);
        $statement->execute();
        $result = $statement->get_result();
        $booking = $result ? $result->fetch_assoc() : null;
        $statement->close();

        return $booking ?: null;
    }

    public function updateConfirmationMeta(int $id, string $message, string $emailStatus, ?string $sentAt = null): bool
    {
        $statement = $this->db->prepare(
            'UPDATE bookings
             SET confirmation_message = ?, confirmation_email_status = ?, confirmation_sent_at = NULLIF(?, "")
             WHERE id = ?'
        );

        if (!$statement) {
            return false;
        }

        $safeSentAt = $sentAt ?? '';
        $statement->bind_param('sssi', $message, $emailStatus, $safeSentAt, $id);
        $success = $statement->execute();
        $statement->close();

        return $success;
    }

    public function updateDepartureTime(int $id, string $departureTime): bool
    {
        $statement = $this->db->prepare(
            'UPDATE bookings SET departure_time = NULLIF(?, "") WHERE id = ?'
        );

        if (!$statement) {
            return false;
        }

        $statement->bind_param('si', $departureTime, $id);
        $success = $statement->execute();
        $statement->close();

        return $success;
    }

    public function releaseSeatReservation(int $id, string $status, string $paymentStatus, string $message): bool
    {
        $normalizedStatus = strtolower(trim($status));
        $normalizedPaymentStatus = strtolower(trim($paymentStatus));
        $releaseSeat = booking_status_releases_seat($normalizedStatus)
            || in_array($normalizedPaymentStatus, ['failed', 'expired'], true);

        if ($releaseSeat) {
            $statement = $this->db->prepare(
                'UPDATE bookings
                 SET status = ?, payment_status = ?, seat_number = NULL, expires_at = NULL, confirmation_message = ?
                 WHERE id = ?'
            );

            if (!$statement) {
                return false;
            }

            $statement->bind_param('sssi', $status, $paymentStatus, $message, $id);
            $success = $statement->execute();
            $statement->close();

            return $success;
        }

        $expiresAt = $normalizedPaymentStatus === 'paid' || in_array($normalizedStatus, ['confirmed', 'paid', 'completed'], true)
            ? null
            : date('Y-m-d H:i:s', strtotime('+' . BOOKING_HOLD_MINUTES . ' minutes'));

        $statement = $this->db->prepare(
            'UPDATE bookings
             SET status = ?, payment_status = ?, expires_at = NULLIF(?, ""), confirmation_message = ?
             WHERE id = ?'
        );

        if (!$statement) {
            return false;
        }

        $safeExpiresAt = $expiresAt ?? '';
        $statement->bind_param('ssssi', $status, $paymentStatus, $safeExpiresAt, $message, $id);
        $success = $statement->execute();
        $statement->close();

        return $success;
    }

    public function getStatsForUser(int $userId): array
    {
        $this->purgeExpiredReservations();

        $statement = $this->db->prepare(
            "SELECT
                COUNT(*) AS total_bookings,
                SUM(CASE WHEN status IN ('pending', 'paid', 'confirmed', 'completed') THEN 1 ELSE 0 END) AS active_bookings,
                SUM(persons) AS total_travelers,
                SUM(CASE WHEN payment_status = 'paid' THEN total_amount ELSE 0 END) AS total_spent
             FROM bookings
             WHERE user_id = ?"
        );

        if (!$statement) {
            return [
                'total_bookings' => 0,
                'active_bookings' => 0,
                'total_travelers' => 0,
                'total_spent' => 0,
            ];
        }

        $statement->bind_param('i', $userId);
        $statement->execute();
        $result = $statement->get_result();
        $stats = $result ? $result->fetch_assoc() : [];
        $statement->close();

        return [
            'total_bookings' => (int) ($stats['total_bookings'] ?? 0),
            'active_bookings' => (int) ($stats['active_bookings'] ?? 0),
            'total_travelers' => (int) ($stats['total_travelers'] ?? 0),
            'total_spent' => (float) ($stats['total_spent'] ?? 0),
        ];
    }

    public function all(): array
    {
        $this->purgeExpiredReservations();

        $result = $this->db->query(
            'SELECT b.*, t.title,
                    COALESCE(NULLIF(b.departure_state, ""), t.departure) AS departure,
                    COALESCE(NULLIF(b.destination_state, ""), t.destination) AS destination,
                    t.travel_date, u.fullname, u.email,
                    p.reference AS payment_reference, p.status AS payment_record_status, p.paid_at
             FROM bookings b
             INNER JOIN tours t ON t.id = b.tour_id
             INNER JOIN users u ON u.id = b.user_id
             LEFT JOIN payments p ON p.booking_id = b.id
             ORDER BY b.created_at DESC'
        );

        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function updateStatus(int $id, string $status): bool
    {
        $booking = $this->getById($id);

        if (!$booking) {
            return false;
        }

        $paymentStatus = (string) ($booking['payment_status'] ?? 'pending');
        $message = match (strtolower(trim($status))) {
            'cancelled' => 'This booking was cancelled and its reserved seat has been released back into availability.',
            'expired' => 'This booking expired before payment was completed and its reserved seat has been released.',
            'payment_failed' => 'Payment failed for this booking and its reserved seat has been released.',
            'completed' => 'This booking has been marked as completed.',
            'confirmed' => 'This booking is confirmed and the assigned seat remains reserved.',
            'paid' => 'Payment has been recorded and the assigned seat remains reserved.',
            default => 'Booking status updated successfully.',
        };

        return $this->releaseSeatReservation($id, $status, $paymentStatus, $message);
    }

    public function updatePaymentStatus(int $id, string $paymentStatus, string $status = 'confirmed'): bool
    {
        $message = match (strtolower(trim($paymentStatus))) {
            'paid' => 'Payment received successfully. Your route, fare, seat, and receipt are now ready.',
            'failed' => 'Payment failed for this booking and the reserved seat has been released.',
            'expired' => 'This booking expired before payment was completed and its seat has been released.',
            default => 'Booking payment status updated.',
        };

        return $this->releaseSeatReservation($id, $status, $paymentStatus, $message);
    }

    public function updateNotificationEmail(int $id, string $notificationEmail): bool
    {
        $statement = $this->db->prepare(
            'UPDATE bookings SET notification_email = NULLIF(?, "") WHERE id = ?'
        );

        if (!$statement) {
            return false;
        }

        $statement->bind_param('si', $notificationEmail, $id);
        $success = $statement->execute();
        $statement->close();

        return $success;
    }

    public function getReservedSeats(int $tourId): array
    {
        $this->purgeExpiredReservations($tourId);

        $statement = $this->db->prepare(
            'SELECT seat_number, status, payment_status
             FROM bookings
             WHERE tour_id = ?
               AND seat_number IS NOT NULL
               AND TRIM(seat_number) <> ""'
        );

        if (!$statement) {
            return [];
        }

        $statement->bind_param('i', $tourId);
        $statement->execute();
        $result = $statement->get_result();
        $seats = [];

        if ($result) {
            while ($row = $result->fetch_assoc()) {
                if (!booking_reserves_seat((string) ($row['status'] ?? ''), (string) ($row['payment_status'] ?? ''))) {
                    continue;
                }

                $seat = strtoupper(trim((string) ($row['seat_number'] ?? '')));

                if ($seat !== '') {
                    $seats[] = $seat;
                }
            }
        }

        $statement->close();

        return array_values(array_unique($seats));
    }

    public function stats(): array
    {
        $this->purgeExpiredReservations();

        $result = $this->db->query(
            "SELECT
                COUNT(*) AS total_bookings,
                SUM(CASE WHEN payment_status = 'paid' THEN total_amount ELSE 0 END) AS revenue,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_bookings,
                SUM(CASE WHEN payment_status = 'paid' THEN 1 ELSE 0 END) AS paid_bookings
             FROM bookings"
        );

        $stats = $result ? $result->fetch_assoc() : [];

        return [
            'total_bookings' => (int) ($stats['total_bookings'] ?? 0),
            'revenue' => (float) ($stats['revenue'] ?? 0),
            'pending_bookings' => (int) ($stats['pending_bookings'] ?? 0),
            'paid_bookings' => (int) ($stats['paid_bookings'] ?? 0),
        ];
    }

    private function insertBookingRow(array $data): ?int
    {
        $statement = $this->db->prepare(
            'INSERT INTO bookings
            (
                user_id,
                tour_id,
                departure_state,
                destination_state,
                departure_lat,
                departure_lng,
                destination_lat,
                destination_lng,
                distance_km,
                duration_minutes,
                route_provider,
                route_source,
                fare_rate_per_100km,
                price_per_seat,
                departure_amount,
                return_amount,
                seat_number,
                trip_type,
                return_date,
                return_time,
                departure_time,
                date,
                persons,
                total_amount,
                booking_reference,
                notification_email,
                payment_status,
                status,
                expires_at,
                notes,
                confirmation_message,
                confirmation_email_status,
                confirmation_sent_at
            )
            VALUES (?, ?, NULLIF(?, ""), NULLIF(?, ""), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULLIF(?, ""), ?, NULLIF(?, ""), NULLIF(?, ""), NULLIF(?, ""), ?, ?, ?, NULLIF(?, ""), NULLIF(?, ""), ?, ?, NULLIF(?, ""), NULLIF(?, ""), NULLIF(?, ""), ?, NULLIF(?, ""))'
        );

        if (!$statement) {
            $this->lastErrorCode = (int) $this->db->errno;
            $this->lastErrorMessage = (string) $this->db->error;
            return null;
        }

        $params = [
            (int) $data['user_id'],
            (int) $data['tour_id'],
            (string) ($data['departure_state'] ?? ''),
            (string) ($data['destination_state'] ?? ''),
            (float) ($data['departure_lat'] ?? 0),
            (float) ($data['departure_lng'] ?? 0),
            (float) ($data['destination_lat'] ?? 0),
            (float) ($data['destination_lng'] ?? 0),
            (float) ($data['distance_km'] ?? 0),
            (int) ($data['duration_minutes'] ?? 0),
            (string) ($data['route_provider'] ?? 'flight'),
            (string) ($data['route_source'] ?? 'calculated'),
            (float) ($data['fare_rate_per_100km'] ?? TRAVEL_PRICE_PER_100KM),
            (float) ($data['price_per_seat'] ?? 0),
            (float) ($data['departure_amount'] ?? 0),
            (float) ($data['return_amount'] ?? 0),
            (string) ($data['seat_number'] ?? ''),
            (string) ($data['trip_type'] ?? 'one_way'),
            (string) ($data['return_date'] ?? ''),
            (string) ($data['return_time'] ?? ''),
            (string) ($data['departure_time'] ?? ''),
            (string) ($data['date'] ?? ''),
            (int) ($data['persons'] ?? 1),
            (float) ($data['total_amount'] ?? 0),
            (string) ($data['booking_reference'] ?? ''),
            (string) ($data['notification_email'] ?? ''),
            (string) ($data['payment_status'] ?? 'pending'),
            (string) ($data['status'] ?? 'pending'),
            (string) ($data['expires_at'] ?? ''),
            (string) ($data['notes'] ?? ''),
            (string) ($data['confirmation_message'] ?? ''),
            (string) ($data['confirmation_email_status'] ?? 'pending'),
            (string) ($data['confirmation_sent_at'] ?? ''),
        ];

        $types = implode('', [
            'i', // user_id
            'i', // tour_id
            's', // departure_state
            's', // destination_state
            'd', // departure_lat
            'd', // departure_lng
            'd', // destination_lat
            'd', // destination_lng
            'd', // distance_km
            'i', // duration_minutes
            's', // route_provider
            's', // route_source
            'd', // fare_rate_per_100km
            'd', // price_per_seat
            'd', // departure_amount
            'd', // return_amount
            's', // seat_number
            's', // trip_type
            's', // return_date
            's', // return_time
            's', // departure_time
            's', // date
            'i', // persons
            'd', // total_amount
            's', // booking_reference
            's', // notification_email
            's', // payment_status
            's', // status
            's', // expires_at
            's', // notes
            's', // confirmation_message
            's', // confirmation_email_status
            's', // confirmation_sent_at
        ]);

        $this->bindParams($statement, $types, $params);

        $success = $statement->execute();
        $this->lastErrorCode = (int) $statement->errno;
        $this->lastErrorMessage = (string) $statement->error;
        $bookingId = $success ? $statement->insert_id : null;
        $statement->close();

        return $bookingId ? (int) $bookingId : null;
    }

    private function lockTripRow(int $tourId): bool
    {
        $statement = $this->db->prepare('SELECT id FROM tours WHERE id = ? LIMIT 1 FOR UPDATE');

        if (!$statement) {
            return false;
        }

        $statement->bind_param('i', $tourId);
        $statement->execute();
        $result = $statement->get_result();
        $tour = $result ? $result->fetch_assoc() : null;
        $statement->close();

        return $tour !== null;
    }

    private function expireReservationsForTripWithinTransaction(int $tourId): int
    {
        $statement = $this->db->prepare(
            "UPDATE bookings
             SET status = 'expired',
                 payment_status = 'expired',
                 seat_number = NULL,
                 expires_at = NULL,
                 confirmation_message = 'Your booking hold expired before payment was completed. Please create a new booking to reserve another seat.'
             WHERE tour_id = ?
               AND status = 'pending'
               AND COALESCE(payment_status, 'pending') IN ('pending', 'unpaid')
               AND expires_at IS NOT NULL
               AND expires_at <= NOW()"
        );

        if (!$statement) {
            return 0;
        }

        $statement->bind_param('i', $tourId);
        $statement->execute();
        $affectedRows = $statement->affected_rows;
        $statement->close();

        return max(0, $affectedRows);
    }

    private function fetchReservedSeatsForUpdate(int $tourId): array
    {
        $statement = $this->db->prepare(
            'SELECT seat_number, status, payment_status
             FROM bookings
             WHERE tour_id = ?
             FOR UPDATE'
        );

        if (!$statement) {
            return [];
        }

        $statement->bind_param('i', $tourId);
        $statement->execute();
        $result = $statement->get_result();
        $reservedSeats = [];

        if ($result) {
            while ($row = $result->fetch_assoc()) {
                if (!booking_reserves_seat((string) ($row['status'] ?? ''), (string) ($row['payment_status'] ?? ''))) {
                    continue;
                }

                $seat = strtoupper(trim((string) ($row['seat_number'] ?? '')));

                if ($seat !== '') {
                    $reservedSeats[] = $seat;
                }
            }
        }

        $statement->close();

        return array_values(array_unique($reservedSeats));
    }

    private function nextAvailableSeat(array $reservedSeats): ?string
    {
        $reservedLookup = array_flip(array_map('strtoupper', $reservedSeats));

        foreach (transport_seat_map() as $seat) {
            if (!isset($reservedLookup[$seat])) {
                return $seat;
            }
        }

        return null;
    }

    private function resetLastError(): void
    {
        $this->lastErrorCode = 0;
        $this->lastErrorMessage = '';
    }

    private function normalizeTripType(string $tripType): ?string
    {
        $normalized = strtolower(trim($tripType));

        return in_array($normalized, ['one_way', 'round_trip'], true) ? $normalized : null;
    }

    private function fail(int $code, string $message): array
    {
        $this->lastErrorCode = $code;
        $this->lastErrorMessage = $message;

        return [
            'success' => false,
            'message' => $message,
        ];
    }

    private function logSeatAllocationError(string $action, array $context = []): void
    {
        append_json_log('storage/logs/seat-allocation.log', array_merge([
            'action' => $action,
            'logged_at' => date('c'),
        ], $context));
    }

    private function bindParams(mysqli_stmt $statement, string $types, array $params): void
    {
        $references = [];

        foreach ($params as $index => $value) {
            $references[$index] = &$params[$index];
        }

        $statement->bind_param($types, ...$references);
    }
}
