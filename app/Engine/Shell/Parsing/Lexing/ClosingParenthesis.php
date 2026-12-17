<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing;

use App\Engine\Parsing\Token;
use App\Engine\Shell\Parsing\Enums\Operator;
use App\Engine\Shell\Parsing\Lexing\Tokens\OperatorToken;
use Override;

/**
 * The parenthesis that closes a substitution: the first ) that no ( inside the substitution opened.
 */
final class ClosingParenthesis implements TokenListEnd
{
    private int $depth = 0;

    public function __construct(private readonly int $opening) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isReachedBy(Token $token): bool
    {
        if (! $token instanceof OperatorToken) {
            return false;
        }

        if ($this->closesSubstitution($token)) {
            return true;
        }

        $this->depth += match ($token->operator) {
            Operator::OpenParenthesis => 1,
            Operator::CloseParenthesis => -1,
            default => 0,
        };

        return false;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function assertCanEndAt(LexingCursor $cursor): void
    {
        $cursor->refuse(
            $this->opening,
            __('core.engine.shell.parsing.lexing.closing_parenthesis.assert_can_end_at.refuse'),
        );
    }

    /**
     * Whether the operator is the parenthesis that closes the substitution.
     */
    private function closesSubstitution(OperatorToken $token): bool
    {
        return $token->operator->is(Operator::CloseParenthesis) && $this->depth === 0;
    }
}
