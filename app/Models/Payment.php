<?php

declare(strict_types=1);

class Payment
{
    public function __construct(private mysqli $db)
    {
    }

    public function createOrUpdate(array $data): bool
    {
        $existing = $this->findByReference($data['reference']);

        if ($existing) {
            $statement = $this->db->prepare(
                'UPDATE payments
                 SET status = ?, channel = ?, paid_at = ?, gateway_response = ?, provider = ?, amount = ?, currency = ?, payer_name = ?, payer_email = ?
                 WHERE reference = ?'
            );

            if (!$statement) {
                return false;
            }

            $statement->bind_param(
                'sssssissss',
                $data['status'],
                $data['channel'],
                $data['paid_at'],
                $data['gateway_response'],
                $data['provider'],
                $data['amount'],
                $data['currency'],
                $data['payer_name'],
                $data['payer_email'],
                $data['reference']
            );
        } else {
            $statement = $this->db->prepare(
                'INSERT INTO payments
                 (booking_id, reference, amount, currency, provider, status, channel, payer_name, payer_email, paid_at, gateway_response)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );

            if (!$statement) {
                return false;
            }

            $statement->bind_param(
                'isissssssss',
                $data['booking_id'],
                $data['reference'],
                $data['amount'],
                $data['currency'],
                $data['provider'],
                $data['status'],
                $data['channel'],
                $data['payer_name'],
                $data['payer_email'],
                $data['paid_at'],
                $data['gateway_response']
            );
        }

        $success = $statement->execute();
        $statement->close();

        return $success;
    }

    public function findByReference(string $reference): ?array
    {
        $statement = $this->db->prepare('SELECT * FROM payments WHERE reference = ? LIMIT 1');

        if (!$statement) {
            return null;
        }

        $statement->bind_param('s', $reference);
        $statement->execute();
        $result = $statement->get_result();
        $payment = $result ? $result->fetch_assoc() : null;
        $statement->close();

        return $payment ?: null;
    }

    public function findByBookingId(int $bookingId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT * FROM payments WHERE booking_id = ? ORDER BY id DESC LIMIT 1'
        );

        if (!$statement) {
            return null;
        }

        $statement->bind_param('i', $bookingId);
        $statement->execute();
        $result = $statement->get_result();
        $payment = $result ? $result->fetch_assoc() : null;
        $statement->close();

        return $payment ?: null;
    }

    public function all(): array
    {
        $result = $this->db->query(
            'SELECT p.*, b.booking_reference, u.fullname, u.email, t.title,
                    COALESCE(NULLIF(b.departure_state, ""), t.departure) AS departure,
                    COALESCE(NULLIF(b.destination_state, ""), t.destination) AS destination
             FROM payments p
             INNER JOIN bookings b ON b.id = p.booking_id
             INNER JOIN users u ON u.id = b.user_id
             INNER JOIN tours t ON t.id = b.tour_id
             ORDER BY p.created_at DESC'
        );

        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function stats(): array
    {
        $result = $this->db->query(
            "SELECT
                COUNT(*) AS total_payments,
                SUM(CASE WHEN status = 'success' THEN amount ELSE 0 END) AS settled_amount
             FROM payments"
        );

        $stats = $result ? $result->fetch_assoc() : [];

        return [
            'total_payments' => (int) ($stats['total_payments'] ?? 0),
            'settled_amount' => ((float) ($stats['settled_amount'] ?? 0)) / 100,
        ];
    }
}
