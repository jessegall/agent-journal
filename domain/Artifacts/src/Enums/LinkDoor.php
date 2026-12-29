<?php

declare(strict_types=1);

namespace Domain\Artifacts\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How a link is reached: on the public domain of the journal itself, or through a tunnel.
 */
enum LinkDoor: string
{
    use ComparesSelf;

    case Direct = 'direct';
    case Tunnel = 'tunnel';
}
