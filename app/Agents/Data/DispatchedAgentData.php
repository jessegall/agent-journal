<?php

declare(strict_types=1);

namespace App\Agents\Data;

use Spatie\LaravelData\Data;

/**
 * What a dispatch made: the child agent, the inbox it shares with its parent and the brief's message in it.
 */
final class DispatchedAgentData extends Data
{
    public function __construct(
        public readonly string $agentId,
        public readonly string $inboxId,
        public readonly string $messageId,
    ) {}
}
