<?php

declare(strict_types=1);

namespace App\Processes\Grammar;

use App\Http\Dtos\Redirect;
use App\Processes\Grammar\Dtos\SourceRange;
use App\Processes\Grammar\Unparsed\UnparsedCompound;
use App\Shell\Enums\TokenType;

/**
 * A subshell or group part-way through: its node, the range read so far and its trailing redirects.
 *
 * @deprecated
 */
final readonly class CompoundProgress
{
    /**
     * @param  list<Redirect>  $redirects
     */
    public function __construct(
        public UnparsedCompound $toParse,
        public int $node,
        public SourceRange $range,
        public array $redirects,
    ) {}

    /**
     * Ends the compound's draft at its node, with the range and the redirects read so far.
     */
    public function finishDraft(): void
    {
        $this->toParse->draft()->finish($this->node, $this->range, [], $this->redirects);
    }

    public function isAtRedirect(): bool
    {
        return $this->toParse->cursor()->is(TokenType::Redirect);
    }

    public function closedAt(SourceRange $range): self
    {
        return clone ($this, ['range' => $range, 'redirects' => []]);
    }

    public function withRedirect(Redirect $redirect): self
    {
        $range = new SourceRange($this->range->start, $redirect->range->end);

        return new self($this->toParse, $this->node, $range, [...$this->redirects, $redirect]);
    }
}
