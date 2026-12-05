<?php

declare(strict_types=1);

namespace Domain\Problems\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use RuntimeException;

/**
 * A problem action the owner is shown the reason for: the problem changed since they saw it, or the action does not
 * apply to it.
 */
final class ProblemRefused extends RuntimeException implements CommandRefusal
{
    public static function changed(): self
    {
        return new self('This problem changed. Refresh problems and try again.');
    }

    public static function recipientUnavailable(): self
    {
        return new self('That agent can no longer take the problem. Choose another; your note stays.');
    }

    public static function withoutConversation(): self
    {
        return new self('Ask for help needs the conversation domain, which this journal does not run.');
    }

    public static function unavailable(): self
    {
        return new self('This action is unavailable. Read the latest problem for what you can do.');
    }
}
