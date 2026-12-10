<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Enums;

/**
 * How a shared record reaches another: an owned child its own provider reads, or a linked record the owner approved.
 *
 * @deprecated
 */
enum ShareRelationType: string
{
    case Owned = 'owned';
    case Linked = 'linked';
}
