<?php

declare(strict_types=1);

namespace App\Engine\Fixtures;

final class Names
{
    public function namespaceOf(string $name): string
    {
        return "{$name}\\{$name}Extension";
    }
}
