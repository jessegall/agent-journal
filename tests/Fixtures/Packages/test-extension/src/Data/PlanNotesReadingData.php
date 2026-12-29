<?php

declare(strict_types=1);

namespace Domain\TestExtension\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * Which agent reads the notes, and the project its tasks are for.
 */
final class PlanNotesReadingData extends CommandData
{
    public function __construct(
        #[Ulid]
        public readonly string $agent,
        #[Max(191)]
        public readonly string $project,
    ) {}
}
