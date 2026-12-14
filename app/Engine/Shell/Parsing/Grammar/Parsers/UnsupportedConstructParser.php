<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Grammar\Parsers;

use App\Engine\Parsing\SourceSpan;
use App\Engine\Parsing\Token;
use App\Engine\Shell\Parsing\Enums\Operator;
use App\Engine\Shell\Parsing\Enums\UnsupportedConstructType;
use App\Engine\Shell\Parsing\Grammar\Nodes\Node;
use App\Engine\Shell\Parsing\Grammar\Nodes\UnsupportedConstructNode;
use App\Engine\Shell\Parsing\Grammar\ParseCursor;
use Override;

/**
 * Reads past a construct the journal does not split, such as a loop, a conditional, a case or a function, so the line
 * reads as unsupported and the commands after it are still read.
 */
final readonly class UnsupportedConstructParser implements CommandTypeParser
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function starts(ParseCursor $cursor): bool
    {
        return $cursor->unsupportedConstruct()->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function parse(ParseCursor $cursor): Node
    {
        $first = $cursor->next();
        $type = $cursor->constructOpenedBy($first)->get();

        $this->skipConstruct($cursor, $first, $type);

        $span = new SourceSpan($first->span()->start, $cursor->lastEnd());

        return UnsupportedConstructNode::from(['type' => $type, 'span' => $span]);
    }

    /**
     * Reads past the rest of a construct after the token that opened it.
     */
    private function skipConstruct(ParseCursor $cursor, Token $first, UnsupportedConstructType $type): void
    {
        if ($type->is(UnsupportedConstructType::Function)) {
            $this->skipFunction($cursor);
        }

        if ($type->hasCloser()) {
            $this->skipToCloser($cursor, $first);
        }
    }

    /**
     * Reads past a function definition written with the function keyword: its name, its optional parentheses and
     * its body.
     */
    private function skipFunction(ParseCursor $cursor): void
    {
        $cursor->next();

        if ($cursor->accept(Operator::OpenParenthesis)->isDefined()) {
            $cursor->expect(Operator::CloseParenthesis);
        }

        $cursor->skipLineBreaks();

        $cursor->command();
    }

    /**
     * Reads up to the keyword that closes the construct, or to the end when it never closes, and past the
     * redirects after it.
     */
    private function skipToCloser(ParseCursor $cursor, Token $first): void
    {
        $depth = 1;
        $previous = $first;

        while ($depth > 0 && ! $cursor->isAtEnd()) {
            $token = $cursor->next();
            $depth += $cursor->nestingChangeOf($token, $previous);
            $previous = $token;
        }

        $cursor->redirects();
    }
}
