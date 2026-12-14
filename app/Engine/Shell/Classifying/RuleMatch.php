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

    /**
     * @var Option<ArgumentReading>
     */
    private Option $fitReading;

    private UnresolvedReason $closestRefusal = UnresolvedReason::UnknownSubcommand;

    private int $closestLength = -1;

    /**
     * @param  string  $program
     * @param  list<Argument>  $arguments
     */
    public function __construct(
        private readonly string $program,
        private readonly array $arguments,
    ) {
        $this->fit = None::create();
        $this->fitReading = None::create();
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
        $reading = $rule->readingOf($rest);
        $refusal = $reading->refusal();

        $this->keep($rule, $reading, $refusal, $length->get());

        return $refusal->isEmpty();
    }

    /**
     * The program's segment: what the fitting rule declares, or unknown for the closest refusal.
     */
    public function classification(): SegmentClassification
    {
        if ($this->fit->isEmpty()) {
            return SegmentClassification::unknown($this->program, $this->closestRefusal);
        }

        $rule = $this->fit->get();
        $reading = $this->fitReading->get();

        if ($reading->isUncertain()) {
            return SegmentClassification::unknown($this->program, UnresolvedReason::UncertainOption);
        }

        return SegmentClassification::known($this->program, $reading->actions(), $rule->tools);
    }

    /**
     * Keeps the rule when the arguments fit it, or its refusal when it is the furthest match so far.
     *
     * @param  ClassificationRuleData  $rule
     * @param  ArgumentReading  $reading
     * @param  Option<UnresolvedReason>  $refusal
     * @param  int  $length
     */
    private function keep(ClassificationRuleData $rule, ArgumentReading $reading, Option $refusal, int $length): void
    {
        if ($refusal->isEmpty()) {
            $this->fit = new Some($rule);
            $this->fitReading = new Some($reading);

            return;
        }

        $isFurthest = $length > $this->closestLength;

        if ($isFurthest) {
            $this->closestRefusal = $refusal->get();
            $this->closestLength = $length;
        }
    }
}
