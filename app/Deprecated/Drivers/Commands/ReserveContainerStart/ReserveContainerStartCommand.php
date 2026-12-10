<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Commands\ReserveContainerStart;

use App\Deprecated\Drivers\DriverCommand;

/**
 * @extends DriverCommand<null>
 *
 * @deprecated
 */
final readonly class ReserveContainerStartCommand extends DriverCommand
{
    public function __construct(public string $sessionId, public string $turnId) {}
}
