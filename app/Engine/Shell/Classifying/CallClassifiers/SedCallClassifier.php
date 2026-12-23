<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\CallClassifiers;

use App\Engine\Shell\Classifying\Contracts\CallClassifier;
use App\Engine\Shell\Classifying\Dto\SegmentClassification;
use App\Engine\Shell\Classifying\Enums\ReadOnlyProof;
use App\Engine\Shell\Classifying\ProgramCall;
use Override;

/**
 * Classifies sed by its rules. As a sed script can write files by itself, only one that prints lines by their number is
 * proven to only read, such as sed -n '1,20p' notes.md.
 */
final readonly class SedCallClassifier implements CallClassifier
{
    /**
     * A script that only prints, deletes or stops at lines given by their number.
     */
    private const string LINE_SCRIPT = '/^(([0-9]+|\$)(,\+?([0-9]+|\$))?[pdq=] *(; *|$))+$/';

    public function __construct(private RuleCallClassifier $rules) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function classifies(ProgramCall $call): bool
    {
        return $call->program === 'sed';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function classify(ProgramCall $call): SegmentClassification
    {
        $classification = $this->rules->classify($call);

        if ($this->runsLineScript($call)) {
            return $classification->withOnlyReads(ReadOnlyProof::WithListedOptions);
        }

        return $classification;
    }

    /**
     * Whether the call is -n, a script of line numbers, and then nothing but files.
     */
    private function runsLineScript(ProgramCall $call): bool
    {
        $cursor = $call->cursor();

        if (! $cursor->isAt('-n')) {
            return false;
        }

        $cursor->advance();

        if ($cursor->text()->filter(self::isLineScript(...))->isEmpty()) {
            return false;
        }

        $cursor->advance();

        while (! $cursor->isAtEnd()) {
            if (! $cursor->hasText() || $cursor->isAtOption()) {
                return false;
            }

            $cursor->advance();
        }

        return true;
    }

    /**
     * Whether the script does nothing but print lines by their number.
     */
    private static function isLineScript(string $script): bool
    {
        return preg_match(self::LINE_SCRIPT, $script) === 1;
    }
}
