<?php

declare(strict_types=1);

namespace Domain\Toolkits\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Toolkits\Archives\ArchiveInspector;
use Domain\Toolkits\Commands\RecordArchiveFindings\RecordArchiveFindingsCommand;
use Domain\Toolkits\Data\ArchiveFindingsData;
use Domain\Toolkits\Exceptions\ArchiveRefused;
use Domain\Toolkits\Models\ToolkitArchive;
use Illuminate\Container\Container;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Downloads and checks a release archive, outside any transaction, and records what it found.
 */
final class InspectToolkitArchive implements BusMessage, ShouldQueue
{
    public string $connection = 'images';

    public int $tries = 1;

    public int $timeout = 900;

    public function __construct(public readonly string $archiveId) {}

    /**
     * Records the programs with their digests, or why the archive is refused.
     */
    public function handle(ArchiveInspector $inspector, CommandBus $commands): void
    {
        $archive = ToolkitArchive::query()->findOrFail($this->archiveId);

        try {
            $programs = $inspector->inspect(
                $archive->url,
                $archive->sha256,
                $archive->platform,
                $archive->programList(),
            );

            $findings = ArchiveFindingsData::new($programs);
        } catch (ArchiveRefused $refused) {
            $findings = ArchiveFindingsData::new([], $refused->getMessage());
        }

        $commands->dispatch(new RecordArchiveFindingsCommand($archive->id, $findings));
    }

    /**
     * Refuses the archive once the queue gave up on its job, so its check never goes on for good.
     */
    public function failed(): void
    {
        $data = ArchiveFindingsData::new([], ArchiveRefused::unfinished()->getMessage());

        Container::getInstance()->make(CommandBus::class)
            ->dispatch(new RecordArchiveFindingsCommand($this->archiveId, $data));
    }
}
