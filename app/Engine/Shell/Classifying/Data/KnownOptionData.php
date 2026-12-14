<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\Data;

use App\Engine\Data\JournalData;
use App\Engine\Shell\Classifying\Enums\Action;

/**
 * An option a program accepts, by its names, and whether it takes a value or must be given.
 */
final class KnownOptionData extends JournalData
{
    /**
     * @param  list<string>  $names
     * @param  bool  $takesValue
     * @param  bool  $isRequired
     * @param  list<Action>  $actions  the actions the command takes with this option in place of its rule's; none
     *                                 when the option does not change them
     * @param  bool  $isUncertain
     */
    public function __construct(
        public readonly array $names,
        public readonly bool $takesValue = false,
        public readonly bool $isRequired = false,
        public readonly array $actions = [],
        public readonly bool $isUncertain = false,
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
     * @param  string  $argument
     * @return callable(string): bool
     */
    private function isValuePrefixOf(string $argument): callable
    {
        return fn (string $name) => str_starts_with($name, '--') && str_starts_with($argument, "{$name}=");
    }
}
