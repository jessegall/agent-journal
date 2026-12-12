<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\CallClassifiers;

use App\Engine\Shell\Classifying\Contracts\CallClassifier;
use App\Engine\Shell\Classifying\Dtos\SegmentClassification;
use App\Engine\Shell\Classifying\Enums\UnresolvedReason;
use App\Engine\Shell\Classifying\ProgramCall;
use Override;

/**
 * Leaves a call of the journal's own command unknown, as its subcommands are not declared as rules.
 */
final readonly class JournalCallClassifier implements CallClassifier
{
    #[Override]
    public function classifies(ProgramCall $call): bool
    {
        return $call->program === 'journal';
    }

    #[Override]
    public function classify(ProgramCall $call): SegmentClassification
    {
        return $call->unknown(UnresolvedReason::UnknownSubcommand);
    }
}
