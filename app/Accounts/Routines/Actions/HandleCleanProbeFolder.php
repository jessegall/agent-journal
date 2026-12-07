<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Actions;

use App\Accounts\Routines\Actions\Data\CleanProbeFolder;
use App\Accounts\Routines\ProbeFolder;
use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Enums\ActionDirection;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\Depth;

final readonly class HandleCleanProbeFolder
{
    public function __construct(private FileService $files) {}

    public function run(CleanProbeFolder $action): ActionResult
    {
        $folder = ProbeFolder::for($action->probe);
        $this->files->deleteFolder($folder, Depth::levels(1));

        if ($action->folderEntryId === null) {
            return ActionResult::returned(null);
        }

        $creator = new ActionIdentity($action->folderEntryId, ActionDirection::Forward);

        return ActionResult::discharging(null, $creator);
    }
}
