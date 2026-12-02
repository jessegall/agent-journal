<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Pipes;

use App\Agents\Data\AgentText;
use App\Bus\Contracts\Pipe;
use App\Processes\Exceptions\ShellGrammarStopped;
use App\Processes\Grammar\Lines\ReadSource;
use App\Processes\Grammar\ListRead;

/**
 * A source's list must reach the end of the source; what is left makes the line invalid.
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

            throw ShellGrammarStopped::invalid(
                $agentText,
                $cursor->position(),
            );
        }

        return new ReadSource($listRead->context->source, $listRead->parent);
    }
}
