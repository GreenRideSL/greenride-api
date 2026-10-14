<?php

namespace App\Services;

class RequestFingerprint
{
    public function hash(array $data): string
    {
        return hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
    }
}
