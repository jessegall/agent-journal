<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Loaders;

use Domain\Chat\Data\LaterOutputData;
use Domain\Chat\Data\TerminalOutputData;
use Domain\Chat\Exceptions\DockSourceUnavailable;
use Domain\Chat\Support\RunTails;
use Domain\Chat\Support\VisibleRuns;

/**
 * The lines a command printed after those a terminal shows, read when its run says it printed more; a run the viewer
 * may not see is not read.
 */
final readonly class LaterOutputLoader
{
    public function __construct(private VisibleRuns $runs, private RunTails $tails) {}

    public function __invoke(LaterOutputData $later): TerminalOutputData
    {
        $run = $this->runs->among([$later->runId])[0] ?? throw DockSourceUnavailable::of('run', $later->runId);

        return $this->tails->after($run, $later);
    }
}
