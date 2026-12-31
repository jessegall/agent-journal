<?php

declare(strict_types=1);

namespace Domain\TestExtension\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The yes that is taken back.
 */
final class ForbidNotesReadingData extends CommandData
{
    public function __construct(
        #[Ulid]
        public readonly string $approval,
    ) {}
}
