<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes;

use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Processes\Exceptions\ShellGrammarStopped;
use App\Deprecated\Processes\Grammar\Lines\ShellSource;
use App\Deprecated\Shell\Enums\AnalysisLimit;

/**
 * Stops a source nested deeper than the analysis allows, before anything of it is read.
 *
 * @deprecated
 */
final readonly class GuardDepth implements Pipe
{
    /**
     * @throws ShellGrammarStopped
     */
    public function handle(ShellSource $source): ShellSource
    {
        if (AnalysisLimit::Depth->isPassedBy($source->depth)) {
            throw ShellGrammarStopped::pastLimit(AnalysisLimit::Depth, $source->offset);
        }

        return $source;
    }
}
