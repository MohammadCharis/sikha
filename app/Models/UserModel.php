<?php

namespace App\Models;

class UserModel extends BaseUuidModel
{
    protected $table = 'users';
    protected $primaryKey = 'id';
    protected $allowedFields = ['username', 'password', 'nama', 'role', 'is_active', 'last_login'];

    public function findByUsername(string $username): ?array
    {
        return $this->where('username', $username)->first();
    }

    public function findActiveById(string $id): ?array
    {
        return $this->where('id', $id)->where('is_active', 1)->first();
    }

    public function activeGuruList(): array
    {
        return $this->select('id, nama')->where('role', 'GURU')->where('is_active', 1)->orderBy('nama', 'ASC')->findAll();
    }

    public function usernameExists(string $username, ?string $excludeId = null): bool
    {
        $builder = $this->builder()->select('id')->where('username', $username);
        if ($excludeId) $builder->where('id !=', $excludeId);
        return $builder->get(1)->getRowArray() !== null;
    }

    public function countActiveAdmins(): int
    {
        return $this->where('role', 'ADMIN')->where('is_active', 1)->countAllResults();
    }
}