<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use Domain\Projects\Commands\UpdateProjectTransfer\UpdateProjectTransferCommand;
use Domain\Projects\Data\UpdateProjectTransferData;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\FolderSourceResolver;
use Domain\Projects\Support\TransferApplier;
use Illuminate\Container\Container;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Packs the files a machine chose to get from the project's current files, for its script to download; nothing on the
 * journal changes.
 */
final class PackProjectTransfer implements BusMessage, ShouldQueue
{
    public int $tries = 1;

    /**
     * Packing many files takes longer than the worker of the short jobs allows.
     */
    public string $connection = 'long';

    public function __construct(
        public readonly string $projectId,
        public readonly string $transferId,
    ) {}

    /**
     * Packs the files; a project that is gone is left alone.
     */
    public function handle(TransferApplier $applier, FolderSourceResolver $folderSources, CommandBus $commands): void
    {
        foreach (Project::findById($this->projectId) as $project) {
            $transfer = $project->getTransfer($this->transferId);
            $source = $folderSources->sourceOf($project->checkoutSource()->asResource());

            $applier->stage($transfer->id, $transfer->chosen_paths, None::create());

            $isPacked = $applier->pack($transfer->id, $source);
            $data = self::outcomeOf($isPacked);

            $commands->dispatch(new UpdateProjectTransferCommand($project->id, $transfer->id, $data));
        }
    }

    /**
     * Fails the transfer when its files could not be packed, so its window never goes on waiting.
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
     * A transfer ready to download once its files were packed, else a failed one.
     */
    private static function outcomeOf(bool $isPacked): UpdateProjectTransferData
    {
        if ($isPacked) {
            return UpdateProjectTransferData::ready();
        }

        return UpdateProjectTransferData::failed();
    }
}
