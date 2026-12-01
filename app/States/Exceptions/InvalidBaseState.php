<?php

declare(strict_types=1);

namespace App\States\Exceptions;

use App\Sessions\States\ProfileState;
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

    public static function notProfileFirst(): self
    {
        return new self(
            'journal.sessions.base_states must start with '.ProfileState::class.', the bottom of every stack.',
        );
    }
}
