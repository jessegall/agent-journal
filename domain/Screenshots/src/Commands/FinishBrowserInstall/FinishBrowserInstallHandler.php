<?php

declare(strict_types=1);

namespace Domain\Screenshots\Commands\FinishBrowserInstall;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Screenshots\Models\BrowserInstall;

#[Handles(FinishBrowserInstallCommand::class)]
final readonly class FinishBrowserInstallHandler extends CommandHandler
{
    /**
     * Notifies every waiting chat that the browser is there, or the one that asked that it failed.
     */
    public function handle(FinishBrowserInstallCommand $command, BrowserInstall $install): BrowserInstall
    {
        if ($command->isInstalled) {
            BrowserInstall::installed();
        } else {
            $install->fail();
        }

        return $install;
    }
}
