<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Support\EnvironmentVariable;
use App\Engine\Options\Option;
use SensitiveParameter;

/**
 * The environment a container or a command run in one finds: its variables by name, each set once.
 */
final class EnvironmentVariableBag extends JournalDto
{
    /**
     * Each variable by its name.
     *
     * @var array<string, EnvironmentVariable>
     */
    private readonly array $variables;

    public function __construct(EnvironmentVariable ...$variables)
    {
        $names = array_map(self::nameOf(...), $variables);

        $this->variables = array_combine($names, $variables);
    }

    /**
     * The same environment with the variable set to the value, in place of one of the same name.
     */
    public function with(string $name, #[SensitiveParameter] string $value): self
    {
        $variable = $this->variableNamed($name)->withValue($value);

        return $this->withVariable($variable);
    }

    /**
     * The same environment with the variable, in place of one of the same name.
     */
    public function withVariable(EnvironmentVariable $variable): self
    {
        $variables = [...$this->without($variable->name), $variable];

        return new self(...$variables);
    }

    /**
     * The same environment with every variable of the other one, which wins where both name a variable.
     */
    public function merge(self $other): self
    {
        $others = array_values($other->variables);

        return array_reduce($others, self::withOne(...), $this);
    }

    /**
     * The value of the variable of the name, or none when it is not set.
     *
     * @param  string  $name
     * @return Option<string>
     */
    public function valueOf(string $name): Option
    {
        return $this->variableNamed($name)->value;
    }

    /**
     * Whether a variable of the name is set.
     */
    public function has(string $name): bool
    {
        return $this->valueOf($name)->isDefined();
    }

    /**
     * Whether the environment has no variables.
     */
    public function isEmpty(): bool
    {
        return $this->variables === [];
    }

    /**
     * Every variable as Docker's API takes it, NAME=value.
     *
     * @return list<string>
     */
    public function entries(): array
    {
        $variables = array_values($this->variables);

        return array_map(self::entryOf(...), $variables);
    }

    /**
     * Every entry but the one of the name, sorted.
     *
     * @param  string  $name
     * @return list<string>
     */
    public function sortedEntriesWithout(string $name): array
    {
        $entries = array_map(self::entryOf(...), $this->without($name));

        sort($entries);

        return $entries;
    }

    /**
     * The variable of the name, or one of that name without a value.
     */
    private function variableNamed(string $name): EnvironmentVariable
    {
        return $this->variables[$name] ?? new EnvironmentVariable($name);
    }

    /**
     * The variables but the one of the name.
     *
     * @param  string  $name
     * @return list<EnvironmentVariable>
     */
    private function without(string $name): array
    {
        $kept = array_diff_key($this->variables, [$name => true]);

        return array_values($kept);
    }

    /**
     * The environment with one more variable.
     */
    private static function withOne(self $environment, EnvironmentVariable $variable): self
    {
        return $environment->withVariable($variable);
    }

    /**
     * The name of one variable.
     */
    private static function nameOf(EnvironmentVariable $variable): string
    {
        return $variable->name;
    }

    /**
     * The entry of one variable.
     */
    private static function entryOf(EnvironmentVariable $variable): string
    {
        return $variable->entry();
    }
}
