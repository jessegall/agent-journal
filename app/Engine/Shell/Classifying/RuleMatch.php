<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying;

use App\Engine\Shell\Classifying\Data\ClassificationRuleData;
use App\Engine\Shell\Classifying\Dtos\SegmentClassification;
use App\Engine\Shell\Classifying\Enums\UnresolvedReason;
use App\Engine\Shell\Parsing\Dtos\Argument;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Matches a program's arguments against its rules one after another: it keeps the first rule they fit, and else the
 * reason of the rule whose subcommands they match furthest.
 */
final class RuleMatch
{
    /**
     * @var Option<ClassificationRuleData>
     */
    private Option $fit;

    private UnresolvedReason $closestRefusal = UnresolvedReason::UnknownSubcommand;

    private int $closestLength = -1;

    /**
     * @param  list<Argument>  $arguments
     */
    public function __construct(
        private readonly string $program,
        private readonly array $arguments,
    ) {
        $this->fit = None::create();
    }

    /**
     * Tries a rule, and says whether the arguments fit it.
     */
    public function tries(ClassificationRuleData $rule): bool
    {
        $length = $rule->subcommandLength($this->arguments);

        if ($length->isEmpty()) {
            return false;
        }

        $rest = array_slice($this->arguments, $length->get());
        $refusal = $rule->refusalOf($rest);
        $this->keep($rule, $refusal, $length->get());

        return $refusal->isEmpty();
    }

    /**
     * The program's segment: what the fitting rule declares, or unknown for the closest refusal.
     */
    public function classification(): SegmentClassification
    {
        if ($this->fit->isEmpty()) {
            return SegmentClassification::unknown(new Some($this->program), $this->closestRefusal);
        }

        $rule = $this->fit->get();

        return SegmentClassification::known($this->program, $rule->actions, $rule->tools);
    }

    /**
     * Keeps the rule when the arguments fit it, or its refusal when it is the furthest match so far.
     *
     * @param  Option<UnresolvedReason>  $refusal
     */
    private function keep(ClassificationRuleData $rule, Option $refusal, int $length): void
    {
        if ($refusal->isEmpty()) {
            $this->fit = new Some($rule);

            return;
        }

        $isFurthest = $length > $this->closestLength;

        if ($isFurthest) {
            $this->closestRefusal = $refusal->get();
            $this->closestLength = $length;
        }
    }
}
