<?php

declare(strict_types=1);

namespace App\States\Exceptions;

use App\States\RootState;
use App\States\StartPayloads\SessionStart;
use LogicException;

final class InvalidBaseState extends LogicException
{
    public static function for(string $class): self
    {
        return new self(
            "{$class}, named in journal.sessions.base_states, must be a state that starts from "
            .SessionStart::class.'.',
        );
    }

    public static function notRootFirst(): self
    {
        return new self(
            'journal.sessions.base_states must start with '.RootState::class.', the bottom of every stack.',
        );
    }
}
