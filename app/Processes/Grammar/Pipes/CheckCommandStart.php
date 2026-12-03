<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Pipes;

use App\Agents\Data\AgentText;
use App\Bus\Contracts\Pipe;
use App\Processes\Exceptions\ShellGrammarStopped;
use App\Processes\Grammar\Unparsed\UnparsedCommand;
use App\Shell\Enums\TokenType;
use App\Support\Syntax\TokenCursor;

/**
 * Checks the time budget before a command, refuses a missing one, and steps past 'time' before a subshell or group.
 */
final readonly class CheckCommandStart implements Pipe
{
    /**
     * @throws ShellGrammarStopped
     */
    public function handle(UnparsedCommand $toParse): UnparsedCommand
    {
        $cursor = $toParse->cursor();
        $toParse->draft()->assertWithinBudget($cursor->position());

        if ($cursor->isAtEnd()) {
            throw ShellGrammarStopped::invalid(AgentText::of('core.shell.command_missing_at_end'), $cursor->position());
        }

        if ($this->timesCompound($cursor)) {
            $cursor->advance();
        }

        return $toParse;
    }

    /**
     * Whether the cursor stands on the time keyword before a subshell or group.
     */
    private function timesCompound(TokenCursor $cursor): bool
    {
        return $cursor->currentLiteral() === 'time'
            && ($cursor->isNext(1, TokenType::OpenParen) || $cursor->isNext(1, TokenType::OpenBrace));
    }
}
