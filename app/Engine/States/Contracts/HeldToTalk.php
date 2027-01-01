<?php

declare(strict_types=1);

namespace App\Engine\States\Contracts;

/**
 * A state that may hold an agent to talking, so its rules also judge a call no hook named and a tool without a card.
 */
interface HeldToTalk
{
    /**
     * Whether it holds the agent now.
     */
    public function isHeldToTalk(): bool;

    /**
     * Whether it holds the agent for the words from outside in the record.
     */
    public function holdsWordsOf(string $recordId): bool;
}
