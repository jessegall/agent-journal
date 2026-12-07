<?php

declare(strict_types=1);

namespace Domain\Scripts\Enums;

use App\Scripts\Data\BooleanOperand;
use App\Scripts\Data\DispatchOperand;
use App\Scripts\Data\LogicalOperand;
use App\Scripts\Data\NamedCommand;
use App\Scripts\Data\ScriptOperand;
use App\Scripts\Data\TextOperand;

/**
 * What a script instruction acts on: a named command it runs, a condition it tests, or a text it says.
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
