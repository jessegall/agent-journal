<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Shell\Classifying\ArgumentCursor;
use App\Engine\Shell\Classifying\RuleMatch;
use App\Engine\Shell\Parsing\Dto\Argument;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * The rules of one program and the other names it goes by; its rules are tried longest subcommand list first.
 */
final class ProgramRuleSet extends JournalDto
{
    /**
     * @param  list<string>  $spellings
     * @param  list<ClassificationRule>  $rules
     * @param  list<KnownOption>  $leadingOptions  the options the program takes before its subcommand
     * @param  list<CommandGroup>  $groups
     */
    public function __construct(
        public readonly array $spellings,
        #[DataCollectionOf(ClassificationRule::class)]
        public readonly array $rules,
        #[DataCollectionOf(KnownOption::class)]
        public readonly array $leadingOptions = [],
        #[DataCollectionOf(CommandGroup::class)]
        public readonly array $groups = [],
    ) {}

    /**
     * The arguments without the options that stand before the subcommand, and before the subcommand of a group.
     *
     * @param  list<Argument>  $arguments
     * @return list<Argument>
     */
    public function withoutLeadingOptions(array $arguments): array
    {
        $rest = KnownOption::passOver($this->leadingOptions, $arguments);

        foreach ($this->groups as $group) {
            $isInGroup = new ArgumentCursor($rest)->isAt($group->subcommand);

            if ($isInGroup) {
                return [$rest[0], ...KnownOption::passOver($group->options, array_slice($rest, 1))];
            }
        }

        return $rest;
    }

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
     * @return list<ClassificationRule>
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
    private static function byLength(ClassificationRule $first, ClassificationRule $second): int
    {
        return count($second->subcommands) <=> count($first->subcommands);
    }
}
