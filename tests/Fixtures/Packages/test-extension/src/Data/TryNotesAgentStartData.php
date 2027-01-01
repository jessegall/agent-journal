<?php

declare(strict_types=1);

namespace Domain\TestExtension\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Exists;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The agent whose start to try again, and the chat it waits in.
 */
final class TryNotesAgentStartData extends CommandData
{
    public function __construct(
        #[Ulid, Exists('agents', 'actor_id')]
        public readonly string $actor,
        #[Ulid]
        public readonly string $chat,
    ) {}
}
