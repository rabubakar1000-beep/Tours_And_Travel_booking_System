<?php

declare(strict_types=1);

class PasswordResetToken
{
    public function __construct(private mysqli $db)
    {
    }

    public function create(int $userId, string $email, string $plainToken, int $expiresAtTimestamp): bool
    {
        $statement = $this->db->prepare(
            'INSERT INTO password_reset_tokens (
                user_id,
                email,
                token_hash,
                expires_at
             ) VALUES (?, ?, ?, FROM_UNIXTIME(?))'
        );

        if (!$statement) {
            return false;
        }

        $tokenHash = hash('sha256', $plainToken);
        $statement->bind_param('issi', $userId, $email, $tokenHash, $expiresAtTimestamp);
        $success = $statement->execute();
        $statement->close();

        return $success;
    }

    public function findValidToken(string $email, string $plainToken): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, user_id, email, token_hash, expires_at, used_at, created_at
             FROM password_reset_tokens
             WHERE LOWER(email) = LOWER(?)
               AND token_hash = ?
               AND used_at IS NULL
               AND expires_at > NOW()
             ORDER BY created_at DESC
             LIMIT 1'
        );

        if (!$statement) {
            return null;
        }

        $tokenHash = hash('sha256', $plainToken);
        $statement->bind_param('ss', $email, $tokenHash);
        $statement->execute();
        $result = $statement->get_result();
        $token = $result ? $result->fetch_assoc() : null;
        $statement->close();

        return $token ?: null;
    }

    public function consume(int $id): bool
    {
        $statement = $this->db->prepare(
            'UPDATE password_reset_tokens
             SET used_at = NOW()
             WHERE id = ?
               AND used_at IS NULL'
        );

        if (!$statement) {
            return false;
        }

        $statement->bind_param('i', $id);
        $success = $statement->execute();
        $statement->close();

        return $success;
    }

    public function revokeForUser(int $userId): bool
    {
        $statement = $this->db->prepare(
            'UPDATE password_reset_tokens
             SET used_at = NOW()
             WHERE user_id = ?
               AND used_at IS NULL'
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
