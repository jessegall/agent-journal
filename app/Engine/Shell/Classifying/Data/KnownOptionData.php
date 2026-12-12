<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\Data;

use Spatie\LaravelData\Data;

/**
 * An option a program accepts, by its names, and whether it takes a value or must be given.
 */
final class KnownOptionData extends Data
{
    /**
     * @param  list<string>  $names
     */
    public function __construct(
        public readonly array $names,
        public readonly bool $takesValue = false,
        public readonly bool $isRequired = false,
    ) {}

    /**
     * Whether the argument is this option: one of its names, or --name=value for a long option that takes a value.
     */
    public function matches(string $argument): bool
    {
        return in_array($argument, $this->names, true) || $this->carriesValue($argument);
    }

    /**
     * Whether the argument names this option alone, so its value is the next argument.
     */
    public function takesNextArgument(string $argument): bool
    {
        return $this->takesValue && in_array($argument, $this->names, true);
    }

    /**
     * Whether this option has the one letter name -letter.
     */
    public function hasLetter(string $letter): bool
    {
        return in_array("-{$letter}", $this->names, true);
    }

    /**
     * Whether the argument holds this option and its value together, --name=value.
     */
    private function carriesValue(string $argument): bool
    {
        return $this->takesValue && array_any($this->names, $this->isValuePrefixOf($argument));
    }

    /**
     * Gives whether a long name followed by = starts the argument.
     *
     * @return callable(string): bool
     */
    private function isValuePrefixOf(string $argument): callable
    {
        return fn (string $name) => str_starts_with($name, '--') && str_starts_with($argument, "{$name}=");
    }
}
