<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\ListPageItemData;
use App\Http\Data\PageActionData;
use App\Http\Dialogs\AgentFilesDialog;
use Domain\Projects\Commands\DeleteUnusedVolume\DeleteUnusedVolumeCommand;
use Domain\Projects\Enums\VolumeFault;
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

        $href = $volume->project_id->map(route('projects.show', ?))
            ->getOrElse(route('projects.unused-files'));

        $actions = [];

        foreach ($volume->scratch_volume_id as $scratchVolumeId) {
            $actions[] = AgentFilesDialog::openActionOf($scratchVolumeId);
        }

        if ($volume->fault->is(VolumeFault::OtherJournal)) {
            $actions[] = self::deletionOf($volume);
        }

        return self::of($volume->id, $volume->label(), Icon::File, $href)->withLine($line)->withActions($actions);
    }

    /**
     * Delete for one volume, which asks first, as another journal may still use it.
     */
    private static function deletionOf(UnusedVolume $volume): PageActionData
    {
        $address = ReaderActionAddress::of(DeleteUnusedVolumeCommand::class, $volume->id, [
            'notice' => __('projects.unknown_volume.deleted'),
        ]);

        return PageActionData::post(__('projects.unknown_volume.delete'), $address)
            ->withConfirm(__('projects.unknown_volume.delete_question', ['name' => $volume->label()]))
            ->asDangerous()
            ->removing($volume->id);
    }
}
