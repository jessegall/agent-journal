<?php

declare(strict_types=1);

namespace App\Accounts\Routines;

use App\Accounts\Routines\Data\ProbeInput;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;

final readonly class ProbeFolder
{
    public static function for(ProbeInput $probe): FilePath
    {
        return FilePath::in(RootFolder::Accounts, "agent-user-probe/{$probe->attemptId}");
    }
}
