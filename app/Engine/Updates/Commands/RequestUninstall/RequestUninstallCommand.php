<?php

declare(strict_types=1);

namespace App\Engine\Updates\Commands\RequestUninstall;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;

/**
 * Requests that the host updater remove the journal from the machine, and Docker too when chosen while it holds nothing
 * else.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class RequestUninstallCommand extends Command
{
    public function __construct(
        public bool $removesDocker,
    ) {}
}
