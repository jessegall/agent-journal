<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Toolkits\Data\ToolkitArchiveFormData;
use Domain\Toolkits\Enums\ArchiveStatus;
use Domain\Toolkits\Models\ToolkitArchive;
use Override;

/**
 * Reads the last archive the viewer had checked, for the dialog that makes tools of one.
 *
 * @implements PageResolver<ToolkitArchiveFormData>
 */
final readonly class ToolkitArchiveFormResolver implements PageResolver
{
    public function __construct(private CurrentActor $current) {}

    /**
     * The dialog with that archive, or blank once it is saved.
     */
    #[Override]
    public function resolve(): ToolkitArchiveFormData
    {
        $actorId = $this->current->actor()->actorId();
        $newest = ToolkitArchive::query()->forActor($actorId)->latest('id')->option();
        $unsaved = $newest->filter(self::isUnsaved(...));

        return ToolkitArchiveFormData::startingWith($unsaved);
    }

    /**
     * Whether the archive was not saved as tools.
     */
    private static function isUnsaved(ToolkitArchive $archive): bool
    {
        return $archive->status->isNot(ArchiveStatus::Saved);
    }
}
