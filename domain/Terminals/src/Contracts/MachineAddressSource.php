<?php

declare(strict_types=1);

namespace Domain\Terminals\Contracts;

use App\Engine\Options\Option;

/**
 * Supplies an installation address a connected machine may use.
 */
interface MachineAddressSource
{
    /**
     * The reachable HTTPS origin, when configured and open.
     *
     * @return Option<string>
     */
    public function address(): Option;
}
