<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How far a transfer is: its preview is being made, it is ready to look at, the chosen files are being sent, they arrived,
 * or it failed.
 */
enum ProjectTransferStatus: string
{
    use ComparesSelf;

    case Completed = 'completed';
    case Failed = 'failed';
    case Previewed = 'previewed';
    case Previewing = 'previewing';
    case Sending = 'sending';
}
