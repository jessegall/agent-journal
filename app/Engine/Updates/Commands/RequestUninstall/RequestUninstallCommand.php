<?php

declare(strict_types=1);

namespace App\Engine\Updates\Commands\RequestUninstall;

use App\Engine\Bus\Command;

/**
 * Asks the host updater to remove the journal from the machine, and Docker too when asked while it holds nothing else.
 *
 * @extends Command<null>
 */
final readonly class RequestUninstallCommand extends Command
{
    public function __construct(
        public bool $removesDocker,
    ) {}
}
