<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use DateTimeImmutable;

final readonly class WaitDefinition
{
    public function __construct(
        public RequestDescription $request,
        public DateTimeImmutable|null $dueAt = null,
        public Await|null $await = null,
    ) {}
}
