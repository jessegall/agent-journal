<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Syntax\CommandReaders;

use App\Agents\Dtos\AgentText;
use App\Bus\Contracts\CommandReader;
use App\Bus\Contracts\Pipe;
use App\Processes\Exceptions\ShellGrammarStopped;
use App\Processes\Grammar\Unparsed\UnparsedCommand;
use App\Support\Syntax\TokenCursor;

/**
 * A reserved word such as then or done where a command should start makes the line invalid.
 *
 * @deprecated
 */
final readonly class ReservedWordReader implements CommandReader, Pipe
{
    private const array RESERVED_OUT_OF_POSITION = [
        'then',
        'elif',
        'else',
        'fi',
        'do',
        'done',
        'esac',
        'in',
    ];

    public static function reads(TokenCursor $cursor): bool
    {
        return in_array($cursor->currentLiteral(), self::RESERVED_OUT_OF_POSITION, true);
    }

    /**
     * @throws ShellGrammarStopped always: the word cannot start a command
     */
    public function handle(UnparsedCommand $toParse): never
    {
        $cursor = $toParse->cursor();
        $reason = AgentText::of('core.shell.reserved_word', ['word' => $cursor->currentLiteral()]);

        throw $cursor->stoppedWith($reason);
    }
}
