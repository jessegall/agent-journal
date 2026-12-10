<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Exceptions\ConversationNotStarted;
use PhpOption\Option;

/**
 * A run's conversation id, which the program gives once it starts the conversation.
 */
trait HasSessionId
{
    /**
     * @var Option<string>
     */
    protected Option $sessionId;

    /**
     * The id of the conversation the program started or resumed.
     */
    public function sessionId(): string
    {
        $notStarted = ConversationNotStarted::in(static::class);

        return $this->sessionId->getOrThrow($notStarted);
    }
}
