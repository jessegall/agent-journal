<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Reflection\Reflector;
use Domain\Scripts\Language\Lexing\SourcePosition;

/**
 * Validates that a parsed script uses only events, commands and objects the journal has: each node hands it what it
 * names, and it gathers the problems.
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
     * @var list<ScriptSyntaxError>
     */
    private array $problems = [];

    private function __construct() {}

    /**
     * What keeps the script from running, in the order of the script; none when it can run.
     *
     * @return list<ScriptSyntaxError>
     */
    public static function problemsOf(ParsedScript $script): array
    {
        $validator = new self();

        foreach ($script->handlers as $handler) {
            $handler->validate($validator);
        }

        return $validator->problems;
    }

    /**
     * Fails with the first problem unless every handler of the script can run.
     */
    public static function validate(ParsedScript $script): void
    {
        foreach (self::problemsOf($script) as $problem) {
            throw $problem;
        }
    }

    /**
     * Adds a problem unless the event a handler names exists.
     */
    public function event(string $class, SourcePosition $position): void
    {
        if (! Reflector::matchesType($class, BusMessage::class)) {
            $this->refuse($position, __('scripts.language.validator.event.refuse', ['class' => $class]));
        }
    }

    /**
     * Adds a problem unless the field is read from an object a script has.
     *
     * @param  non-empty-list<string>  $path
     */
    public function field(array $path, SourcePosition $position): void
    {
        if (! in_array($path[0], self::OBJECTS, true)) {
            $this->refuse($position, __('scripts.language.validator.field.refuse', ['path' => $path[0]]));
        }
    }

    /**
     * Adds a problem unless the command a statement names exists.
     */
    public function command(string $class, SourcePosition $position): void
    {
        if (! Reflector::isStrictSubtype($class, Command::class)) {
            $this->refuse($position, __('scripts.language.validator.command.refuse', ['class' => $class]));
        }
    }

    /**
     * Adds a problem at the position.
     */
    public function refuse(SourcePosition $position, string $reason): void
    {
        $this->problems[] = ScriptSyntaxError::at($position->line, $reason);
    }
}
