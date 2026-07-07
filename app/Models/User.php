<?php

declare(strict_types=1);

class User
{
    public function __construct(private mysqli $db)
    {
    }

    public function create(array $data): bool
    {
        $statement = $this->db->prepare(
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
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULLIF(?, ""), ?, ?)'
        );

        if (!$statement) {
            return false;
        }

        $fullname = (string) $data['fullname'];
        $username = (string) $data['username'];
        $email = (string) $data['email'];
        $phoneNumber = (string) $data['phone_number'];
        $gender = (string) $data['gender'];
        $dateOfBirth = (string) ($data['date_of_birth'] ?? '1990-01-01');
        $nationality = (string) ($data['nationality'] ?? 'Nigerian');
        $residentialAddress = (string) $data['residential_address'];
        $stateName = (string) ($data['state_name'] ?? 'Federal Capital Territory');
        $city = (string) ($data['city'] ?? 'Abuja');
        $postalCode = (string) ($data['postal_code'] ?? '900001');
        $preferredDepartureLocation = (string) ($data['preferred_departure_location'] ?? '');
        $password = (string) $data['password'];
        $role = (string) ($data['role'] ?? 'user');
        $statement->bind_param(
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
        $success = $statement->execute();
        $statement->close();

        return $success;
    }

    public function findByEmail(string $email): ?array
    {
        $statement = $this->db->prepare('SELECT * FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1');

        if (!$statement) {
            return null;
        }

        $statement->bind_param('s', $email);
        $statement->execute();
        $result = $statement->get_result();
        $user = $result ? $result->fetch_assoc() : null;
        $statement->close();

        return $user ?: null;
    }

    public function findByUsername(string $username): ?array
    {
        $statement = $this->db->prepare('SELECT * FROM users WHERE LOWER(username) = LOWER(?) LIMIT 1');

        if (!$statement) {
            return null;
        }

        $statement->bind_param('s', $username);
        $statement->execute();
        $result = $statement->get_result();
        $user = $result ? $result->fetch_assoc() : null;
        $statement->close();

        return $user ?: null;
    }

    public function updatePassword(int $id, string $password): bool
    {
        $statement = $this->db->prepare('UPDATE users SET password = ? WHERE id = ?');

        if (!$statement) {
            return false;
        }

        $statement->bind_param('si', $password, $id);
        $success = $statement->execute();
        $statement->close();

        return $success;
    }

    public function all(): array
    {
        $result = $this->db->query(
            'SELECT
                id,
                fullname,
                username,
                email,
                phone_number,
                gender,
                nationality,
                state_name,
                city,
                role,
                created_at
             FROM users
             ORDER BY created_at DESC'
        );

        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function findById(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT
                id,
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
                role,
                created_at
             FROM users
             WHERE id = ?
             LIMIT 1'
        );

        if (!$statement) {
            return null;
        }

        $statement->bind_param('i', $id);
        $statement->execute();
        $result = $statement->get_result();
        $user = $result ? $result->fetch_assoc() : null;
        $statement->close();

        return $user ?: null;
    }

    public function updateRole(int $id, string $role): bool
    {
        $statement = $this->db->prepare('UPDATE users SET role = ? WHERE id = ?');

        if (!$statement) {
            return false;
        }

        $statement->bind_param('si', $role, $id);
        $success = $statement->execute();
        $statement->close();

        return $success;
    }

    public function delete(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM users WHERE id = ?');

        if (!$statement) {
            return false;
        }

        $statement->bind_param('i', $id);
        $success = $statement->execute();
        $statement->close();

        return $success;
    }

    public function stats(): array
    {
        $result = $this->db->query(
            "SELECT
                COUNT(*) AS total_users,
                SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) AS admins,
                SUM(CASE WHEN role = 'user' THEN 1 ELSE 0 END) AS customers
             FROM users"
        );

        $stats = $result ? $result->fetch_assoc() : [];

        return [
            'total_users' => (int) ($stats['total_users'] ?? 0),
            'admins' => (int) ($stats['admins'] ?? 0),
            'customers' => (int) ($stats['customers'] ?? 0),
        ];
    }
}
