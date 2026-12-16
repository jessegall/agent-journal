<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\CallClassifiers;

use App\Engine\Shell\Classifying\Contracts\CallClassifier;
use App\Engine\Shell\Classifying\Dto\SegmentClassification;
use App\Engine\Shell\Classifying\Enums\UnresolvedReason;
use App\Engine\Shell\Classifying\ProgramCall;
use Override;

/**
 * Leaves a program that runs source the classifier cannot see unknown: eval, source, . and the shells it does not
 * read.
 */
final readonly class SourceReaderCallClassifier implements CallClassifier
{
    /**
     * The source readers.
     */
    private const array SOURCE_READERS = [
        'eval',
        'source',
        '.',
        'ksh',
        'fish',
    ];

    #[Override]
    public function classifies(ProgramCall $call): bool
    {
        return in_array($call->program, self::SOURCE_READERS, true);
    }

    #[Override]
    public function classify(ProgramCall $call): SegmentClassification
    {
        return $call->unknown(UnresolvedReason::InterpretedSource);
    }
}
