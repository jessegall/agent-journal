<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Plugins\Models\PluginCheckRun;
use Illuminate\Support\Str;

/**
 * Finds which files agents changed, by their paths in the folder of the project a check reads.
 */
final readonly class ChangedFileReader
{
    public function __construct(private DriverRunStore $runs, private WorkingFolderReader $workingFolders) {}

    /**
     * The files the agent changed.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function changedBy(string $actorId): array
    {
        return self::pathsIn($this->runs->changedPathsOf(DriverRunFilters::byActors($actorId)));
    }

    /**
     * The files agents changed since the check started, in the folder it read; none for a check that did not start.
     *
     * @param  PluginCheckRun  $run
     * @return list<string>
     */
    public function changedSince(PluginCheckRun $run): array
    {
        $changed = [];

        foreach ($run->startedAt() as $start) {
            foreach ($this->runs->changedPathsSince($start) as $actorId => $paths) {
                if ($this->isWorkingInFolderOf($run, (string) $actorId)) {
                    $changed = [...$changed, ...$paths];
                }
            }
        }

        return self::pathsIn($changed);
    }

    /**
     * Whether the agent works in the folder the run read.
     */
    private function isWorkingInFolderOf(PluginCheckRun $run, string $actorId): bool
    {
        return $this->workingFolders->workingFolderOf($actorId)
            ->filter($run->workingFolder()->equals(...))
            ->isDefined();
    }

    /**
     * Each path once, without a leading ./ the watcher may write.
     *
     * @param  list<string>  $paths
     * @return list<string>
     */
    private static function pathsIn(array $paths): array
    {
        $plain = array_map(static fn (string $path): string => Str::chopStart($path, ['./', '/']), $paths);

        return array_values(array_unique($plain));
    }
}
