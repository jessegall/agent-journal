<?php

declare(strict_types=1);

namespace App\Bus\Routines;

final readonly class RoutineScanPage
{
    public const int LIMIT = 100;

    public function __construct(public string|null $afterId = null) {}
}
