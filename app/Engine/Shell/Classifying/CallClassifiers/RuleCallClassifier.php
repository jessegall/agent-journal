<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\CallClassifiers;

use App\Engine\Shell\Classifying\Contracts\CallClassifier;
use App\Engine\Shell\Classifying\Data\ClassificationRuleSetData;
use App\Engine\Shell\Classifying\Dtos\SegmentClassification;
use App\Engine\Shell\Classifying\Enums\UnresolvedReason;
use App\Engine\Shell\Classifying\ProgramCall;
use Override;

/**
 * Classifies a call by its program's rules; a program the journal has no rules for is unknown. It reads every call
 * the classifiers before it leave.
 */
final readonly class RuleCallClassifier implements CallClassifier
{
    public function __construct(private ClassificationRuleSetData $rules) {}

    #[Override]
    public function classifies(ProgramCall $call): bool
    {
        return true;
    }

    #[Override]
    public function classify(ProgramCall $call): SegmentClassification
    {
        $programRules = $this->rules->rulesOf($call->program);

        if ($programRules->isEmpty()) {
            return $call->unknown(UnresolvedReason::UnknownProgram);
        }

        return $programRules->get()->classify($call->program, $call->arguments);
    }
}
