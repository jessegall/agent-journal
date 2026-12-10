<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Pipes;

use App\Bus\Contracts\Pipe;
use App\Processes\Exceptions\ShellGrammarStopped;
use App\Processes\Grammar\CompoundProgress;
use App\Processes\Grammar\Unparsed\UnparsedCompound;
use App\Shell\Enums\AnalysisLimit;

/**
 * Opens a subshell or group one level deeper, past its ( or {; a nesting past the depth limit stops the analysis.
 *
 * @deprecated
 */
final readonly class OpenCompoundNode implements Pipe
{
    /**
     * @throws ShellGrammarStopped
     */
    public function handle(UnparsedCompound $toParse): CompoundProgress
    {
        $cursor = $toParse->cursor();

        if (AnalysisLimit::Depth->isPassedBy($toParse->depth + 1)) {
            throw ShellGrammarStopped::pastLimit(AnalysisLimit::Depth, $cursor->position());
        }

        $open = $cursor->current();
        $cursor->advance();
        $node = $toParse->draft()->add($toParse->type, $open->range, null);

        return new CompoundProgress($toParse, $node, $open->range, []);
    }
}
