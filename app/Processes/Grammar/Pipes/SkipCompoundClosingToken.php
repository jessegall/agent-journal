<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Pipes;

use App\Agents\Data\AgentText;
use App\Bus\Contracts\Pipe;
use App\Processes\Exceptions\ShellGrammarStopped;
use App\Processes\Grammar\CompoundProgress;
use App\Processes\Grammar\Data\SourceRange;

/**
 * Steps past the ) or } that closes a subshell or group; a missing one makes the line invalid.
 */
final readonly class SkipCompoundClosingToken implements Pipe
{
    /**
     * @throws ShellGrammarStopped
     */
    public function handle(CompoundProgress $segments): CompoundProgress
    {
        $reading = $segments->toParse;
        $cursor = $reading->cursor();
        $start = $segments->range->start + $cursor->offset();

        if (! $cursor->is($reading->closing)) {
            $agentText = AgentText::of('core.shell.not_closed', ['construct' => $reading->name()]);

            throw ShellGrammarStopped::invalid(
                $agentText,
                $start,
            );
        }

        $end = $cursor->currentEnd();
        $cursor->advance();

        return $segments->closedAt(new SourceRange($start, $end));
    }
}
