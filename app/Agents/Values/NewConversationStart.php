<?php

declare(strict_types=1);

namespace App\Agents\Values;

/**
 * How the dialog that starts a new agent starts the new agent's conversation: the effort it runs at, the conversation's title (the agent's name
 * when none) and the first message, sent once the agent has started.
 */
final readonly class NewConversationStart
{
    /**
     * The most characters a conversation title keeps.
     */
    public const int TITLE_MAXIMUM = 120;

    public function __construct(
        public string $effort,
        public string|null $title,
        public string|null $firstMessage,
    ) {}
}
