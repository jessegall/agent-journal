<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar;

use App\Deprecated\Http\Dtos\Redirect;
use App\Deprecated\Processes\Dtos\Word;
use App\Deprecated\Processes\Grammar\Dtos\SourceRange;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedWord;
use App\Deprecated\Shell\Enums\WordRole;

/**
 * What a simple command has read so far: its node, its arguments and redirects, and where it ends.
 *
 * @deprecated
 */
final readonly class SimpleCommandProgress
{
    /**
     * @param  list<Word>  $arguments
     * @param  list<Redirect>  $redirects
     */
    private function __construct(
        public int $node,
        public int $start,
        public int $end,
        public array $arguments,
        public array $redirects,
    ) {}

    public static function startAt(int $node, int $start): self
    {
        return new self($node, $start, $start, [], []);
    }

    public function withRedirect(Redirect $redirect): self
    {
        $redirects = [
            ...$this->redirects,
            $redirect,
        ];

        return new self($this->node, $this->start, $redirect->range->end, $this->arguments, $redirects);
    }

    /**
     * Adds a read word: an argument joins the arguments, an assignment only moves the end.
     */
    public function withWord(UnparsedWord $word): self
    {
        $arguments = $this->arguments;

        if ($word->role === WordRole::Argument) {
            $arguments[] = $word->word;
        }

        return new self($this->node, $this->start, $word->end(), $arguments, $this->redirects);
    }

    public function hasArguments(): bool
    {
        return $this->arguments !== [];
    }

    public function isEmpty(): bool
    {
        return $this->arguments === [] && $this->redirects === [];
    }

    public function range(): SourceRange
    {
        return new SourceRange($this->start, $this->end);
    }
}
