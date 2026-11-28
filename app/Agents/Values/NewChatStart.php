<?php

declare(strict_types=1);

namespace App\Agents\Values;

/**
 * How the New chat dialog starts the new agent's chat: the effort it runs at, the chat's title (the agent's name
 * when none) and the first message, sent once the agent has started.
 */
final readonly class NewChatStart
{
    /**
     * The most characters a chat title keeps.
     */
    public const int TITLE_MAXIMUM = 120;

    public function __construct(
        public string $effort,
        public string|null $title,
        public string|null $firstMessage,
    ) {}
}
