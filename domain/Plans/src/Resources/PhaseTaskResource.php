<?php

declare(strict_types=1);

namespace Domain\Plans\Resources;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * A task's place in a phase, as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class PhaseTaskResource extends Resource
{
    public function __construct(
        public readonly string $id,
        public readonly string $phaseId,
        public readonly string $taskId,
        public readonly int $position,
    ) {}
}
