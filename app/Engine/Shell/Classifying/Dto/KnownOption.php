<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Shell\Classifying\ArgumentCursor;
use App\Engine\Shell\Classifying\Enums\Action;
use App\Engine\Shell\Parsing\Dto\Argument;

/**
 * An option a program accepts, by its names, and whether it takes a value or must be given.
 */
final class KnownOption extends JournalDto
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
     * The arguments after the options of this list they start with.
     *
     * @param  list<self>  $options
     * @param  list<Argument>  $arguments
     * @return list<Argument>
     */
    public static function passOver(array $options, array $arguments): array
    {
        $cursor = new ArgumentCursor($arguments);

        while ($cursor->isAtOption()) {
            $text = $cursor->text()->get();
            $option = array_find($options, static fn (self $option): bool => $option->matches($text));

            if ($option === null) {
                break;
            }

            $count = $option->takesNextArgument($text) ? 2 : 1;

            $cursor->advance($count);
        }

        return $cursor->rest();
    }

    /**
     * Whether the argument is this option: one of its names, or for one that takes a value --name=value or -c1-80.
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
     * Whether the argument holds this option and its value together, --name=value or -c1-80.
     */
    private function carriesValue(string $argument): bool
    {
        if (! $this->takesValue) {
            return false;
        }

        return array_any($this->names, $this->isValuePrefixOf($argument))
            || array_any($this->names, $this->isLetterBeforeValueIn($argument));
    }

    /**
     * Gives whether a one letter name with its value right after it is the argument. A value that starts with a letter is
     * left out, as it may be another option, such as -delete.
     *
     * @param  string  $argument
     * @return callable(string): bool
     */
    private function isLetterBeforeValueIn(string $argument): callable
    {
        return static fn (string $name): bool => strlen($name) === 2
            && str_starts_with($argument, $name)
            && preg_match('/^[^A-Za-z]/', substr($argument, 2)) === 1;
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
