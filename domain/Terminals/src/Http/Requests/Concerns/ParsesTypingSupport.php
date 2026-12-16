<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests\Concerns;

/**
 * Reads whether the terminal that sends the request can type a waiting message into its program.
 */
trait ParsesTypingSupport
{
    /**
     * Whether the terminal can type into its program; yes when it does not say, as terminals before the question could.
     */
    public function canType(): bool
    {
        return $this->header('Journal-Typing', 'yes') !== 'no';
    }
}
