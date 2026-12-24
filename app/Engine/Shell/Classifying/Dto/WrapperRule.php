<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use App\Engine\Shell\Classifying\ArgumentCursor;
use App\Engine\Shell\Classifying\Enums\Action;
use App\Engine\Shell\Classifying\Enums\ReadOnlyProof;
use App\Engine\Shell\Parsing\Dto\Argument;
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
     * @param  list<string>  $subcommands  the words after the program that make it a wrapper, such as exec for docker
     * @param  ReadOnlyProof  $onlyReads  how sure it is that the wrapper itself leaves every file as it is
     */
    public function __construct(
        public readonly array $actions,
        #[DataCollectionOf(KnownOption::class)]
        public readonly array $options,
        public readonly bool $takesAssignments = false,
        public readonly int $leadingOperands = 0,
        public readonly bool $runsEchoWithoutCommand = false,
        public readonly array $subcommands = [],
        public readonly ReadOnlyProof $onlyReads = ReadOnlyProof::Unproven,
    ) {}

    /**
     * Whether the arguments start with the wrapper's subcommands.
     *
     * @param  list<Argument>  $arguments
     * @return bool
     */
    public function startsIn(array $arguments): bool
    {
        $cursor = new ArgumentCursor($arguments);

        foreach ($this->subcommands as $subcommand) {
            if (! $cursor->isAt($subcommand)) {
                return false;
            }

            $cursor->advance();
        }

        return true;
    }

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
     * Whether the argument is an option whose value is the next argument.
     */
    public function takesNextArgument(string $argument): bool
    {
        return $this->optionFor($argument)
            ->filter(static fn (KnownOption $option): bool => $option->takesNextArgument($argument))
            ->isDefined();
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
