<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * The classification rules the journal ships, as its JSON file holds them: each program's rules by name, and the wrappers.
 */
final class ClassificationRuleSetData extends JournalData
{
    /**
     * @param  array<string, ProgramRuleSetData>  $programs
     * @param  array<string, WrapperRuleData>  $wrappers
     */
    public function __construct(
        #[DataCollectionOf(ProgramRuleSetData::class)]
        public readonly array $programs,
        #[DataCollectionOf(WrapperRuleData::class)]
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
     * @return Option<ProgramRuleSetData>
     */
    public function rulesOf(string $program): Option
    {
        return Option::fromValue($this->programs[$program] ?? null);
    }

    /**
     * The wrapper rule of a program, or none when it is no wrapper.
     *
     * @param  string  $program
     * @return Option<WrapperRuleData>
     */
    public function wrapperOf(string $program): Option
    {
        return Option::fromValue($this->wrappers[$program] ?? null);
    }
}
