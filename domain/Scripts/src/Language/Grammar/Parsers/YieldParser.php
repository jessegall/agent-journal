<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Parsers;

use Domain\Scripts\Language\Grammar\Nodes\LiteralNode;
use Domain\Scripts\Language\Grammar\Nodes\StatementNode;
use Domain\Scripts\Language\Grammar\Nodes\YieldNode;
use Domain\Scripts\Language\Grammar\ParseCursor;
use Domain\Scripts\Language\Lexing\ScriptTokenType;
use Domain\Scripts\Language\Lexing\SourcePosition;
use Override;

/**
 * Parses YIELD with its one text.
 */
final readonly class YieldParser implements StatementTypeParser
{
    private const int TEXT_LIMIT = 4096;

    private const string TAKES_TEXT = 'YIELD takes one quoted text.';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function parse(ParseCursor $cursor, SourcePosition $position): StatementNode
    {
        $text = (string) $this->literal($cursor, $position)->value;
        $isTooLong = mb_strlen($text) > self::TEXT_LIMIT;

        if ($isTooLong) {
            $cursor->refuse('A text holds 4096 characters at most.');
        }

        return new YieldNode($text, $position);
    }

    /**
     * The one quoted text at the cursor, refusing anything else on the line.
     */
    private function literal(ParseCursor $cursor, SourcePosition $position): LiteralNode
    {
        if (! $cursor->isAtType(ScriptTokenType::Text)) {
            $cursor->refuse(self::TAKES_TEXT);
        }

        $token = $cursor->next();

        $cursor->expectLineEnd(self::TAKES_TEXT);

        if (! $token->isValue()) {
            $cursor->refuse(self::TAKES_TEXT);
        }

        return LiteralNode::of($token, $position);
    }
}
