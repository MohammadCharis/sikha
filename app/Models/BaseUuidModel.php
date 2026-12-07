<?php

namespace App\Models;

use CodeIgniter\Model;

abstract class BaseUuidModel extends Model
{
    protected $useAutoIncrement = false;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
    protected $beforeInsert     = ['ensureUuid'];

    protected function ensureUuid(array $data): array
    {
        if (! isset($data['data'])) {
            return $data;
        }
        $key = $this->primaryKey;
        if (! isset($data['data'][$key]) || $data['data'][$key] === '' || $data['data'][$key] === null) {
            $data['data'][$key] = $this->generateUuidV4();
        }

        return $data;
    }

    public function generateUuidV4(): string
    {
        $bytes    = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0F) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3F) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
