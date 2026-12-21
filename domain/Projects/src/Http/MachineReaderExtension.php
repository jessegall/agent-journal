<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use App\Engine\Records\RecordReference;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ReaderExtension;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Support\FolderWorkQueue;
use Override;

/**
 * Shows on a project whether the machine with its linked folder is there, while agents on the server may work in it.
 */
final readonly class MachineReaderExtension implements ReaderExtension
{
    public function __construct(private FolderWorkQueue $queue) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(RecordReaderData $reader, RecordReference $record): RecordReaderData
    {
        if (! $record->isOf(Project::class)) {
            return $reader;
        }

        foreach (Project::query()->allowingFolderAgents()->whereKey($record->id)->option() as $project) {
            return $reader->withField(__('projects.reader.computer'), $this->presenceOf($project->getLink()));
        }

        return $reader;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(RecordReference $record): array
    {
        return [];
    }

    /**
     * Whether the machine is online, in words.
     */
    private function presenceOf(ProjectLink $link): string
    {
        if ($this->queue->isMachineOnline($link)) {
            return __('projects.reader.agents_online');
        }

        return __('projects.reader.agents_offline');
    }
}
