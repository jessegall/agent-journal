<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Exceptions;

use App\Deprecated\States\RootState;
use App\Deprecated\States\StartPayloads\SessionStart;
use LogicException;

/**
 * @deprecated
 */
final class InvalidBaseState extends LogicException
{
    public static function for(string $class): self
    {
        return new self(
            "{$class} must be a base state that starts from "
            .SessionStart::class.'.',
        );
    }

    public static function notRootFirst(): self
    {
        return new self(
            'journal.sessions.base_states must start with '.RootState::class.', the bottom of every stack.',
        );
    }

    public static function repeated(string $key): self
    {
        return new self("The session base states register {$key} more than once.");
    }
}
