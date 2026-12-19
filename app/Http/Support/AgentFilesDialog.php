<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Http\Data\DeletionData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageDialogData;

/**
 * The dialog that lists the files an agent keeps in its own folder before they are deleted, and the Delete that opens it.
 */
final readonly class AgentFilesDialog
{
    /**
     * The dialog of the scratch volume as a page declares it.
     */
    public static function of(string $scratchVolumeId): PageDialogData
    {
        return DeletionData::pageDialog(DialogReferenceData::to(self::class)->for($scratchVolumeId), $scratchVolumeId);
    }

    /**
     * The action that opens the dialog of the scratch volume.
     */
    public static function openActionOf(string $scratchVolumeId): PageActionData
    {
        return PageActionData::dialog(__('core.agent_files_dialog.delete'), DialogReferenceData::to(self::class)->for($scratchVolumeId));
    }
}
