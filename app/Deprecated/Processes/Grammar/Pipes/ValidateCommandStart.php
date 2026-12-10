<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes;

use App\Agents\Dtos\AgentText;
use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Processes\Exceptions\ShellGrammarStopped;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedCommand;
use App\Deprecated\Shell\Enums\TokenType;
use App\Deprecated\Support\Syntax\TokenCursor;

/**
 * Checks the time budget before a command, refuses a missing one, and steps past 'time' before a subshell or group.
 *
 * @deprecated
 */
final readonly class ValidateCommandStart implements Pipe
{
    /**
     * @throws ShellGrammarStopped
     */
    public function handle(UnparsedCommand $toParse): UnparsedCommand
    {
        $cursor = $toParse->cursor();
        $toParse->draft()->assertWithinBudget($cursor->position());

        if ($cursor->isAtEnd()) {
            throw $cursor->stoppedWith(AgentText::of('core.shell.command_missing_at_end'));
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
            && ($cursor->isNext(1, TokenType::OpenParenthesis) || $cursor->isNext(1, TokenType::OpenBrace));
    }
}
