<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Unparsed;

use App\Deprecated\Processes\Dtos\Word;
use App\Deprecated\Processes\Grammar\Concerns\UsesGrammarContext;
use App\Deprecated\Processes\Grammar\Lines\ShellSource;
use App\Deprecated\Processes\Grammar\Unparsed\GrammarContext;

/**
 * A word whose command and process substitutions are read as children of an owner node.
 *
 * @deprecated
 */
final readonly class UnparsedSubstitutionWord
{
    use UsesGrammarContext;

    public function __construct(
        public GrammarContext $context,
        public Word $word,
        public int $owner,
        public int $depth,
    ) {}

    /**
     * A word found inside this one, such as in ${...}, read one level deeper for the same owner.
     */
    public function inside(Word $word): self
    {
        return clone ($this, ['word' => $word, 'depth' => $this->depth + 1]);
    }

    /**
     * The text of a substitution as a source of its own, one level deeper, read into the substitution node.
     */
    public function innerSource(string $text, int $offset, int $substitution): ShellSource
    {
        return $this->context->source->inner($text, $offset, $this->depth + 1, $substitution);
    }
}
