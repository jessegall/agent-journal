<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Bus\Command;
use App\Engine\Reflection\ReflectedProperty;
use App\Engine\Reflection\Reflector;
use App\Engine\Scripting\Contracts\ScriptValidation;
use App\Engine\Scripting\RegisteredTrigger;
use Domain\Scripts\Language\Grammar\Nodes\HandlerNode;
use Override;

/**
 * Validates that a parsed script names only triggers, values and commands the journal has: each node hands it what it
 * names, and it gathers the problems.
 */
final class ScriptValidator implements ScriptValidation
{
    /**
     * @var list<ScriptSyntaxError>
     */
    private array $problems = [];

    /**
     * The name the values of the handler being validated have in it: hook or event.
     */
    private string $valuesName = '';

    /**
     * The names of the values of the handler being validated.
     *
     * @var list<string>
     */
    private array $valueNames = [];

    private function __construct() {}

    /**
     * What keeps the script from running, in the order of the script; none when it can run.
     *
     * @return list<ScriptSyntaxError>
     */
    public static function problemsOf(ParsedScript $script): array
    {
        $validator = new self();

        foreach ($script->names->unknownUses() as $use) {
            $validator->refuse($use->line, __('scripts.language.validator.unknown_use', ['group' => $use->group]));
        }

        foreach ($script->handlers as $handler) {
            $validator->validateHandler($handler, $script->names);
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
     * {@inheritDoc}
     */
    #[Override]
    public function field(array $path, int $line): void
    {
        $isForeignValues = $path[0] !== $this->valuesName;

        if ($isForeignValues) {
            $this->refuse($line, __('scripts.language.validator.field.refuse', [
                'path' => $path[0],
                'values' => $this->valuesName,
            ]));

            return;
        }

        $names = array_slice($path, 1, 1);
        $isKnownValue = array_intersect($names, $this->valueNames) !== [];

        if (! $isKnownValue) {
            $this->refuse($line, __('scripts.language.validator.field.unknown_value', [
                'values' => $this->valuesName,
                'name' => implode('', $names),
            ]));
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

    /**
     * Adds a problem when the script does not know the handler's trigger, and validates its statements against the
     * values of that trigger.
     */
    private function validateHandler(HandlerNode $handler, ScriptNameResolver $names): void
    {
        if ($handler->trigger->isEmpty()) {
            $this->refuse($handler->line, $names->problemWith($handler->triggerName));

            return;
        }

        $trigger = $handler->trigger->get();

        $this->valuesName = $trigger->valuesName();
        $this->valueNames = self::valueNamesOf($trigger);

        $handler->validate($this);
    }

    /**
     * The names of the values a trigger gives a script.
     *
     * @return list<string>
     */
    private static function valueNamesOf(RegisteredTrigger $trigger): array
    {
        $properties = Reflector::of($trigger->trigger->values())->properties();

        return array_map(static fn (ReflectedProperty $property): string => $property->name(), $properties);
    }
}
