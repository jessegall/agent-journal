<?php

declare(strict_types=1);

namespace App\Http\Doors;

final class OnlyOpen
{
    public static function named(string $name): string
    {
        return $name;
    }
}
