<?php

declare(strict_types=1);

namespace Domain\TestExtension\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The note a plan may be written about.
 */
final class AllowNotesReadingData extends CommandData
{
    public function __construct(
        #[Ulid]
        public readonly string $note,
    ) {}
}
