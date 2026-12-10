<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Unparsed;

use App\Deprecated\Processes\Dtos\Word;
use App\Deprecated\Processes\Grammar\Concerns\UsesGrammarContext;
use App\Deprecated\Processes\Grammar\Dtos\SourceRange;
use App\Deprecated\Processes\Grammar\Unparsed\GrammarContext;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedSubstitutionWord;

/**
 * A redirect operator at the cursor, with the node that owns it.
 *
 * @deprecated
 */
final readonly class UnparsedRedirect
{
    use UsesGrammarContext;

    public function __construct(
        public GrammarContext $context,
        public int $owner,
        public int $depth,
    ) {}

    public function substitutions(Word $word, int $owner): UnparsedSubstitutionWord
    {
        return new UnparsedSubstitutionWord($this->context, $word, $owner, $this->depth);
    }

    /**
     * No word to read substitutions from: a close has no target, and a quoted here-document body is only text.
     */
    public function nothingToRead(SourceRange $range): UnparsedSubstitutionWord
    {
        return $this->substitutions(new Word([], $range), $this->owner);
    }
}
