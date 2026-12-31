<?php

declare(strict_types=1);

namespace App\Http\Middleware;

final class OnlyOpen
{
    public static function named(string $name): string
    {
        return $name;
    }
}
