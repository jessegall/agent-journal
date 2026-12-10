<?php

declare(strict_types=1);

namespace Domain\Plans\Resources;

use Spatie\LaravelData\Data;

/**
 * A task's place in a phase, as it is sent out.
 */
final class PhaseTaskResource extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $phaseId,
        public readonly string $taskId,
        public readonly int $position,
    ) {}
}
