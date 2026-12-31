<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Plugins\Contracts\LinkedFolderShell;
use Domain\Plugins\Dto\FolderSend;
use Domain\Plugins\Dto\PendingCopy;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Enums\RunReach;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Jobs\LookForCopy;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\ProjectPlugin;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

/**
 * Has the machine an agent works on send the files of its copy, for a tool that reads them.
 */
final readonly class CopyRequester
{
    private const string CAPTURE_SCRIPT = 'domain/Plugins/resources/snapshot/capture.sh';

    private const string SEND_SCRIPT = 'domain/Plugins/resources/snapshot/send.sh';

    private const int KEY_LENGTH = 64;

    public function __construct(
        private Journal $journal,
        private DriverRunStore $runs,
        private AccountProviderRegistry $providers,
        private Filesystem $files,
        private UrlGenerator $urls,
        private CopyRequests $requests,
        private Dispatcher $jobs,
    ) {}

    /**
     * Sends the request for the files of the copy; whether a machine took it.
     */
    public function request(ProjectPlugin $plugin, PendingCopy $call): bool
    {
        $folder = $this->runs->findFirst(DriverRunFilters::byActors($call->actorId))
            ->flatMap(static fn (DriverRunContract $run): Option => $run->workingFolder);

        foreach ($folder as $path) {
            $scan = self::newestScanOf($plugin);
            $processId = strtolower((string) Str::ulid());
            $send = new FolderSend($processId, Str::random(self::KEY_LENGTH), $path);
            $script = $send->scriptOf($this->scriptFor($plugin, $scan, $send));

            $this->requests->keep($processId, $call->over((string) $scan->snapshot_folder));

            $shells = $this->journal->extensions()->implementing(LinkedFolderShell::class)->make();

            $isTaken = array_any(
                $shells,
                static fn (LinkedFolderShell $shell): bool => $shell->runFor($call->actorId, $script),
            );

            if ($isTaken) {
                $this->jobs->dispatch(LookForCopy::afterCall($processId));

                return true;
            }

            $this->requests->take($processId);
        }

        return false;
    }

    /**
     * The newest scan of the whole project that left a copy and names its commit; refused without one.
     */
    private static function newestScanOf(ProjectPlugin $plugin): PluginCheckRun
    {
        return $plugin->root->checkRuns()
            ->newestOfProject($plugin->project_id)
            ->forWholeProject()
            ->whereNotNull('snapshot_folder')
            ->where('head', '!=', 'none')
            ->option()
            ->getOrThrow(PluginRefused::nothingChecked());
    }

    /**
     * The text of the script that sends what differs in the folder from the scan: its values, then the script.
     */
    private function scriptFor(ProjectPlugin $plugin, PluginCheckRun $scan, FolderSend $send): string
    {
        $route = [
            'plugin' => $plugin->plugin_id,
            'copy' => $send->processId,
        ];

        $values = [
            'CHECK_PATH' => $this->urls->route('plugins.copies.files', $route, absolute: false),
            ...$send->values(),
            'REACH' => RunReach::Project->value,
            'AGAINST' => (string) $scan->head,
            'DIRTY' => implode("\n", $scan->snapshot_dirty ?? []),
            'PRIVATE_FILES' => implode("\n", $this->providers->privateFiles()),
            'CAPTURE' => $this->files->get(base_path(self::CAPTURE_SCRIPT)),
        ];

        foreach (PluginManifest::of($plugin->release->manifest)->settingsFile() as $file) {
            $values['SETTINGS_FILE'] = $file;
        }

        $lines = array_map(
            static fn (string $name, string $value): string => "{$name}='".str_replace("'", "'\\''", $value)."'",
            array_keys($values),
            $values,
        );

        return implode("\n", [...$lines, $this->files->get(base_path(self::SEND_SCRIPT))]);
    }
}
