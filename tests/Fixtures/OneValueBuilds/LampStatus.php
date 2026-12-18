<?php

declare(strict_types=1);

namespace Tests\Fixtures\OneValueBuilds;

/**
 * Whether a lamp is on.
 */
enum LampStatus: string
{
    case On = 'on';
    case Off = 'off';
}
