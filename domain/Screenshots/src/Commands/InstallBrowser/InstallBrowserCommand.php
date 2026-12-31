<?php

declare(strict_types=1);

namespace Domain\Screenshots\Commands\InstallBrowser;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Screenshots\Models\BrowserInstall;
use Domain\Screenshots\Resources\BrowserInstallResource;

/**
 * Installs the browser a chat asked for.
 *
 * @extends Command<BrowserInstallResource>
 */
#[PageCommand]
#[Policy(BrowserInstall::class, Authorize::Update)]
final readonly class InstallBrowserCommand extends Command
{
    public function __construct(
        #[Target(BrowserInstall::class)]
        public string $installId,
    ) {}
}
