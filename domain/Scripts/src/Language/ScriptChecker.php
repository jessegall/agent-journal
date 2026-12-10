<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Reflection\Reflector;
use Domain\Scripts\Language\Nodes\Handler;
use Domain\Scripts\Language\Nodes\Operand;

/**
 * Checks a parsed script names only what the journal has: events and commands that exist, the objects a script reads,
 * and nothing that is not available yet.
 */
final class ScriptChecker
{
    /**
     * The objects a script reads.
     */
    public const array OBJECTS = [
        'hook',
        'event',
    ];

    public static function check(ParsedScript $script): void
    {
        foreach ($script->handlers as $handler) {
            self::assertRunnable($handler);
        }
    }

    private static function assertRunnable(Handler $handler): void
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

    private static function assertKnownObject(Operand $operand): void
    {
        if ($operand->isField() && ! in_array($operand->path[0], self::OBJECTS, true)) {
            throw ScriptSyntaxError::at(0, "A script reads no {$operand->path[0]}.");
        }
    }
}
