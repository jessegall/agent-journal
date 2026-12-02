<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Pipes;

use App\Agents\Data\AgentText;
use App\Bus\Contracts\Pipe;
use App\CommandRules\Enums\TokenType;
use App\Processes\Exceptions\ShellGrammarStopped;
use App\Processes\Grammar\ListItems;
use App\Support\Syntax\TokenCursor;

/**
 * Steps past the ; that ends a list item and the newlines and comments after it; a ;; or a ; where a command should be
 * makes the line invalid.
 */
final readonly class SkipListSeparator implements Pipe
{
    /**
     * @throws ShellGrammarStopped
     */
    public function handle(ListItems $listCursor): ListItems
    {
        $cursor = $listCursor->toParse->cursor();

        if ($cursor->is(TokenType::Semicolon)) {
            $this->stepPastSemicolon($cursor, $listCursor->canTakeSemicolon);
        }

        $cursor->skip(TokenType::Newline, TokenType::Comment);

        return $listCursor;
    }

    /**
     * @throws ShellGrammarStopped
     */
    private function stepPastSemicolon(TokenCursor $cursor, bool $canTakeSemicolon): void
    {
        if ($cursor->isNext(1, TokenType::Semicolon)) {
            throw ShellGrammarStopped::invalid(
                AgentText::of('core.shell.case_terminator_outside'),
                $cursor->position(),
            );
        }

        if (! $canTakeSemicolon) {
            throw ShellGrammarStopped::invalid(AgentText::of('core.shell.separator_misplaced'), $cursor->position());
        }

        $cursor->advance();
    }
}
