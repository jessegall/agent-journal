<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Syntax;

use App\Agents\Dtos\AgentText;
use App\Deprecated\Processes\Exceptions\ShellGrammarStopped;
use App\Deprecated\Processes\Grammar\Dtos\SourceRange;
use App\Deprecated\Processes\Grammar\Unparsed\GrammarContext;
use App\Deprecated\Shell\Enums\NodeType;
use App\Deprecated\Shell\Enums\TokenType;
use App\Deprecated\Processes\Grammar\Syntax\UnsupportedConstruct;

/**
 * Shell constructs the grammar does not support (loops, conditionals, coprocesses, arithmetic commands, array
 * assignments): each is read past as one Unsupported node, and the first names the tree's outcome.
 *
 * @deprecated
 */
final readonly class UnsupportedConstructRefusal
{
    /**
     * Records the construct at the cursor as one Unsupported node, reading past its body.
     *
     * @throws ShellGrammarStopped
     */
    public function skip(GrammarContext $context, AgentText $reason, string|null $terminator = null): int
    {
        $cursor = $context->cursor;
        $start = $cursor->position();
        $opener = $cursor->currentLiteral();
        $construct = new UnsupportedConstruct($terminator);
        $end = $this->endOfConstruct($context, $construct);

        $this->assertConstructClosed($construct, $opener, $terminator, $start);

        $context->draft->markUnsupported($reason, $start);

        return $context->draft->add(NodeType::Unsupported, new SourceRange($start, $end), null);
    }

    /**
     * Reads past the redirects that follow a closed unsupported construct, and returns where the last one ends.
     */
    private function endOfTrailingRedirects(GrammarContext $context, int $end): int
    {
        $last = $end;
        $cursor = $context->cursor;

        while ($cursor->is(TokenType::Redirect)) {
            $cursor->advance();

            if ($cursor->is(TokenType::Word)) {
                $last = $cursor->currentEnd();
                $cursor->advance();
            }
        }

        return $last;
    }

    private function endOfConstruct(GrammarContext $context, UnsupportedConstruct $construct): int
    {
        $cursor = $context->cursor;
        $end = $cursor->currentEnd();
        $cursor->advance();

        while (! $cursor->isAtEnd() && ! $construct->endsBefore($cursor->current())) {
            $end = $cursor->currentEnd();
            $construct->read($cursor->current());
            $cursor->advance();

            if ($construct->isClosed()) {
                $end = $this->endOfTrailingRedirects($context, $end);

                break;
            }
        }

        return $end;
    }

    private function assertConstructClosed(UnsupportedConstruct $construct, string|null $opener, string|null $terminator, int $start): void
    {
        if ($construct->needsClosing()) {
            $agentText = AgentText::of('core.shell.not_closed_by', ['opener' => $opener, 'terminator' => $terminator]);

            throw ShellGrammarStopped::invalid(
                $agentText,
                $start,
            );
        }
    }
}
