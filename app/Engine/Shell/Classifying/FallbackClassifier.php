<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying;

use App\Engine\Shell\Classifying\Dtos\LineClassification;
use App\Engine\Shell\Classifying\Dtos\SegmentClassification;
use App\Engine\Shell\Classifying\Enums\UnresolvedReason;
use App\Engine\Shell\Parsing\Dtos\CommandSegment;
use App\Engine\Shell\Parsing\Dtos\ShellLine;
use Override;

/**
 * Classifies a line by the rules first, and each segment the rules do not know by its nearest labelled shape.
 */
final readonly class FallbackClassifier implements Contracts\CommandClassifier
{
    public function __construct(
        private RuleBasedClassifier $rules,
        private EmbeddingClassifier $embeddings,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function classify(ShellLine $line): LineClassification
    {
        $ruled = $this->rules->classify($line);
        $segments = array_map($this->withFallback(...), $line->segments, $ruled->segments);

        return LineClassification::from(['segments' => $segments, 'syntaxActions' => $ruled->syntaxActions]);
    }

    /**
     * The rules' classification of a segment, or its nearest shape's when the rules do not know it and the shape is
     * similar enough.
     */
    private function withFallback(CommandSegment $segment, SegmentClassification $ruled): SegmentClassification
    {
        if (! $this->isLeftToEmbeddings($ruled)) {
            return $ruled;
        }

        $embedded = $this->embeddings->classifySegment($segment);

        if ($embedded->isKnown()) {
            return $embedded;
        }

        return $ruled;
    }

    /**
     * Whether the rules left the segment unknown only for reasons the embeddings may answer.
     */
    private function isLeftToEmbeddings(SegmentClassification $ruled): bool
    {
        $answerable = array_all($ruled->unresolved, self::isUnknownToRules(...));

        return ! $ruled->isKnown() && $answerable;
    }

    /**
     * Whether the rules left this reason only because they lack the program, subcommand or option.
     */
    private static function isUnknownToRules(UnresolvedReason $reason): bool
    {
        return $reason->isUnknownToRules();
    }
}
