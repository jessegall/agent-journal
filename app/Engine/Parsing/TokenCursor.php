<?php

declare(strict_types=1);

namespace App\Engine\Parsing;

use App\Engine\Options\Option;

/**
 * Travels through the tokens of a source text that a parser reads; a token that only sits in the text is left out.
 *
 * @template T of Token
 */
abstract class TokenCursor
{
    private int $index = 0;

    private int $lastEnd = 0;

    /**
     * @var list<T>
     */
    private readonly array $tokens;

    /**
     * @param  list<T>  $tokens
     * @param  int  $end  the offset the source ends at
     */
    protected function __construct(array $tokens, private readonly int $end)
    {
        $this->tokens = array_values(array_filter($tokens, static fn (Token $token): bool => $token->isSyntax()));
    }

    /**
     * Refuses the source at the next token.
     */
    abstract public function refuse(string $reason): never;

    /**
     * Whether every token is read.
     */
    final public function isAtEnd(): bool
    {
        return $this->index >= count($this->tokens);
    }

    /**
     * The next token, or none at the end.
     *
     * @return Option<T>
     */
    final public function peek(): Option
    {
        return Option::fromValue($this->tokens[$this->index] ?? null);
    }

    /**
     * The next tokens, at most the count of them, without reading them.
     *
     * @param  int  $count
     * @return list<T>
     */
    final public function upcoming(int $count): array
    {
        return array_slice($this->tokens, $this->index, $count);
    }

    /**
     * Whether there is a next token for which the condition holds.
     *
     * @param  callable(T): bool  $holds
     * @return bool
     */
    final protected function isNext(callable $holds): bool
    {
        return $this->peek()->filter($holds)->isDefined();
    }

    /**
     * Reads the next token, refusing the source at its end.
     *
     * @return T
     */
    public function next(): Token
    {
        $token = $this->tokens[$this->index] ?? $this->refuse(__('core.engine.parsing.token_cursor.next.refuse'));

        $this->index++;
        $this->lastEnd = $token->span()->end;

        return $token;
    }

    /**
     * The offset the last token read ends at.
     */
    final public function lastEnd(): int
    {
        return $this->lastEnd;
    }

    /**
     * The offset of the next token, or of the end.
     */
    final public function position(): int
    {
        return $this->peek()->map(static fn (Token $token): int => $token->span()->start)->getOrElse($this->end);
    }
}
