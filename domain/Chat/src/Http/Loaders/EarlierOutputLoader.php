<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Loaders;

use Domain\Chat\Data\EarlierOutputData;
use Domain\Chat\Data\TerminalOutputData;
use Domain\Chat\Exceptions\DockSourceUnavailable;
use Domain\Chat\Support\RunTails;
use Domain\Chat\Support\VisibleRuns;

/**
 * The page of lines a command printed before those a terminal shows, read when the terminal is scrolled to its top; a
 * run the viewer may not see is not read.
 */
final readonly class EarlierOutputLoader
{
    public function __construct(private VisibleRuns $runs, private RunTails $tails) {}

    public function __invoke(EarlierOutputData $earlier): TerminalOutputData
    {
        $run = $this->runs->among([$earlier->runId])[0] ?? throw DockSourceUnavailable::of('run', $earlier->runId);

        return $this->tails->before($run, $earlier, TerminalOutputLoader::MOST_LINES);
    }
}
