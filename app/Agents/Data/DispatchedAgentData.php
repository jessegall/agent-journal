<?php

declare(strict_types=1);

namespace App\Agents\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * What a dispatch made: the child agent, the inbox it shares with its parent and the brief's message in it.
 *
 * @deprecated
 */
final class DispatchedAgentData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $agentId,
        #[Ulid]
        public readonly string $inboxId,
        #[Ulid]
        public readonly string $messageId,
    ) {}
}
