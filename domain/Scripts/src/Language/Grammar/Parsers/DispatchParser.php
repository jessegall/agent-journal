<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Parsers;

use Domain\Scripts\Language\Grammar\Nodes\ArgumentNode;
use Domain\Scripts\Language\Grammar\Nodes\DispatchNode;
use Domain\Scripts\Language\Grammar\Nodes\StatementNode;
use Domain\Scripts\Language\Grammar\ParseCursor;
use Domain\Scripts\Language\Grammar\ScriptParser;
use Domain\Scripts\Language\Lexing\ScriptTokenType;
use Domain\Scripts\Language\Lexing\SourcePosition;
use Override;

/**
 * Parses DISPATCH with a command and its named values in parentheses, which may take several lines.
 */
final readonly class DispatchParser implements StatementTypeParser
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function parse(ParseCursor $cursor, SourcePosition $position): StatementNode
    {
        $command = $this->name($cursor, __('scripts.language.grammar.parsers.dispatch.takes_command'));

        $cursor->expect('(', __('scripts.language.grammar.parsers.dispatch.takes_command'));

        $arguments = $this->arguments($cursor);

        $cursor->expect(')', __('scripts.language.grammar.parsers.dispatch.takes_command'));
        $cursor->expectLineEnd(__('scripts.language.grammar.parsers.dispatch.takes_command'));

        return new DispatchNode(ScriptParser::classOf($command), $arguments, $position);
    }

    /**
     * The named values up to the closing parenthesis, with a comma after each but the last.
     *
     * @return list<ArgumentNode>
     */
    private function arguments(ParseCursor $cursor): array
    {
        $arguments = [];

        $cursor->skipLineBreaks();

        while (! $cursor->isAt(')')) {
            $arguments[] = $this->argument($cursor);

            $cursor->skipLineBreaks();

            if (! $cursor->accept(',')) {
                break;
            }

            $cursor->skipLineBreaks();
        }

        return $arguments;
    }

    /**
     * The value at the cursor with the name before it.
     */
    private function argument(ParseCursor $cursor): ArgumentNode
    {
        $position = $cursor->here();
        $name = $this->name($cursor, __('scripts.language.grammar.parsers.dispatch.takes_named_value'));

        $cursor->expect(':', __('scripts.language.grammar.parsers.dispatch.takes_named_value'));

        return new ArgumentNode($name, $cursor->operand(), $position);
    }

    /**
     * The name at the cursor, refusing anything else for the reason.
     */
    private function name(ParseCursor $cursor, string $reason): string
    {
        if (! $cursor->isAtType(ScriptTokenType::Name)) {
            $cursor->refuse($reason);
        }

        return $cursor->next()->text;
    }
}
