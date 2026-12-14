<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http;

use App\Http\Data\DeletionData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageDialogData;

/**
 * The dialog that lists the files an agent keeps in its own folder before they are deleted, and the Delete that opens it.
 */
final readonly class AgentFilesDialog
{
    private const string NAME = 'agents.files';

    /**
     * The dialog of the agent's scratch volume as the agent's page declares it.
     */
    public static function of(string $scratchVolumeId): PageDialogData
    {
        return DeletionData::pageDialog(self::NAME, $scratchVolumeId);
    }

    /**
     * The action that opens the dialog.
     */
    public static function openAction(): PageActionData
    {
        return PageActionData::dialog(__('agents.files_dialog.delete'), self::NAME);
    }
}
