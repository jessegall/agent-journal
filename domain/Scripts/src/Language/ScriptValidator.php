<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Reflection\Reflector;
use App\Engine\Scripting\Contracts\ScriptValidation;
use Domain\Scripts\Language\Lexing\SourcePosition;
use Override;

/**
 * Validates that a parsed script uses only events, commands and objects the journal has: each node hands it what it
 * names, and it gathers the problems.
 */
final class ScriptValidator implements ScriptValidation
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
            $this->refuse($position->line, __('scripts.language.validator.event.refuse', ['class' => $class]));
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function field(array $path, int $line): void
    {
        if (! in_array($path[0], self::OBJECTS, true)) {
            $this->refuse($line, __('scripts.language.validator.field.refuse', ['path' => $path[0]]));
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function command(string $class, int $line): void
    {
        if (! Reflector::isStrictSubtype($class, Command::class)) {
            $this->refuse($line, __('scripts.language.validator.command.refuse', ['class' => $class]));
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function refuse(int $line, string $reason): void
    {
        $this->problems[] = ScriptSyntaxError::at($line, $reason);
    }
}
