<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How far a transfer is: its preview is being made, it is ready to look at, the chosen files are being moved, the files to
 * get are ready to download, they arrived, or it failed.
 */
enum ProjectTransferStatus: string
{
    use ComparesSelf;

    case Completed = 'completed';
    case Failed = 'failed';
    case Incomplete = 'incomplete';
    case Previewed = 'previewed';
    case Previewing = 'previewing';
    case Ready = 'ready';
    case Sending = 'sending';
}
