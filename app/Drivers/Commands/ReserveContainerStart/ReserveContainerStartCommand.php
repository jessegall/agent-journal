<?php

declare(strict_types=1);

namespace App\Drivers\Commands\ReserveContainerStart;

use App\Drivers\DriverCommand;

/**
 * @extends DriverCommand<null>
 *
 * @deprecated
 */
final readonly class ReserveContainerStartCommand extends DriverCommand
{
    public function __construct(public string $sessionId, public string $turnId) {}
}
