<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a queued check of a linked folder waits for.
 */
enum CheckWaitReason: string
{
    use ComparesSelf;

    /**
     * No machine that holds the folder is connected.
     */
    case Machine = 'no-machine';

    /**
     * A machine is sending the files.
     */
    case Files = 'files-requested';
}
