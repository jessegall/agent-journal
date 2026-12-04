<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Loaders;

use Domain\Chat\Data\RunInput;
use Domain\Chat\Data\TerminalOutputData;
use Domain\Chat\Exceptions\DockSourceUnavailable;
use Domain\Chat\Support\RunTails;
use Domain\Chat\Support\VisibleRuns;

/**
 * The last lines one command printed, read when it is opened in an agent's terminal; a run the viewer may not see is
 * not read.
 */
final readonly class TerminalOutputLoader
{
    /**
     * The most lines an opened command shows at first, and in each page of earlier lines.
     */
    public const int MOST_LINES = 100;

    public function __construct(private VisibleRuns $runs, private RunTails $tails) {}

    public function __invoke(RunInput $input): TerminalOutputData
    {
        $run = $this->runs->among([$input->runId])[0] ?? throw DockSourceUnavailable::of('run', $input->runId);

        return $this->tails->of($run, self::MOST_LINES);
    }
}
