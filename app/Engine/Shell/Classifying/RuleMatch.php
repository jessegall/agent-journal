<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Classifying\Dto\ClassificationRule;
use App\Engine\Shell\Classifying\Dto\SegmentClassification;
use App\Engine\Shell\Classifying\Enums\UnresolvedReason;
use App\Engine\Shell\Parsing\Dto\Argument;

/**
 * Matches a program's arguments against its rules one after another: it keeps the first rule they fit, and else the
 * reason of the rule whose subcommands they match furthest.
 */
final class RuleMatch
{
    /**
     * @var Option<ClassificationRule>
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
    public function tries(ClassificationRule $rule): bool
    {
        $length = $rule->subcommandLength($this->arguments);

        if ($length->isEmpty()) {
            return false;
        }

        $rest = array_slice($this->arguments, $length->get());
        $reading = $rule->readingOf($rest);
        $refusal = $reading->refusal();

        $this->keep($rule, $reading, $length->get(), $refusal);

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

        if ($rule->runsUnseenSource) {
            return SegmentClassification::unknown($this->program, UnresolvedReason::InterpretedSource);
        }

        if ($reading->isUncertain()) {
            return SegmentClassification::unknown($this->program, UnresolvedReason::UncertainOption);
        }

        return SegmentClassification::known($this->program, $reading->actions(), $rule->tools)
            ->withOnlyReads($reading->readOnlyProof());
    }

    /**
     * Keeps the rule when the arguments fit it, or its refusal when it is the furthest match so far.
     *
     * @param  ClassificationRule  $rule
     * @param  ArgumentReading  $reading
     * @param  Option<UnresolvedReason>  $refusal
     * @param  int  $length
     */
    private function keep(
        ClassificationRule $rule,
        ArgumentReading $reading,
        int $length,
        Option $refusal = new None(),
    ): void {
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
