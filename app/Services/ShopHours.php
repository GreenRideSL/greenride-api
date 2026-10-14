<?php

namespace App\Services;

class ShopHours
{
    public function isOpen(?array $hours): ?bool
    {
        return $hours === null ? null : false;
    }
}
