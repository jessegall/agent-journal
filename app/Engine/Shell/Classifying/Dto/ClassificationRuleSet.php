<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * The classification rules the journal ships, as its JSON file holds them: each program's rules by name, and the wrappers.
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
     * The wrapper rule of a program, or none when it is no wrapper.
     *
     * @param  string  $program
     * @return Option<WrapperRule>
     */
    public function wrapperOf(string $program): Option
    {
        return Option::fromValue($this->wrappers[$program] ?? null);
    }
}
