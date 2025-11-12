<?php

declare(strict_types=1);

namespace Controllers;

use Models\SupplierModel;

class SupplierController
{
    private SupplierModel $model;

    public function __construct(SupplierModel $model)
    {
        $this->model = $model;
    }

    public function index(): array
    {
        return $this->model->getAll();
    }

    public function show(int $id): ?array
    {
        return $this->model->getById($id);
    }

    public function store(array $data): array
    {
        return $this->model->create($data);
    }

    public function update(int $id, array $data): ?array
    {
        return $this->model->update($id, $data);
    }

    public function destroy(int $id): bool
    {
        return $this->model->delete($id);
    }
}


