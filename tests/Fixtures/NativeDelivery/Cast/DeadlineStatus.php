<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Cast;

/**
 * Whether a deadline still runs.
 */
enum DeadlineStatus: string
{
    case Open = 'open';
    case Met = 'met';
}
