<?php

namespace App\Casts;

use App\Support\AesCrypto;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

class AesCast implements CastsAttributes
{
    public function __construct(private string $type = 'string')
    {
    }

    public function get(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        $plain = AesCrypto::decrypt((string) $value) ?? (string) $value;

        return $this->type === 'int' ? (int) $plain : $plain;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if ($value === null || $value === '') {
            return $value;
        }

        $plain = $this->type === 'int' ? (string) ((int) $value) : (string) $value;

        return AesCrypto::encrypt($plain);
    }
}