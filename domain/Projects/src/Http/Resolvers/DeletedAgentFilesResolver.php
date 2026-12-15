<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Resolvers;

use App\Engine\Projects\Models\ScratchVolume;
use App\Http\Data\DeletionData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\DialogRecordRequest;
use App\Http\Support\Contracts\AgentFilesDeletionReader;
use Domain\Projects\Models\UnusedVolume;
use Override;

/**
 * What would be lost with the files of the deleted agent the dialog shows, a folder it left behind.
 *
 * @implements PageResolver<DeletionData>
 */
final readonly class DeletedAgentFilesResolver implements PageResolver
{
    public function __construct(private DialogRecordRequest $dialog, private AgentFilesDeletionReader $files) {}

    /**
     * The deletion of the folder the dialog shows; not found unless a deleted agent left it.
     */
    #[Override]
    public function resolve(): DeletionData
    {
        $scratch = ScratchVolume::query()->whereKey($this->scratchVolumeIds())->findOrFail($this->dialog->recordId());

        return $this->files->deletionOf($scratch);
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
