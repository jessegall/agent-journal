<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

/**
 * The words that started a turn of an agent, with the chat the agent works in.
 */
final readonly class ChatPrompt
{
    public function __construct(
        public string $prompt,
        public string $actorId,
        public string $chatInboxId,
    ) {}
}
