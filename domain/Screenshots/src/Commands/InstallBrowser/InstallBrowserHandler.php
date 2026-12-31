<?php

declare(strict_types=1);

namespace Domain\Screenshots\Commands\InstallBrowser;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Screenshots\Jobs\InstallBrowserImage;
use Domain\Screenshots\Models\BrowserInstall;
use Generator;

#[Handles(InstallBrowserCommand::class)]
final readonly class InstallBrowserHandler extends CommandHandler
{
    /**
     * Starts the installation, unless one runs or the browser is there.
     *
     * @param  BrowserInstall  $install
     * @return Generator<mixed, InstallBrowserImage, mixed, BrowserInstall>
     */
    public function handle(BrowserInstall $install): Generator
    {
        if ($install->isInstallable()) {
            $install->start();

            yield new InstallBrowserImage($install->id);
        }

        return $install;
    }
}
