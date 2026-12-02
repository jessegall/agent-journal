<?php

declare(strict_types=1);

namespace App\Agents\Enums;

/**
 * Whether an origin still waits for an accepted turn to deliver it.
 */
enum SubagentDeliveryStatus: string
{
    case Pending = 'pending';
    case Delivered = 'delivered';
}
