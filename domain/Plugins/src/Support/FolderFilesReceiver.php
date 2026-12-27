<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Plugins\Commands\FailQueuedPluginCheck\FailQueuedPluginCheckCommand;
use Domain\Plugins\Enums\SnapshotResult;
use Domain\Plugins\Exceptions\FolderFilesRefused;
use Domain\Plugins\Models\PluginCheckRun;

/**
 * Takes in the files a machine sends for a check run that requested them, once, and has the run join the line with them.
 */
final readonly class FolderFilesReceiver
{
    public function __construct(
        private FolderRequestLock $requests,
        private ReceivedFileDisk $received,
        private CheckLine $line,
        private CommandBus $commands,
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
            $reason = SnapshotResult::TooLarge->value;

            $this->commands->dispatch(new FailQueuedPluginCheckCommand($run->plugin_id, $run->id, $reason));

            throw FolderFilesRefused::tooLarge();
        }

        $this->commands->dispatch($this->line->processCommandOf($run));
    }
}
