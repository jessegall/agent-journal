<?php

declare(strict_types=1);

namespace Domain\Plans\Resources;

use App\Engine\Data\JournalResource;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A task's place in a phase, as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class PhaseTaskResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $phaseId,
        #[Ulid]
        public readonly string $taskId,
        public readonly int $position,
    ) {}
}
