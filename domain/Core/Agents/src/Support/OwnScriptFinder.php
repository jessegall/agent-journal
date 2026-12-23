<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Shell\Scripts\Dto\ScriptReading;
use App\Engine\Shell\Scripts\Dto\ScriptRun;
use Domain\Core\Agents\States\OwnScriptState;

/**
 * Tells whether a shell line runs a script the agent wrote itself: a file it or a subagent of its made, or a program of
 * some length inside the line.
 */
final readonly class OwnScriptFinder
{
    public function __construct(private DriverRunStore $runs, private Settings $settings) {}

    /**
     * Whether the line runs a script of the agent's own.
     *
     * @param  ScriptReading  $line
     * @param  list<string>  $writtenPaths  the files its earlier lines wrote
     * @param  string  $actorId
     * @return bool
     */
    public function isIn(ScriptReading $line, array $writtenPaths, string $actorId): bool
    {
        $paths = [...$writtenPaths, ...$line->writtenPaths];

        return array_any(
            $line->runs,
            fn (ScriptRun $run): bool => $this->isLongProgram($run)
                || array_any($paths, $run->isOfFile(...))
                || $this->isRecordedAsMade($run, $actorId),
        );
    }

    /**
     * Whether the run is of a program inside the line that has the length to ask about.
     */
    private function isLongProgram(ScriptRun $run): bool
    {
        return $run->path->isEmpty() && $run->lineCount >= $this->settings->numberOf(OwnScriptState::LINES);
    }

    /**
     * Whether the runs of the agent recorded that they made the file.
     */
    private function isRecordedAsMade(ScriptRun $run, string $actorId): bool
    {
        return $run->path
            ->map(fn (string $path): array => $this->runs->createdFilesNamed($actorId, basename($path)))
            ->filter(static fn (array $paths): bool => array_any($paths, $run->isOfFile(...)))
            ->isDefined();
    }
}
