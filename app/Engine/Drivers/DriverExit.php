<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Drivers\Enums\DriverExitReason;

/**
 * The end of a program and why it ended.
 */
final readonly class DriverExit
{
    public function __construct(public DriverExitReason $reason) {}
}
