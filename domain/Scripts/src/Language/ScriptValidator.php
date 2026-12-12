<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Reflection\Reflector;
use Domain\Scripts\Language\Nodes\Operand;
use Domain\Scripts\Language\Nodes\ScriptHandler;

/**
 * Checks that a parsed script uses only events, commands and objects the journal has.
 */
final class ScriptValidator
{
    /**
     * The objects a script reads.
     */
    public const array OBJECTS = [
        'hook',
        'event',
    ];

    /**
     * Fails unless every handler of the script can run.
     */
    public static function validate(ParsedScript $script): void
    {
        foreach ($script->handlers as $handler) {
            self::assertRunnable($handler);
        }
    }

    /**
     * Fails when the handler names an unknown event or object, or a statement cannot run.
     */
    private static function assertRunnable(ScriptHandler $handler): void
    {
        $isUnknownEvent = $handler->isEvent && ! Reflector::isTypeAssignableTo($handler->trigger, BusMessage::class);

        if ($isUnknownEvent) {
            throw ScriptSyntaxError::at(0, "No event {$handler->trigger} exists.");
        }

        foreach ($handler->operands() as $operand) {
            self::assertKnownObject($operand);
        }

        foreach ($handler->statements as $statement) {
            $statement->assertRunnable();
        }
    }

    /**
     * Fails when the operand reads an object a script does not have.
     */
    private static function assertKnownObject(Operand $operand): void
    {
        if (self::isUnknownObject($operand)) {
            throw ScriptSyntaxError::at(0, "A script reads no {$operand->path[0]}.");
        }
    }

    /**
     * Whether the operand names an object the script does not know.
     */
    private static function isUnknownObject(Operand $operand): bool
    {
        return $operand->isField() && ! in_array($operand->path[0], self::OBJECTS, true);
    }
}
