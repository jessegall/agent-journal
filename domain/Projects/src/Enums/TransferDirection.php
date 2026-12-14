<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Which way a transfer moves files: from the linked machine to the journal, or from the journal to the machine.
 */
enum TransferDirection: string
{
    use ComparesSelf;

    case Get = 'get';
    case Send = 'send';
}
