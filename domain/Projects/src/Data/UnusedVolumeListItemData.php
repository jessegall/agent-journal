<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Support\AgentFilesDialog;
use Domain\Projects\Models\UnusedVolume;

/**
 * A volume in the list of unused files.
 */
final class UnusedVolumeListItemData extends ListPageItemData
{
    /**
     * The volume with the reason it needs a look and the day it was made.
     */
    public static function fromUnusedVolume(UnusedVolume $volume): ListPageItemData
    {
        $line = __('projects.unknown_volume.line', [
            'fault' => $volume->fault->label(),
            'made_on' => substr($volume->made_at, 0, 10),
        ]);

        $href = $volume->project_id->map(static fn (string $projectId): string => route('projects.show', $projectId))
            ->getOrElse(route('projects.unused-files'));

        $actions = [];

        foreach ($volume->scratch_volume_id as $scratchVolumeId) {
            $actions[] = AgentFilesDialog::openActionOf($scratchVolumeId);
        }

        return self::of($volume->id, $volume->label(), Icon::File, $href)->withLine($line)->withActions($actions);
    }
}
