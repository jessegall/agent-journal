<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Data\RecordFileChangesData;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunFileChange;
use App\Engine\Sessions\Resources\DriverRunFileChangeResource;
use App\Engine\Sessions\Subagents\RunSubagents;
use Closure;
use Illuminate\Database\Eloquent\Collection;

/**
 * The files one run changed: which of them are of the project, who changed them, and how their paths are named.
 */
final readonly class RunFiles
{
    /**
     * The folder in a project where the journal keeps its own files.
     */
    private const string JOURNAL_FOLDER = '.journal/';

    private function __construct(private DriverRun $run) {}

    /**
     * The files of the run.
     */
    public static function of(DriverRun $run): self
    {
        return new self($run);
    }

    /**
     * The paths of the files the run changed, each once in the order it was first changed: relative to the run's
     * working folder, and whole for a file outside it.
     *
     * @return list<string>
     */
    public function changedPaths(): array
    {
        $folder = $this->run->working_folder->map(self::folderPrefixOf(...));

        $paths = $this->run->fileChanges()->groupBy('path')->orderByRaw('min(id)')->textsOf('path');

        return array_values(array_unique(array_map(self::pathWithin(?, $folder), $paths)));
    }

    /**
     * Those of the changes the agent itself made that are of files in the run's working folder, by their path from it,
     * in their order; all of them for a run without a working folder. What it wrote elsewhere, in the journal's own
     * folder or in the worktree of a native child that ended is left out.
     *
     * @param  Collection<int, DriverRunFileChange>  $fileChanges
     * @return list<DriverRunFileChangeResource>
     */
    public function inProjectStill(Collection $fileChanges): array
    {
        if (! $fileChanges->contains($this->isInWorktree(...))) {
            return $this->inProject($fileChanges);
        }

        $runningIds = RunSubagents::of($this->run)->runningIds();

        return $this->inProject($fileChanges->reject($this->isInLeftWorktree(?, $runningIds)));
    }

    /**
     * The paths that files of these changes moved away from, each from the run's working folder.
     *
     * @param  list<DriverRunFileChangeResource>  $changes
     * @return list<string>
     */
    public function movedFrom(array $changes): array
    {
        $paths = [];

        foreach ($changes as $change) {
            foreach ($change->movedFrom as $path) {
                $paths[] = $this->pathInProject($path);
            }
        }

        return $paths;
    }

    /**
     * Those of the changes that are of files in the run's working folder, each named by its path from there.
     *
     * @param  Collection<int, DriverRunFileChange>  $fileChanges
     * @return list<DriverRunFileChangeResource>
     */
    public function inProject(Collection $fileChanges): array
    {
        return $this->namedChanges($fileChanges, $this->pathInProject(...));
    }

    /**
     * The changes a native child made to files in the run's working folder, each named by its path from the child's own
     * worktree or from that folder.
     *
     * @param  Collection<int, DriverRunFileChange>  $fileChanges
     * @return list<DriverRunFileChangeResource>
     */
    public function ofNative(Collection $fileChanges): array
    {
        return $this->namedChanges($fileChanges, $this->pathOfNative(...));
    }

    /**
     * The changes a look at the folder found, without the files somebody else in the same driver was recorded changing
     * while the command ran: a native child that works beside the agent, or the agent beside a child.
     *
     * @param  RecordFileChangesData  $data
     * @param  Option<string>  $nativeKey
     * @return RecordFileChangesData
     */
    public function withoutChangesOfOthers(
        RecordFileChangesData $data,
        Option $nativeKey = new None(),
    ): RecordFileChangesData {
        $request = $data->call->flatMap(
            fn (string $id): Option => $this->run->toolCallsWithDriverIds([$id])->select(['id', 'created_at'])->option(),
        );

        foreach ($request as $call) {
            $others = DriverRunFileChange::queryUnder(DriverRun::query()->inHostRun($this->run->machineRun()->id))
                ->where('created_at', '>=', $call->created_at)
                ->whereRaw('native_key is distinct from ?', [$nativeKey->getOrElse(null)])
                ->distinct()
                ->select('path')
                ->orderBy('path')
                ->inParts()
                ->pluck('path')
                ->map($this->pathInProject(...))
                ->all();

            $changes = collect($data->changes)->reject(
                fn (FileChangeData $change): bool => in_array($this->pathInProject($change->path), $others, true),
            );

            return RecordFileChangesData::new($changes->values()->all(), $data->call);
        }

        return $data;
    }

    /**
     * The path of a file a native child used, from its own worktree when the file lies in one, else from the folder of
     * the run.
     */
    public function pathOfNative(string $path): string
    {
        return $this->pathInProject($this->run->hooks()->pathInNativeWorktree($path));
    }

    /**
     * The identity of a file change from one shell call, shared by reports with absolute or project-relative paths.
     */
    public function callPathKey(string $call, string $path): string
    {
        $parts = [$call, $this->pathInProject($path)];
        $identity = json_encode($parts, JSON_THROW_ON_ERROR);

        return hash('sha256', $identity);
    }

    /**
     * The changes that are of files in the run's working folder, each named as the closure names its path.
     *
     * @param  Collection<int, DriverRunFileChange>  $fileChanges
     * @param  Closure(string): string  $nameOf
     * @return list<DriverRunFileChangeResource>
     */
    private function namedChanges(Collection $fileChanges, Closure $nameOf): array
    {
        $changes = $fileChanges
            ->toBase()
            ->map(static fn (
                DriverRunFileChange $change,
            ): DriverRunFileChangeResource => $change->asResource()->withPath(
                $nameOf($change->path),
            ));

        if ($this->run->working_folder->isEmpty()) {
            return $changes->values()->all();
        }

        return $changes
            ->reject(static fn (DriverRunFileChangeResource $change): bool => self::isOutsideProject($change->path))
            ->values()
            ->all();
    }

    /**
     * Whether the change lies in the worktree of a native child that is not among the running ones: a child that
     * stopped, or one of an earlier run whose worktree is gone.
     *
     * @param  DriverRunFileChange  $change
     * @param  list<string>  $runningIds
     * @return bool
     */
    private function isInLeftWorktree(DriverRunFileChange $change, array $runningIds): bool
    {
        $childId = $this->run->hooks()->nativeOfWorktree($change->path);

        return $childId->filterNot(in_array(?, $runningIds, true))->isDefined();
    }

    /**
     * Whether the change lies in the worktree of a native child.
     */
    private function isInWorktree(DriverRunFileChange $change): bool
    {
        return $this->run->isNativeWorktree($change->path);
    }

    /**
     * The path from the run's working folder when the file lies inside it, else whole.
     */
    private function pathInProject(string $path): string
    {
        return self::pathWithin($path, $this->run->working_folder->map(self::folderPrefixOf(...)));
    }

    /**
     * Whether the file, named by its path from the working folder, lies outside that folder or in the journal's own.
     */
    private static function isOutsideProject(string $path): bool
    {
        return str_starts_with($path, '/') || str_starts_with($path, self::JOURNAL_FOLDER);
    }

    /**
     * The folder with one slash at its end.
     */
    private static function folderPrefixOf(string $folder): string
    {
        return rtrim($folder, '/').'/';
    }

    /**
     * The path relative to the folder when it lies inside it, else whole.
     *
     * @param  string  $path
     * @param  Option<string>  $folder
     * @return string
     */
    private static function pathWithin(string $path, Option $folder = new None()): string
    {
        foreach ($folder->filter(str_starts_with($path, ?)) as $prefix) {
            return substr($path, strlen($prefix));
        }

        return $path;
    }
}
