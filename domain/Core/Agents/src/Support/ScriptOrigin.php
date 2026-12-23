<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Shell\Scripts\Dto\ScriptReading;
use App\Engine\Shell\Scripts\Dto\ScriptRun;
use Domain\Core\Agents\States\ScriptPromptState;

/**
 * Identifies inline scripts and script files created during the agent's session.
 */
final readonly class ScriptOrigin
{
    public function __construct(private DriverRunStore $runs, private Settings $settings) {}

    /**
     * Whether the line runs a script of the agent's own.
     *
     * @param  ScriptReading  $line
     * @param  list<string>  $writtenPaths  the files its earlier lines wrote
     * @param  string  $actorId
     * @param  Option<string>  $since
     * @return bool
     */
    public function isIn(ScriptReading $line, array $writtenPaths, string $actorId, Option $since = new None()): bool
    {
        return array_any(
            $line->runs,
            fn (ScriptRun $run): bool => $this->hasLongInlineScript($run)
                || $run->hasPrecedingWrite
                || array_any($writtenPaths, $run->isOfFile(...))
                || $this->isRecordedAsMade($run, $actorId, $since),
        );
    }

    /**
     * Whether the inline script reaches the configured line count.
     */
    private function hasLongInlineScript(ScriptRun $run): bool
    {
        return $run->path->isEmpty() && $run->lineCount >= $this->settings->numberOf(ScriptPromptState::LINES);
    }

    /**
     * Whether the agent's current session recorded that it made the file.
     *
     * @param  ScriptRun  $run
     * @param  string  $actorId
     * @param  Option<string>  $since
     * @return bool
     */
    private function isRecordedAsMade(ScriptRun $run, string $actorId, Option $since = new None()): bool
    {
        return $run->path
            ->map(fn (string $path): array => $this->runs->createdFilesNamed($actorId, basename($path), $since))
            ->filter(static fn (array $paths): bool => array_any($paths, $run->isOfFile(...)))
            ->isDefined();
    }
}
