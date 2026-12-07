<?php

namespace App\Models;

class UserModel extends BaseUuidModel
{
    protected $table           = 'users';
    protected $primaryKey      = 'id';
    protected $allowedFields   = ['username', 'password', 'nama', 'role', 'is_active', 'last_login'];
    protected $validationRules = [
        'username' => 'required|min_length[5]|max_length[100]|alpha_numeric_space|is_unique[users.username]',
        'password' => 'required|min_length[8]',
        'nama'     => 'required|min_length[3]|max_length[150]',
        'role'     => 'required|in_list[ADMIN,GURU]',
    ];
    protected $validationMessages = [
        'username' => [
            'required'            => 'Username wajib diisi.',
            'min_length'          => 'Username minimal 5 karakter.',
            'max_length'          => 'Username maksimal 100 karakter.',
            'alpha_numeric_space' => 'Username hanya huruf, angka, underscore.',
            'is_unique'           => 'Username sudah digunakan.',
        ],
        'password' => [
            'required'   => 'Password wajib diisi.',
            'min_length' => 'Password minimal 8 karakter.',
        ],
        'nama' => [
            'required'   => 'Nama wajib diisi.',
            'min_length' => 'Nama minimal 3 karakter.',
            'max_length' => 'Nama maksimal 150 karakter.',
        ],
        'role' => [
            'required' => 'Role wajib dipilih.',
            'in_list'  => 'Role harus ADMIN atau GURU.',
        ],
    ];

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
        if ($excludeId) {
            $builder->where('id !=', $excludeId);
        }

        return $builder->get(1)->getRowArray() !== null;
    }

    public function countActiveAdmins(): int
    {
        return $this->where('role', 'ADMIN')->where('is_active', 1)->countAllResults();
    }
}
