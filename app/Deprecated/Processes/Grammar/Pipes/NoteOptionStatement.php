<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes;

use App\Agents\Dtos\AgentText;
use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedCommand;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedOptionStatement;

/**
 * Notes why the shell option statement at the cursor is not supported, before it is read as a simple command.
 *
 * @deprecated
 */
final readonly class NoteOptionStatement implements Pipe
{
    public function handle(UnparsedCommand $toParse): UnparsedOptionStatement
    {
        $reason = AgentText::of(
            'core.shell.option_statement_unsupported',
            ['statement' => $toParse->cursor()->currentLiteral()],
        );

        return new UnparsedOptionStatement($toParse, $reason);
    }
}
