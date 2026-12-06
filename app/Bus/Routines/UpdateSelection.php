<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use DateTimeImmutable;

final readonly class UpdateSelection
{
    public function __construct(
        public string $runId,
        public string|null $suspensionId,
        public int $afterSequence,
        public DateTimeImmutable|null $deadlineAt = null,
    ) {}
}
