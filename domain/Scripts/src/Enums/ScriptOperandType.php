<?php

declare(strict_types=1);

namespace Domain\Scripts\Enums;

use Domain\Scripts\Data\BooleanOperand;
use Domain\Scripts\Data\DispatchOperand;
use Domain\Scripts\Data\LogicalOperand;
use Domain\Scripts\Data\NamedCommand;
use Domain\Scripts\Data\ScriptOperand;
use Domain\Scripts\Data\TextOperand;

/**
 * What a script instruction acts on: a named command it runs, a condition it tests, or a text it says.
 *
 * @deprecated
 */
enum ScriptOperandType: string
{
    case Command = 'command';
    case Condition = 'condition';
    case Logic = 'logic';
    case Dispatch = 'dispatch';
    case Text = 'text';

    /**
     * The Data class of an operand of this type.
     *
     * @return class-string<ScriptOperand>
     */
    public function dataClass(): string
    {
        return match ($this) {
            self::Command => NamedCommand::class,
            self::Condition => BooleanOperand::class,
            self::Logic => LogicalOperand::class,
            self::Dispatch => DispatchOperand::class,
            self::Text => TextOperand::class,
        };
    }
}
