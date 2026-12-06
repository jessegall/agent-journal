<?php

declare(strict_types=1);

namespace App\Bus\Routines;

final readonly class Timer
{
    public function __construct(public int $seconds) {}
}
