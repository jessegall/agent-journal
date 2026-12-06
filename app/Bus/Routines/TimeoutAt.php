<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use DateTimeImmutable;

final readonly class TimeoutAt
{
    public function __construct(public DateTimeImmutable $deadlineAt, public Await $request) {}
}
