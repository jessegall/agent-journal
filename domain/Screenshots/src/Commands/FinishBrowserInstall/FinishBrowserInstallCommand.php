<?php

declare(strict_types=1);

namespace Domain\Screenshots\Commands\FinishBrowserInstall;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Screenshots\Models\BrowserInstall;
use Domain\Screenshots\Resources\BrowserInstallResource;

/**
 * Keeps how the installation of the browser ended.
 *
 * @extends Command<BrowserInstallResource>
 */
final readonly class FinishBrowserInstallCommand extends Command
{
    public function __construct(
        #[Target(BrowserInstall::class)]
        public string $installId,
        public bool $isInstalled,
    ) {}
}
