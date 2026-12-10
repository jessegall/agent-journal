<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes;

use App\Agents\Dtos\AgentText;
use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Processes\Exceptions\ShellGrammarStopped;
use App\Deprecated\Processes\Grammar\ListItemReading;
use App\Deprecated\Shell\Enums\TokenType;
use App\Deprecated\Support\Syntax\TokenCursor;

/**
 * Steps past the ; that ends a list item and the newlines and comments after it; a ;; or a ; where a command should be
 * makes the line invalid.
 *
 * @deprecated
 */
final readonly class SkipListSeparator implements Pipe
{
    /**
     * @throws ShellGrammarStopped
     */
    public function handle(ListItemReading $listCursor): ListItemReading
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
            throw $cursor->stoppedWith(AgentText::of('core.shell.case_terminator_outside'));
        }

        if (! $canTakeSemicolon) {
            throw $cursor->stoppedWith(AgentText::of('core.shell.separator_misplaced'));
        }

        $cursor->advance();
    }
}
