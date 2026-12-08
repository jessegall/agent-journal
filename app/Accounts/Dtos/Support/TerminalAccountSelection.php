<?php

declare(strict_types=1);

namespace App\Accounts\Dtos\Support;

use App\Drivers\DriverKey;

/**
 * The terminal account a caller asks for: the driver it runs, and the host machine it is labelled with.
 */
final readonly class TerminalAccountSelection
{
    public function __construct(
        public DriverKey $driver,
        public string $label,
    ) {}
}
