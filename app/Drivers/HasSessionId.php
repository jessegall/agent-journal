<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Exceptions\SessionNotStarted;
use App\Engine\Options\Option;

/**
 * A run's session id, which the program gives once it starts it.
 */
trait HasSessionId
{
    /**
     * @var Option<string>
     */
    protected Option $sessionId;

    /**
     * The id of the session the program started or resumed.
     */
    public function sessionId(): string
    {
        $notStarted = SessionNotStarted::in(static::class);

        return $this->sessionId->getOrThrow($notStarted);
    }
}
