<?php

declare(strict_types=1);

namespace Models;

use PDO;
use PDOException;

class SupplierModel
{
    private PDO $connection;
    private string $table = 'suppliers';

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    public function getAll(): array
    {
        $query = sprintf('SELECT id, company_name, contact_name, phone, email FROM %s ORDER BY id', $this->table);
        $statement = $this->connection->query($query);

        return $statement->fetchAll() ?: [];
    }

    public function getById(int $id): ?array
    {
        $query = sprintf(
            'SELECT id, company_name, contact_name, phone, email FROM %s WHERE id = :id LIMIT 1',
            $this->table
        );
        $statement = $this->connection->prepare($query);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        $supplier = $statement->fetch();

        return $supplier ?: null;
    }

    public function create(array $data): array
    {
        $query = sprintf(
            'INSERT INTO %s (company_name, contact_name, phone, email) VALUES (:company_name, :contact_name, :phone, :email)',
            $this->table
        );
        $statement = $this->connection->prepare($query);

        $statement->bindValue(':company_name', $data['company_name']);
        $statement->bindValue(':contact_name', $data['contact_name']);
        $statement->bindValue(':phone', $data['phone']);
        $statement->bindValue(':email', $data['email']);

        $statement->execute();

        $newId = (int) $this->connection->lastInsertId();

        return $this->getById($newId) ?? [];
    }

    public function update(int $id, array $data): ?array
    {
        $query = sprintf(
            'UPDATE %s SET company_name = :company_name, contact_name = :contact_name, phone = :phone, email = :email WHERE id = :id',
            $this->table
        );

        $statement = $this->connection->prepare($query);

        $statement->bindValue(':company_name', $data['company_name']);
        $statement->bindValue(':contact_name', $data['contact_name']);
        $statement->bindValue(':phone', $data['phone']);
        $statement->bindValue(':email', $data['email']);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);

        $statement->execute();

        if ($statement->rowCount() === 0) {
            return null;
        }

        return $this->getById($id);
    }

    public function delete(int $id): bool
    {
        $query = sprintf('DELETE FROM %s WHERE id = :id', $this->table);
        $statement = $this->connection->prepare($query);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() > 0;
    }
}


