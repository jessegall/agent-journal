<?php

declare(strict_types=1);

namespace App\Bus\Routines;

final class RoutineLock
{
    public static function key(string $id): string
    {
        return 'routine/'.$id;
    }
}
