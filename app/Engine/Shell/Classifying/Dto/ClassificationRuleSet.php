<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Parsing\Dto\Argument;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * The classification rules the journal ships, as its JSON file holds them: each program's rules by name, and
 * the wrappers by their program and the subcommands that make it one, such as docker exec.
 */
final class ClassificationRuleSet extends JournalDto
{
    /**
     * @param  array<string, ProgramRuleSet>  $programs
     * @param  array<string, WrapperRule>  $wrappers
     */
    public function __construct(
        #[DataCollectionOf(ProgramRuleSet::class)]
        public readonly array $programs,
        #[DataCollectionOf(WrapperRule::class)]
        public readonly array $wrappers,
    ) {}

    /**
     * The program a name stands for: the program that goes by it as another spelling, or the name itself.
     */
    public function programNamed(string $name): string
    {
        foreach ($this->programs as $program => $programRules) {
            if (in_array($name, $programRules->spellings, true)) {
                return $program;
            }
        }

        return $name;
    }

    /**
     * The rules of a program, or none when the journal has none for it.
     *
     * @param  string  $program
     * @return Option<ProgramRuleSet>
     */
    public function rulesOf(string $program): Option
    {
        return Option::fromValue($this->programs[$program] ?? null);
    }

    /**
     * The arguments of a program without the options it takes before its subcommand.
     *
     * @param  string  $program
     * @param  list<Argument>  $arguments
     * @return list<Argument>
     */
    public function withoutLeadingOptions(string $program, array $arguments): array
    {
        foreach ($this->rulesOf($program) as $programRules) {
            return $programRules->withoutLeadingOptions($arguments);
        }

        return $arguments;
    }

    /**
     * The wrapper rule a call of a program follows, or none when it runs no other command.
     *
     * @param  string  $program
     * @param  list<Argument>  $arguments
     * @return Option<WrapperRule>
     */
    public function wrapperOf(string $program, array $arguments): Option
    {
        foreach ($this->wrappers as $name => $wrapper) {
            $isOfProgram = explode(' ', $name)[0] === $program;

            if ($isOfProgram && $wrapper->startsIn($arguments)) {
                return new Some($wrapper);
            }
        }

        return None::create();
    }
}
