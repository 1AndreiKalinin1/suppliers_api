<?php

declare(strict_types=1);

namespace Config;

use PDO;

class Auth
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    public function validateApiKey(?string $providedKey): ?array
    {
        if (empty($providedKey)) {
            return null;
        }

        $query = 'SELECT id, api_key, user_id FROM api_keys WHERE is_active = 1';
        $statement = $this->connection->prepare($query);
        $statement->execute();

        while ($row = $statement->fetch()) {
            if (password_verify($providedKey, $row['api_key'])) {
                return [
                    'api_key_id' => (int) $row['id'],
                    'user_id'    => (int) $row['user_id'],
                ];
            }
        }

        return null;
    }
}


