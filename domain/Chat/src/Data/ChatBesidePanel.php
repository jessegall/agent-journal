<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Domain\Chat\Enums\AgentPanel;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One of an agent's panels the chat page's address opens beside the chat: the panel and the agent it shows.
 */
#[TypeScript]
final class ChatBesidePanel extends Data
{
    public function __construct(
        public readonly AgentPanel $panel,
        #[Ulid]
        public readonly string $agentId,
    ) {}
}
