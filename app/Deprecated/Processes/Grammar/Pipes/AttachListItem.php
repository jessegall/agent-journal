<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes;

use App\Agents\Dtos\AgentText;
use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Processes\Exceptions\ShellGrammarStopped;
use App\Deprecated\Processes\Grammar\ListItem;
use App\Deprecated\Processes\Grammar\ListItemReading;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedList;
use App\Deprecated\Shell\Enums\NodeType;
use App\Deprecated\Shell\Enums\TokenType;
use App\Deprecated\Support\Syntax\TokenCursor;

/**
 * Places a read item in its list, in the background when a & follows it; only a command's end may follow it, and only
 * an item not sent to the background may be followed by a ;.
 *
 * @deprecated
 */
final readonly class AttachListItem implements Pipe
{
    /**
     * @throws ShellGrammarStopped
     */
    public function handle(ListItem $parsedCommand): ListItemReading
    {
        $toParse = $parsedCommand->toParse;
        $cursor = $toParse->cursor();

        if ($cursor->is(TokenType::Background)) {
            $this->runInBackground($toParse, $parsedCommand->node);

            return new ListItemReading($toParse, false);
        }

        $toParse->draft()->adopt($toParse->parent, $parsedCommand->node);

        $this->assertCommandEnded($cursor);

        return new ListItemReading($toParse, true);
    }

    private function runInBackground(UnparsedList $toParse, int $parsedCommand): void
    {
        $draft = $toParse->draft();
        $cursor = $toParse->cursor();
        $range = $draft->rangeTo($parsedCommand, $cursor->currentEnd());
        $background = $draft->add(NodeType::Background, $range, $toParse->parent);
        $draft->adopt($background, $parsedCommand);
        $cursor->advance();
    }

    private function endsCommand(TokenCursor $cursor): bool
    {
        return $cursor->isAtEnd()
            || $cursor->is(TokenType::Newline)
            || $cursor->is(TokenType::Semicolon)
            || $cursor->is(TokenType::Comment)
            || $cursor->is(TokenType::CloseParenthesis)
            || $cursor->is(TokenType::CloseBrace);
    }

    private function assertCommandEnded(TokenCursor $cursor): void
    {
        if (! $this->endsCommand($cursor)) {
            $unexpected = $cursor->currentType()->value;

            $agentText = AgentText::of('core.shell.unexpected_after_command', ['token' => $unexpected]);

            throw $cursor->stoppedWith($agentText);
        }
    }
}
