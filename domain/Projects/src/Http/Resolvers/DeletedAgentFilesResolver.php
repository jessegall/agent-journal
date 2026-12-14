<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Resolvers;

use App\Engine\Projects\Models\ScratchVolume;
use App\Http\Data\DeletionsData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Support\AgentFilesDeletionReader;
use Domain\Projects\Models\UnusedVolume;
use Override;

/**
 * What would be lost with the files of each deleted agent that left its own folder behind.
 *
 * @implements PageResolver<DeletionsData>
 */
final readonly class DeletedAgentFilesResolver implements PageResolver
{
    public function __construct(private AgentFilesDeletionReader $files) {}

    /**
     * The deletion of each such folder.
     */
    #[Override]
    public function resolve(): DeletionsData
    {
        $deletions = [];

        foreach (ScratchVolume::query()->findMany($this->scratchVolumeIds()) as $scratch) {
            $deletions[] = $this->files->deletionOf($scratch);
        }

        return DeletionsData::from(['deletions' => $deletions]);
    }

    /**
     * The id of each deleted agent's own folder.
     *
     * @return list<string>
     */
    private function scratchVolumeIds(): array
    {
        $ids = [];

        foreach (UnusedVolume::query()->get() as $volume) {
            array_push($ids, ...$volume->scratch_volume_id);
        }

        return $ids;
    }
}
