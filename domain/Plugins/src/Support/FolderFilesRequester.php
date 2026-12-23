<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Domains\Journal;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Files\JournalFilesystem;
use App\Engine\Options\Option;
use Domain\Plugins\Contracts\LinkedFolderShell;
use Domain\Plugins\Dto\LinkedFolderCommand;
use Domain\Plugins\Enums\CheckWait;
use Domain\Plugins\Enums\SnapshotResult;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Support\Str;

/**
 * Asks the computer that holds the folder a project is linked to for the files a check run reads. The command it runs
 * there sends them with a key of its own, for this one run.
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
        private FolderAsks $asks,
    ) {}

    /**
     * Asks for the files of the queued run, unless an ask is under way, and says on the run what it waits for; whether
     * it goes on waiting. A run whose plugin was switched off or given other access meanwhile ends as failed, as does
     * one whose project is linked to no folder any more.
     */
    public function askFor(PluginCheckRun $run): bool
    {
        if (! $run->isStillGranted()) {
            return ! $run->failQueued(PluginCheckRun::GRANT_CHANGED);
        }

        $folder = $this->folderOf($run->project_id);

        if ($folder->isEmpty()) {
            return ! $run->failQueued(SnapshotResult::Unavailable->value);
        }

        $this->askUnlessUnderWay($run, $folder->get());

        return true;
    }

    /**
     * Asks a computer for the files, unless an ask is under way, and says on the run what it waits for.
     */
    private function askUnlessUnderWay(PluginCheckRun $run, string $folder): void
    {
        $processId = strtolower((string) Str::ulid());

        if ($this->asks->open($run->id, $processId)) {
            $run->waitFor($this->hasAsked($run, $folder, $processId) ? CheckWait::Files : CheckWait::Computer);
        }
    }

    /**
     * Whether a computer was asked; without one the ask is let go, so the next round tries again.
     */
    private function hasAsked(PluginCheckRun $run, string $folder, string $processId): bool
    {
        $key = Str::random(self::KEY_LENGTH);
        $command = new LinkedFolderCommand($processId, $this->commandFor($run, $folder, $processId, $key), $key);
        $shells = $this->journal->extensions()->implementing(LinkedFolderShell::class)->make();

        if (array_any($shells, static fn (LinkedFolderShell $shell): bool => $shell->run($run->project_id, $command))) {
            return true;
        }

        $this->asks->close($run->id);

        return false;
    }

    /**
     * The folder on a computer the project is linked to.
     *
     * @param  string  $projectId
     * @return Option<string>
     */
    private function folderOf(string $projectId): Option
    {
        $project = $this->projects->findMany(ProjectFilters::all()->only($projectId)->withConnection())->first();

        return Option::fromValue($project)
            ->flatMap(static fn (ProjectContract $project): Option => $project->linkedFolder());
    }

    /**
     * The text of the command: its values, and then the script that uses them.
     */
    private function commandFor(PluginCheckRun $run, string $folder, string $processId, string $key): string
    {
        $values = [
            'CHECK_PATH' => $this->urls->route('plugins.checks.files', [$run->plugin_id, $run->id], absolute: false),
            'PROCESS' => $processId,
            'KEY' => $key,
            'FOLDER' => $folder,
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
