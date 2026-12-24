<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Projects\Commands\UpdateProjectTransfer\UpdateProjectTransferCommand;
use Domain\Projects\Data\UpdateProjectTransferData;
use Domain\Projects\Dto\ListedFolder;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Resources\ProjectStorageResource;
use Domain\Projects\Support\FileLister;
use Domain\Projects\Support\TransferPreviewer;
use Illuminate\Container\Container;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Lists the journal's files of the project, none when it has none yet, and records what differs from the machine's, per
 * direction; nothing moves.
 */
final class PreviewProjectTransfer implements BusMessage, ShouldQueue
{
    public int $tries = 1;

    /**
     * Listing many files takes longer than the worker of the short jobs allows.
     */
    public string $connection = 'long';

    public function __construct(
        public readonly string $projectId,
        public readonly string $transferId,
    ) {}

    /**
     * Makes the preview; a project that is gone is left alone.
     */
    public function handle(FileLister $lister, CommandBus $commands): void
    {
        foreach (Project::findById($this->projectId) as $project) {
            $transfer = $project->getTransfer($this->transferId);
            $machineFiles = $transfer->machineFiles();

            $serverFiles = $project->firstReadySource()
                ->map(static fn (ProjectStorage $source): ProjectStorageResource => $source->asResource())
                ->map($lister->listOf(?, $machineFiles->head))
                ->getOrElse(new Some(ListedFolder::empty()));

            $data = self::outcomeOf($machineFiles, $serverFiles);

            $commands->dispatch(new UpdateProjectTransferCommand($project->id, $transfer->id, $data));
        }
    }

    /**
     * Fails the transfer when its files could not be listed, so its window never goes on waiting.
     */
    public function failed(): void
    {
        $commands = Container::getInstance()->make(CommandBus::class);
        $data = UpdateProjectTransferData::failed();

        foreach (Project::findById($this->projectId) as $project) {
            $commands->dispatch(new UpdateProjectTransferCommand($project->id, $this->transferId, $data));
        }
    }

    /**
     * The preview of both lists, or a failed transfer when the journal's files could not be listed.
     *
     * @param  ListedFolder  $machineFiles
     * @param  Option<ListedFolder>  $serverFiles
     * @return UpdateProjectTransferData
     */
    private static function outcomeOf(
        ListedFolder $machineFiles,
        Option $serverFiles = new None(),
    ): UpdateProjectTransferData {
        if ($serverFiles->isEmpty()) {
            return UpdateProjectTransferData::failed();
        }

        $listed = $serverFiles->get();
        $preview = TransferPreviewer::preview($machineFiles, $listed);
        $base = $listed->base->flatMap(static fn (): Option => $machineFiles->head);

        return UpdateProjectTransferData::previewed($listed, $preview, $base);
    }
}
