<?php

declare(strict_types=1);

namespace Domain\TestExtension\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The plan that reads the notes, and the project of its tasks.
 */
final class ExtendNotesReadingData extends CommandData
{
    public function __construct(
        #[Ulid]
        public readonly string $plan,
        #[Max(191)]
        public readonly string $project,
    ) {}
}
