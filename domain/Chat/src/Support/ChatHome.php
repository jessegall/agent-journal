<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Sessions\Contracts\AgentDirectory;
use App\Web\Contracts\HomeDestination;

/**
 * Home opens the main agent's chat; with no main agent yet there is no chat to open.
 */
final readonly class ChatHome implements HomeDestination
{
    public function __construct(private AgentDirectory $agents) {}

    public function address(): string|null
    {
        return $this->agents->mainAgentId()
            ->map(fn (string $agent) => route('chat.agent-chat', ['agent' => $agent], false))
            ->getOrElse(null);
    }
}
