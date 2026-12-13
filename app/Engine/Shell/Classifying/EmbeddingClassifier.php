<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying;

use App\Engine\Shell\Classifying\Dtos\LineClassification;
use App\Engine\Shell\Classifying\Dtos\NearestShape;
use App\Engine\Shell\Classifying\Dtos\SegmentClassification;
use App\Engine\Shell\Classifying\Embedding\SegmentShape;
use App\Engine\Shell\Classifying\Enums\UnresolvedReason;
use App\Engine\Shell\Models\Support\NearestShapeReader;
use App\Engine\Shell\Parsing\Dtos\CommandSegment;
use App\Engine\Shell\Parsing\Dtos\ShellLine;
use Override;

/**
 * Classifies a segment by the stored shapes: its own shape's label, or the label of the labelled shape whose vector
 * is nearest to its shape's, found in Postgres.
 */
final readonly class EmbeddingClassifier implements Contracts\CommandClassifier
{
    /**
     * How similar the nearest labelled shape must be for its actions to be taken.
     */
    public const float LEAST_SIMILARITY = 0.97;

    public function __construct(
        private SegmentShape $shapes,
        private NearestShapeReader $nearestShapes,
        private LineSyntax $syntax,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function classify(ShellLine $line): LineClassification
    {
        $segments = array_map($this->classifySegment(...), $line->segments);

        return LineClassification::from(['segments' => $segments, 'syntaxActions' => $this->syntax->actionsOf($line)]);
    }

    /**
     * What one segment does, by its nearest labelled shape; unknown when its shape is not stored or nothing is
     * similar enough.
     */
    public function classifySegment(CommandSegment $segment): SegmentClassification
    {
        $name = $segment->programName();

        if ($name->isEmpty()) {
            return SegmentClassification::unknownWithoutProgram(UnresolvedReason::UnresolvedExecutable);
        }

        $program = basename($name->get());

        return $this->classifyShape($program, $this->shapes->of($segment, $program));
    }

    /**
     * What a program's segment of this shape does, by its nearest labelled shape.
     */
    private function classifyShape(string $program, string $shape): SegmentClassification
    {
        $nearest = $this->nearestShapes->nearestTo($shape)->filter(self::isSimilarEnough(...));

        if ($nearest->isEmpty()) {
            return SegmentClassification::unknown($program, UnresolvedReason::UnknownProgram);
        }

        return SegmentClassification::known($program, $nearest->get()->actions);
    }

    /**
     * Whether the nearest shape is similar enough to take its actions.
     */
    private static function isSimilarEnough(NearestShape $nearest): bool
    {
        return $nearest->similarity >= self::LEAST_SIMILARITY;
    }
}
