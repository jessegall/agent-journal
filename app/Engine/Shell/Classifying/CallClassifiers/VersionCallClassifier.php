<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\CallClassifiers;

use App\Engine\Shell\Classifying\Contracts\CallClassifier;
use App\Engine\Shell\Classifying\Dto\SegmentClassification;
use App\Engine\Shell\Classifying\Enums\Action;
use App\Engine\Shell\Classifying\ProgramCall;
use Override;

/**
 * Reads a program on the PATH asked only for its version, such as python3 --version, which prints it and changes
 * nothing.
 */
final readonly class VersionCallClassifier implements CallClassifier
{
    /**
     * The option that asks a program for its version.
     */
    private const string VERSION_OPTION = '--version';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function classifies(ProgramCall $call): bool
    {
        return $call->isNamedByPath === false && $this->asksOnlyForVersion($call);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function classify(ProgramCall $call): SegmentClassification
    {
        return SegmentClassification::known($call->program, [Action::Read]);
    }

    /**
     * Whether the call's one argument is the version option, written plainly.
     */
    private function asksOnlyForVersion(ProgramCall $call): bool
    {
        if (count($call->arguments) !== 1) {
            return false;
        }

        return $call->arguments[0]->literal()->select(self::VERSION_OPTION)->isDefined();
    }
}
