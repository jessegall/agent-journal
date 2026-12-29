<?php

declare(strict_types=1);

namespace Domain\TestExtension\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The agent to stop reading the notes.
 */
final class StopNotesAgentData extends CommandData
{
    public function __construct(
        #[Ulid]
        public readonly string $agent,
    ) {}
}
