<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\Shell\Classifying\Enums\Action;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * A program that runs another program after its own options, such as sudo, env or timeout: what it does itself and
 * how its own arguments are read.
 */
final class WrapperRuleData extends JournalData
{
    /**
     * @param  list<Action>  $actions
     * @param  list<KnownOptionData>  $options
     * @param  bool  $takesAssignments
     * @param  int  $leadingOperands
     * @param  bool  $runsEchoWithoutCommand
     */
    public function __construct(
        public readonly array $actions,
        #[DataCollectionOf(KnownOptionData::class)]
        public readonly array $options,
        public readonly bool $takesAssignments = false,
        public readonly int $leadingOperands = 0,
        public readonly bool $runsEchoWithoutCommand = false,
    ) {}

    /**
     * The option of the wrapper the argument is, or none.
     *
     * @param  string  $argument
     * @return Option<KnownOptionData>
     */
    public function optionFor(string $argument): Option
    {
        return Option::fromValue(array_find($this->options, $this->matchesArgument($argument)));
    }

    /**
     * Gives whether an option matches the argument.
     *
     * @param  string  $argument
     * @return callable(KnownOptionData): bool
     */
    private function matchesArgument(string $argument): callable
    {
        return fn (KnownOptionData $option) => $option->matches($argument);
    }
}
