<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Pipes;

use App\Agents\Dtos\AgentText;
use App\Bus\Contracts\Pipe;
use App\Processes\Exceptions\ShellGrammarStopped;
use App\Processes\Grammar\CompoundProgress;
use App\Processes\Grammar\Dtos\SourceRange;
use App\Processes\Grammar\Unparsed\UnparsedCompound;
use App\Support\Syntax\TokenCursor;

/**
 * Steps past the ) or } that closes a subshell or group; a missing one makes the line invalid.
 *
 * @deprecated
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

        $this->assertClosingToken($reading, $cursor, $start);

        $end = $cursor->currentEnd();
        $cursor->advance();

        return $segments->closedAt(new SourceRange($start, $end));
    }

    private function assertClosingToken(UnparsedCompound $reading, TokenCursor $cursor, int $start): void
    {
        if (! $cursor->is($reading->closing)) {
            $agentText = AgentText::of('core.shell.not_closed', ['construct' => $reading->name()]);

            throw ShellGrammarStopped::invalid(
                $agentText,
                $start,
            );
        }
    }
}
