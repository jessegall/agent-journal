<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes;

use App\Agents\Dtos\AgentText;
use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Processes\Exceptions\ShellGrammarStopped;
use App\Deprecated\Processes\Grammar\Lines\ReadSource;
use App\Deprecated\Processes\Grammar\ListRead;

/**
 * A source's list must reach the end of the source; what is left makes the line invalid.
 *
 * @deprecated
 */
final readonly class RequireEndOfSource implements Pipe
{
    /**
     * @throws ShellGrammarStopped
     */
    public function handle(ListRead $listRead): ReadSource
    {
        $cursor = $listRead->context->cursor;

        if (! $cursor->isAtEnd()) {
            $agentText = AgentText::of('core.shell.unexpected', ['token' => $cursor->currentType()->value]);

            throw $cursor->stoppedWith($agentText);
        }

        return new ReadSource($listRead->context->source, $listRead->parent);
    }
}
