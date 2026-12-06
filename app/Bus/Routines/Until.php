<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use DateTimeImmutable;

final readonly class Until
{
    public function __construct(public DateTimeImmutable $at) {}
}
