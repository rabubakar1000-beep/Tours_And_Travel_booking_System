<?php

declare(strict_types=1);

class Notification
{
    public function __construct(private mysqli $db)
    {
    }

    public function create(array $data): bool
    {
        $statement = $this->db->prepare(
            'INSERT INTO notifications (
                user_id,
                type,
                title,
                message,
                action_url
             ) VALUES (?, ?, ?, ?, NULLIF(?, ""))'
        );

        if (!$statement) {
            return false;
        }

        $userId = (int) ($data['user_id'] ?? 0);
        $type = (string) ($data['type'] ?? 'info');
        $title = (string) ($data['title'] ?? '');
        $message = (string) ($data['message'] ?? '');
        $actionUrl = (string) ($data['action_url'] ?? '');

        $statement->bind_param('issss', $userId, $type, $title, $message, $actionUrl);
        $success = $statement->execute();
        $statement->close();

        return $success;
    }

    public function countUnreadForUser(int $userId): int
    {
        $statement = $this->db->prepare(
            'SELECT COUNT(*) AS unread_count
             FROM notifications
             WHERE user_id = ?
               AND is_read = 0'
        );

        if (!$statement) {
            return 0;
        }

        $statement->bind_param('i', $userId);
        $statement->execute();
        $result = $statement->get_result();
        $row = $result ? $result->fetch_assoc() : [];
        $statement->close();

        return (int) ($row['unread_count'] ?? 0);
    }

    public function forUser(int $userId, int $limit = 20, int $offset = 0): array
    {
        $limit = max(1, min($limit, 100));
        $offset = max(0, $offset);

        $statement = $this->db->prepare(
            'SELECT id, user_id, type, title, message, action_url, is_read, read_at, created_at
             FROM notifications
             WHERE user_id = ?
             ORDER BY created_at DESC, id DESC
             LIMIT ? OFFSET ?'
        );

        if (!$statement) {
            return [];
        }

        $statement->bind_param('iii', $userId, $limit, $offset);
        $statement->execute();
        $result = $statement->get_result();
        $notifications = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $statement->close();

        return $notifications;
    }

    public function findForUser(int $id, int $userId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, user_id, type, title, message, action_url, is_read, read_at, created_at
             FROM notifications
             WHERE id = ? AND user_id = ?
             LIMIT 1'
        );

        if (!$statement) {
            return null;
        }

        $statement->bind_param('ii', $id, $userId);
        $statement->execute();
        $result = $statement->get_result();
        $notification = $result ? $result->fetch_assoc() : null;
        $statement->close();

        return $notification ?: null;
    }

    public function markAsRead(int $id, int $userId): bool
    {
        $statement = $this->db->prepare(
            'UPDATE notifications
             SET is_read = 1,
                 read_at = COALESCE(read_at, NOW())
             WHERE id = ? AND user_id = ?'
        );

        if (!$statement) {
            return false;
        }

        $statement->bind_param('ii', $id, $userId);
        $success = $statement->execute();
        $statement->close();

        return $success;
    }

    public function markAllReadForUser(int $userId): bool
    {
        $statement = $this->db->prepare(
            'UPDATE notifications
             SET is_read = 1,
                 read_at = COALESCE(read_at, NOW())
             WHERE user_id = ?
               AND is_read = 0'
        );

        if (!$statement) {
            return false;
        }

        $statement->bind_param('i', $userId);
        $success = $statement->execute();
        $statement->close();

        return $success;
    }
}
