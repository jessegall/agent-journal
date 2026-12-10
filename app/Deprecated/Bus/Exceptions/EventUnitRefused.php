<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Exceptions;

use RuntimeException;

/**
 * The event unit of a transaction refuses to go on: a failure crossed one of its commands, so it may not commit, or
 * its batch was marked ready a second time.
 *
 * @deprecated
 */
final class EventUnitRefused extends RuntimeException
{
    public static function failedBeforeCommit(string $command): self
    {
        return new self("{$command} cannot commit: a command or transaction listener of its transaction failed.");
    }

    /**
     * A command joined to the outer one failed and the outer handler caught it and went on: half of it would commit.
     */
    public static function ignoredFailure(string $outer, string $inner): self
    {
        return new self(
            "The command {$inner}, dispatched inside {$outer}, failed and {$outer} caught it and went on; without a savepoint half of {$inner} would commit, so let the failure end the whole command.",
        );
    }

    public static function nothingPending(): self
    {
        return new self('The event unit was asked for a pending fact while none waits.');
    }

    public static function readyTwice(): self
    {
        return new self('The batch of an event unit was marked ready twice; a commit releases it once.');
    }

    public static function resultOutsideUnit(string $method): self
    {
        return new self("{$method} gave a fact or later work outside a transaction; answer it inside a command.");
    }
}
