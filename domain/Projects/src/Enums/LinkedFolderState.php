<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Whether the files of a linked folder can be asked about.
 */
enum LinkedFolderState: string
{
    use ComparesSelf;

    case Preparing = 'preparing';
    case NotConnected = 'not_connected';
    case ProgramUnavailable = 'program_unavailable';
    case ServiceUnreachable = 'service_unreachable';
}
