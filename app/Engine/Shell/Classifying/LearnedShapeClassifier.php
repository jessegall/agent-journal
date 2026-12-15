<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying;

use App\Engine\Shell\Classifying\Dtos\LineClassification;
use App\Engine\Shell\Classifying\Dtos\SegmentClassification;
use App\Engine\Shell\Classifying\Embedding\SegmentShape;
use App\Engine\Shell\Classifying\Enums\UnresolvedReason;
use App\Engine\Shell\Models\LearnedClassification;
use App\Engine\Shell\Parsing\Dtos\CommandSegment;
use App\Engine\Shell\Parsing\Dtos\ShellLine;
use Override;

/**
 * Classifies a line by the rules first, and each segment the rules do not know by what an agent gave for its exact
 * shape.
 */
final readonly class LearnedShapeClassifier implements Contracts\CommandClassifier
{
    public function __construct(private RuleBasedClassifier $rules, private SegmentShape $shapes) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function classify(ShellLine $line): LineClassification
    {
        $ruled = $this->rules->classify($line);
        $segments = array_map($this->withLearned(...), $line->segments, $ruled->segments);

        return LineClassification::from(['segments' => $segments, 'syntaxActions' => $ruled->syntaxActions]);
    }

    /**
     * The rules' classification of a segment, or what an agent gave for its shape when the rules do not know it.
     */
    private function withLearned(CommandSegment $segment, SegmentClassification $ruled): SegmentClassification
    {
        $answerable = array_all($ruled->unresolved, self::isUnknownToRules(...));
        $program = $segment->programName();
        $isLeftToLearned = ! $ruled->isKnown() && $answerable && $program->isDefined();

        if (! $isLeftToLearned) {
            return $ruled;
        }

        $name = basename($program->get());
        $shape = $this->shapes->of($segment, $name);

        foreach (LearnedClassification::query()->ofShape($shape)->option() as $given) {
            return SegmentClassification::known($name, $given->givenActions());
        }

        return $ruled;
    }

    /**
     * Whether the rules left this reason only because they lack the program, subcommand or option.
     */
    private static function isUnknownToRules(UnresolvedReason $reason): bool
    {
        return $reason->isUnknownToRules();
    }
}
