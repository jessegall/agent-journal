<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use Domain\Plugins\Enums\SnapshotResult;
use Domain\Plugins\Exceptions\FolderFilesRefused;
use Domain\Plugins\Jobs\RunPluginCheck;
use Domain\Plugins\Models\PluginCheckRun;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Takes in the files a machine sends for a check run that requested them, once, and has the run go on with them.
 */
final readonly class FolderFilesReceiver
{
    public function __construct(
        private FolderRequestLock $requests,
        private ReceivedFileDisk $received,
        private Dispatcher $events,
    ) {}

    /**
     * Keeps the files the process sends for the run. Too many of them end the run as failed.
     *
     * @param  PluginCheckRun  $run
     * @param  string  $processId
     * @param  resource  $body
     */
    public function receive(PluginCheckRun $run, string $processId, mixed $body): void
    {
        if (! $run->isWaitingForFolder() || ! $this->requests->accept($run, $processId)) {
            throw FolderFilesRefused::notRequested();
        }

        $isKept = $this->received->keep($run->id, $body);

        $this->requests->close($run->project_id, $processId);

        if (! $isKept) {
            $this->fail($run);

            throw FolderFilesRefused::tooLarge();
        }

        dispatch(new RunPluginCheck($run->plugin_id, $run->id));
    }

    /**
     * Ends the run as one whose files are too large, and notifies the actor that started it.
     */
    private function fail(PluginCheckRun $run): void
    {
        if ($run->failQueued(SnapshotResult::TooLarge->value)) {
            $this->events->dispatch($run->refresh()->endedEvent());
        }
    }
}
