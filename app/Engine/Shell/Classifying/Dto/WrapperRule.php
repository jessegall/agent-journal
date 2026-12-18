<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use App\Engine\Shell\Classifying\Enums\Action;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * A program that runs another program after its own options, such as sudo, env or timeout: what it does itself and
 * how its own arguments are read.
 */
final class WrapperRule extends JournalDto
{
    /**
     * @param  list<Action>  $actions
     * @param  list<KnownOption>  $options
     * @param  bool  $takesAssignments
     * @param  int  $leadingOperands
     * @param  bool  $runsEchoWithoutCommand
     */
    public function __construct(
        public readonly array $actions,
        #[DataCollectionOf(KnownOption::class)]
        public readonly array $options,
        public readonly bool $takesAssignments = false,
        public readonly int $leadingOperands = 0,
        public readonly bool $runsEchoWithoutCommand = false,
    ) {}

    /**
     * The option of the wrapper the argument is, or none.
     *
     * @param  string  $argument
     * @return Option<KnownOption>
     */
    public function optionFor(string $argument): Option
    {
        return Option::fromValue(array_find($this->options, $this->matchesArgument($argument)));
    }

    /**
     * Gives whether an option matches the argument.
     *
     * @param  string  $argument
     * @return callable(KnownOption): bool
     */
    private function matchesArgument(string $argument): callable
    {
        return fn (KnownOption $option) => $option->matches($argument);
    }
}
