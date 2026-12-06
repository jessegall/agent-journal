<?php

declare(strict_types=1);

namespace App\Bus\Routines;

final readonly class RoutineType
{
    public function __construct(public string $name, public int $version) {}

    public function key(): string
    {
        return $this->name.'@'.$this->version;
    }
}
