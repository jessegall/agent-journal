<?php

declare(strict_types=1);

namespace Domain\TestExtension\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What an agent wants to know from the notes, and the profile of the agent that looks for it.
 */
final class StartNotesReaderData extends CommandData
{
    public function __construct(
        #[Ulid]
        public readonly string $profile,
        #[Filled, Max(2000)]
        public readonly string $question,
    ) {}
}
