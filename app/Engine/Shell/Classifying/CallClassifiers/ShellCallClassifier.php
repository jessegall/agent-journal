<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\CallClassifiers;

use App\Engine\Shell\Classifying\ArgumentCursor;
use App\Engine\Shell\Classifying\Contracts\CallClassifier;
use App\Engine\Shell\Classifying\Dto\SegmentClassification;
use App\Engine\Shell\Classifying\Enums\UnresolvedReason;
use App\Engine\Shell\Classifying\ProgramCall;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use Override;

/**
 * Reads sh, dash, bash or zsh -c: the source it runs is classified as a line of its own in that shell, and becomes
 * the shell's segment. A shell without -c runs a script the classifier cannot see.
 */
final readonly class ShellCallClassifier implements CallClassifier
{
    /**
     * The dialects.
     */
    private const array DIALECTS = [
        'sh' => ShellDialect::Sh,
        'dash' => ShellDialect::Sh,
        'bash' => ShellDialect::Bash,
        'zsh' => ShellDialect::Zsh,
    ];

    /**
     * The options a shell takes before -c that change nothing the classifier looks at.
     */
    private const array PLAIN_OPTIONS = [
        '-e',
        '-u',
        '-x',
        '-eu',
        '-ex',
        '-eux',
        '-o',
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function classifies(ProgramCall $call): bool
    {
        return array_key_exists($call->program, self::DIALECTS);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function classify(ProgramCall $call): SegmentClassification
    {
        $cursor = $this->cursorAfterPlainOptions($call);

        if (! $cursor->isAt('-c')) {
            return $call->unknown(UnresolvedReason::InterpretedSource);
        }

        $cursor->advance();

        if (! $cursor->hasText()) {
            return $call->unknown(UnresolvedReason::DynamicArgument);
        }

        return $call->classifyLine($cursor->text()->get(), self::DIALECTS[$call->program])->asSegmentOf($call->program);
    }

    /**
     * A cursor over the call's arguments, moved past the plain options, -o taking its value with it.
     */
    private function cursorAfterPlainOptions(ProgramCall $call): ArgumentCursor
    {
        $cursor = $call->cursor();

        while ($cursor->isAt(...self::PLAIN_OPTIONS)) {
            $count = $cursor->isAt('-o') ? 2 : 1;

            $cursor->advance($count);
        }

        return $cursor;
    }
}
