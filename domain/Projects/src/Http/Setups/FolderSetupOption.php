<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Setups;

use App\Enums\Icon;
use App\Http\Pages\Setups\Contracts\SetupOption;
use App\Http\Pages\Setups\Data\SetupOptionData;
use Override;

/**
 * Connecting a project whose folder is on this machine.
 */
final readonly class FolderSetupOption implements SetupOption
{
    #[Override]
    public function option(): SetupOptionData
    {
        $href = route('setup.connect.folder');

        return SetupOptionData::linkTo(
            $href,
            'folder',
            Icon::Project,
            'Folder on this machine',
            'Use a folder that is already here.',
        );
    }
}
