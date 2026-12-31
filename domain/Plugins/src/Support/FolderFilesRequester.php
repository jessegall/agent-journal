<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Journal;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Files\JournalFilesystem;
use App\Engine\Options\Option;
use Domain\Plugins\Commands\FailQueuedPluginCheck\FailQueuedPluginCheckCommand;
use Domain\Plugins\Contracts\LinkedFolderShell;
use Domain\Plugins\Dto\LinkedFolderScript;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Enums\CheckWaitReason;
use Domain\Plugins\Enums\SnapshotResult;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Support\Str;

/**
 * Requests the files a check run reads from the machine that holds the folder a project is linked to. The script it
 * runs there sends them with a key of its own, for this one run.
 */
final readonly class FolderFilesRequester
{
    /**
     * The script that sends the files.
     */
    private const string SEND_SCRIPT = 'domain/Plugins/resources/snapshot/send.sh';

    /**
     * The script that copies the files a check may read.
     */
    private const string CAPTURE_SCRIPT = 'domain/Plugins/resources/snapshot/capture.sh';

    /**
     * The length of the key the files are sent with.
     */
    private const int KEY_LENGTH = 64;

    public function __construct(
        private Journal $journal,
        private ProjectsApi $projects,
        private AccountProviderRegistry $providers,
        private JournalFilesystem $files,
        private UrlGenerator $urls,
        private FolderRequestLock $requests,
        private FolderCopySupervisor $copies,
        private RunRangeReader $ranges,
        private CommandBus $commands,
    ) {}

    /**
     * Requests the files of the queued run, unless the folder is still copied, and keeps on the run what it waits for;
     * whether it goes on waiting. A run whose plugin was switched off or given other access meanwhile ends as failed, as does
     * one whose project is linked to no folder any more.
     */
    public function request(PluginCheckRun $run): bool
    {
        if (! $run->isStillGranted()) {
            return ! $this->fail($run, PluginCheckRun::GRANT_CHANGED);
        }

        $folder = $this->folderOf($run->project_id);

        if ($folder->isEmpty()) {
            return ! $this->fail($run, SnapshotResult::Unavailable->value);
        }

        $run->waitFor($this->requestUnlessPending($run, $folder->get()));

        return true;
    }

    /**
     * Ends the run as failed before it started; whether it was still in the queue.
     */
    private function fail(PluginCheckRun $run, string $reason): bool
    {
        return $this->commands->dispatch(new FailQueuedPluginCheckCommand($run->plugin_id, $run->id, $reason));
    }

    /**
     * Requests the files from a machine, unless one still copies the folder for this run or another; what the
     * run waits for from then on.
     */
    private function requestUnlessPending(PluginCheckRun $run, string $folder): CheckWaitReason
    {
        $processId = strtolower((string) Str::ulid());

        if ($this->holdsBack($run, $processId) || $this->isRequested($run, $folder, $processId)) {
            return CheckWaitReason::Files;
        }

        return CheckWaitReason::Machine;
    }

    /**
     * Whether a machine still copies the folder, or a request of this run is open; opens one when neither is so.
     *
     * @param  PluginCheckRun  $run
     * @param  string  $processId
     * @return bool
     */
    private function holdsBack(PluginCheckRun $run, string $processId): bool
    {
        return ! $this->copies->isFree($run->project_id) || ! $this->requests->open($run, $processId);
    }

    /**
     * Whether a machine took the request; without one it is closed, so the next round tries again.
     */
    private function isRequested(PluginCheckRun $run, string $folder, string $processId): bool
    {
        $key = Str::random(self::KEY_LENGTH);
        $script = new LinkedFolderScript($processId, $this->scriptFor($run, $folder, $processId, $key), $key);
        $shells = $this->journal->extensions()->implementing(LinkedFolderShell::class)->make();

        if (array_any($shells, static fn (LinkedFolderShell $shell): bool => $shell->run($run->project_id, $script))) {
            return true;
        }

        $this->requests->close($run->project_id, $processId);

        return false;
    }

    /**
     * The folder on a machine the project is linked to.
     *
     * @param  string  $projectId
     * @return Option<string>
     */
    private function folderOf(string $projectId): Option
    {
        return $this->projects->findFirst(ProjectFilters::all()->only($projectId)->withConnection())
            ->flatMap(static fn (ProjectContract $project): Option => $project->linkedFolder());
    }

    /**
     * The text of the script: its values, and then the script that uses them.
     */
    private function scriptFor(PluginCheckRun $run, string $folder, string $processId, string $key): string
    {
        $values = [
            'CHECK_PATH' => $this->urls->route('plugins.checks.files', [$run->plugin_id, $run->id], absolute: false),
            'PROCESS' => $processId,
            'KEY' => $key,
            'FOLDER' => $folder,
            ...$this->ranges->rangeOf($run->project_id, $run->reach, $run->lastWholeHead())->values(),
            'SETTINGS_FILE' => PluginManifest::of($run->release->manifest)->settingsFile()->getOrElse(''),
            'PRIVATE_FILES' => implode("\n", $this->providers->privateFiles()),
            'CAPTURE' => $this->files->get(base_path(self::CAPTURE_SCRIPT)),
        ];

        $lines = array_map(self::lineOf(...), array_keys($values), $values);

        return implode("\n", [...$lines, $this->files->get(base_path(self::SEND_SCRIPT))]);
    }

    /**
     * The line that gives the variable its value, in single quotes so that the shell reads nothing in it.
     */
    private static function lineOf(string $name, string $value): string
    {
        return "{$name}='".str_replace("'", "'\\''", $value)."'";
    }
}
