<?php

declare(strict_types=1);

namespace App\Utils;

use flight\database\SimplePdo;
use PDOException;

final class Idempotency
{
    /**
     * Claim a one-use form token inside the caller's transaction.
     * Returns null when no valid token was supplied, false for a replay, and true when claimed.
     */
    public static function claim(SimplePdo $db, string $token): ?bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }

        try {
            $db->insert('form_submission_tokens', ['token' => $token]);
            return true;
        } catch (PDOException $exception) {
            $existing = $db->runQuery(
                'SELECT token FROM form_submission_tokens WHERE token = ?',
                [$token]
            )->fetchColumn();
            if ($existing !== false) {
                return false;
            }
            throw $exception;
        }
    }
}
