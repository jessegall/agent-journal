<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar;

use App\Deprecated\Http\Dtos\Redirect;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedCommand;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedWord;
use App\Deprecated\Shell\Enums\TokenType;
use App\Deprecated\Support\Syntax\TokenCursor;
use App\Deprecated\Processes\Grammar\SimpleCommandProgress;

/**
 * A simple command part-way through: its segments so far, and whether a word turned it into an array assignment.
 *
 * @deprecated
 */
final readonly class SimpleCommandDraft
{
    public function __construct(
        public UnparsedCommand $toParse,
        public SimpleCommandProgress $segments,
        public bool $isArrayAssignment,
    ) {}

    /**
     * Whether the token at the cursor still belongs to the command: a redirect or a word, and a } only after the first
     * argument.
     */
    public function continues(): bool
    {
        $cursor = $this->toParse->cursor();

        if ($this->hasNoFurtherWords($cursor)) {
            return false;
        }

        return $cursor->is(TokenType::Redirect)
            || $cursor->is(TokenType::Word)
            || $cursor->is(TokenType::OpenBrace)
            || ($cursor->is(TokenType::CloseBrace) && $this->segments->hasArguments());
    }

    public function isAtRedirect(): bool
    {
        return $this->toParse->cursor()->is(TokenType::Redirect);
    }

    public function withRedirect(Redirect $redirect): self
    {
        return new self($this->toParse, $this->segments->withRedirect($redirect), false);
    }

    public function withWord(UnparsedWord $word): self
    {
        return new self($this->toParse, $this->segments->withWord($word), false);
    }

    public function asArrayAssignment(): self
    {
        return clone ($this, ['isArrayAssignment' => true]);
    }

    private function hasNoFurtherWords(TokenCursor $cursor): bool
    {
        return $this->isArrayAssignment || $cursor->isAtEnd();
    }
}
