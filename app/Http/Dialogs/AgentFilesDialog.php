<?php

declare(strict_types=1);

namespace App\Http\Dialogs;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Projects\Models\ScratchVolume;
use App\Http\Attributes\DialogComponent;
use App\Http\Data\DeletionData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Dialogs\Contracts\PageDialog;
use App\Http\Requests\DialogRequest;
use App\Http\Support\Contracts\AgentFilesDeletionReader;
use Override;

/**
 * The files an agent keeps in its own folder, and the Delete that agrees to lose exactly those.
 */
#[Policy(ScratchVolume::class, Authorize::Delete)]
#[DialogComponent('components/deletion/DeleteDialog')]
final readonly class AgentFilesDialog implements PageDialog
{
    public function __construct(private DialogRequest $request, private AgentFilesDeletionReader $files) {}

    /**
     * The action that opens the dialog of the scratch volume.
     */
    public static function openActionOf(string $scratchVolumeId): PageActionData
    {
        return PageActionData::dialog(
            __('core.agent_files_dialog.delete'),
            DialogReferenceData::forRecord(self::class, $scratchVolumeId),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): DeletionData
    {
        $volume = ScratchVolume::query()->findOrFail($this->request->recordId());

        return $this->files->deletionOf($volume);
    }
}
