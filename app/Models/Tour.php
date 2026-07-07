<?php

declare(strict_types=1);

class Tour
{
    public function __construct(private mysqli $db)
    {
    }

    public function getFeatured(int $limit = 6): array
    {
        $limit = max(1, $limit);
        $query = "SELECT id, title, departure, destination, travel_date, price, image, description
                  FROM tours
                  ORDER BY travel_date ASC, id DESC
                  LIMIT {$limit}";
        $result = $this->db->query($query);

        if (!$result) {
            return [];
        }

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function search(array $filters = []): array
    {
        $sql = 'SELECT id, title, departure, destination, travel_date, price, image, description, created_at
                FROM tours
                WHERE 1 = 1';
        $types = '';
        $params = [];

        if (($filters['departure'] ?? '') !== '') {
            $sql .= ' AND departure = ?';
            $types .= 's';
            $params[] = $filters['departure'];
        }

        if (($filters['destination'] ?? '') !== '') {
            $sql .= ' AND destination = ?';
            $types .= 's';
            $params[] = $filters['destination'];
        }

        if (($filters['travel_date'] ?? '') !== '') {
            $sql .= ' AND travel_date = ?';
            $types .= 's';
            $params[] = $filters['travel_date'];
        }

        if (($filters['min_price'] ?? '') !== '') {
            $sql .= ' AND price >= ?';
            $types .= 'd';
            $params[] = (float) $filters['min_price'];
        }

        if (($filters['max_price'] ?? '') !== '') {
            $sql .= ' AND price <= ?';
            $types .= 'd';
            $params[] = (float) $filters['max_price'];
        }

        $sql .= ' ORDER BY travel_date ASC, price ASC, id DESC';

        $statement = $this->db->prepare($sql);

        if (!$statement) {
            return [];
        }

        if ($types !== '') {
            $this->bindParams($statement, $types, $params);
        }

        $statement->execute();
        $result = $statement->get_result();
        $flights = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $statement->close();

        return $flights;
    }

    public function all(): array
    {
        return $this->search();
    }

    public function find(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, title, departure, destination, travel_date, price, image, description, created_at
             FROM tours
             WHERE id = ?
             LIMIT 1'
        );

        if (!$statement) {
            return null;
        }

        $statement->bind_param('i', $id);
        $statement->execute();
        $result = $statement->get_result();
        $tour = $result ? $result->fetch_assoc() : null;
        $statement->close();

        return $tour ?: null;
    }

    public function save(array $data): bool
    {
        $id = (int) ($data['id'] ?? 0);

        if ($id > 0) {
            $statement = $this->db->prepare(
                'UPDATE tours
                 SET title = ?, departure = ?, destination = ?, travel_date = ?, price = ?, image = ?, description = ?
                 WHERE id = ?'
            );

            if (!$statement) {
                return false;
            }

            $statement->bind_param(
                'ssssdssi',
                $data['title'],
                $data['departure'],
                $data['destination'],
                $data['travel_date'],
                $data['price'],
                $data['image'],
                $data['description'],
                $id
            );
        } else {
            $statement = $this->db->prepare(
                'INSERT INTO tours (title, departure, destination, travel_date, price, image, description)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );

            if (!$statement) {
                return false;
            }

            $statement->bind_param(
                'ssssdss',
                $data['title'],
                $data['departure'],
                $data['destination'],
                $data['travel_date'],
                $data['price'],
                $data['image'],
                $data['description']
            );
        }

        $success = $statement->execute();
        $statement->close();

        return $success;
    }

    public function delete(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM tours WHERE id = ?');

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
        $result = $this->db->query('SELECT COUNT(*) AS total_tours, AVG(price) AS average_price FROM tours');
        $stats = $result ? $result->fetch_assoc() : [];

        return [
            'total_tours' => (int) ($stats['total_tours'] ?? 0),
            'average_price' => (float) ($stats['average_price'] ?? 0),
        ];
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
