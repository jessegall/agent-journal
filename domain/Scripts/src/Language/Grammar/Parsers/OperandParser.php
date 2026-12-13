<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Parsers;

use Domain\Scripts\Language\Grammar\Nodes\FieldNode;
use Domain\Scripts\Language\Grammar\Nodes\LiteralNode;
use Domain\Scripts\Language\Grammar\Nodes\OperandNode;
use Domain\Scripts\Language\Grammar\ParseCursor;
use Domain\Scripts\Language\Lexing\ScriptToken;
use Domain\Scripts\Language\Lexing\ScriptTokenType;

/**
 * Parses a value or a field.
 */
final readonly class OperandParser
{
    private const array JOINING_WORDS = [
        'AND',
        'OR',
        'NOT',
    ];

    /**
     * Parses the operand at the cursor.
     */
    public function parse(ParseCursor $cursor): OperandNode
    {
        if ($this->isMissing($cursor)) {
            $cursor->refuse(__('scripts.language.grammar.parsers.operand.parse.refuse'));
        }

        $token = $cursor->next();

        if ($token->type === ScriptTokenType::Name) {
            return new FieldNode(explode('.', $token->text), $cursor->positionOf($token));
        }

        return $this->literal($cursor, $token);
    }

    /**
     * The value the token writes, refusing one that writes none.
     */
    private function literal(ParseCursor $cursor, ScriptToken $token): LiteralNode
    {
        if (! $token->isValue()) {
            $cursor->refuse(__('scripts.language.grammar.parsers.operand.literal.refuse', ['token' => $token->text]));
        }

        return LiteralNode::of($token, $cursor->positionOf($token));
    }

    /**
     * Whether something else than an operand follows.
     */
    private function isMissing(ParseCursor $cursor): bool
    {
        $isOperator = $cursor->isAtType(ScriptTokenType::Symbol) || $cursor->isAt(...self::JOINING_WORDS);

        return $cursor->isAtLineEnd() || $isOperator;
    }
}
