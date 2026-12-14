<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\Data;

use App\Engine\Data\JournalData;
use App\Engine\Shell\Classifying\Dtos\SegmentClassification;
use App\Engine\Shell\Classifying\RuleMatch;
use App\Engine\Shell\Parsing\Dtos\Argument;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * The rules of one program and the other names it goes by; its rules are tried longest subcommand list first.
 */
final class ProgramRuleSetData extends JournalData
{
    /**
     * @param  list<string>  $spellings
     * @param  list<ClassificationRuleData>  $rules
     */
    public function __construct(
        public readonly array $spellings,
        #[DataCollectionOf(ClassificationRuleData::class)]
        public readonly array $rules,
    ) {}

    /**
     * What the program does with these arguments.
     *
     * @param  string  $program
     * @param  list<Argument>  $arguments
     * @return SegmentClassification
     */
    public function classify(string $program, array $arguments): SegmentClassification
    {
        $match = new RuleMatch($program, $arguments);

        foreach ($this->longestFirst() as $rule) {
            if ($match->tries($rule)) {
                break;
            }
        }

        return $match->classification();
    }

    /**
     * The rules ordered by how many subcommands they name, most first, keeping their order otherwise.
     *
     * @return list<ClassificationRuleData>
     */
    private function longestFirst(): array
    {
        $rules = $this->rules;

        usort($rules, self::byLength(...));

        return $rules;
    }

    /**
     * Orders two rules by how many subcommands they name, most first.
     */
    private static function byLength(ClassificationRuleData $first, ClassificationRuleData $second): int
    {
        return count($second->subcommands) <=> count($first->subcommands);
    }
}
