<?php

declare(strict_types=1);

namespace App\Records\Enums;

/**
 * Where a durable delivery stands: waiting, held by a worker for a while, taken, failed for good, or cancelled because
 * no installed domain declares its listener.
 *
 * @deprecated
 */
enum FactDeliveryStatus: string
{
    case Pending = 'pending';
    case Claimed = 'claimed';
    case Delivered = 'delivered';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
}
