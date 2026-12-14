<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How a linked folder starts the journal: the launcher the journal serves, from a link made before the client was
 * installed on the machine, or the client installed from a release.
 */
enum LinkedClient: string
{
    use ComparesSelf;

    case Served = 'served';
    case Installed = 'installed';
}
