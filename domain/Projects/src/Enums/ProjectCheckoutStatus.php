<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

/**
 * How a checkout stands: being prepared, ready to work in, failed with a reason, or ended when its actor got another one.
 */
enum ProjectCheckoutStatus: string
{
    case Preparing = 'preparing';
    case Ready = 'ready';
    case Failed = 'failed';
    case Ended = 'ended';
}
