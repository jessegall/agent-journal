<?php

declare(strict_types=1);

namespace Domain\Screenshots\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use Domain\Screenshots\Commands\FinishBrowserInstall\FinishBrowserInstallCommand;
use Domain\Screenshots\Support\BrowserImage;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Builds the image of the browser, on the worker for long jobs.
 */
final class InstallBrowserImage implements Job, ShouldQueue
{
    public string $connection = 'long';

    public function __construct(public string $installId) {}

    /**
     * Builds it and keeps how that ended.
     */
    public function handle(BrowserImage $image, CommandBus $commands): void
    {
        try {
            $image->install();

            $isInstalled = true;
        } catch (ImageBuildFailed) {
            $isInstalled = false;
        }

        $commands->dispatch(new FinishBrowserInstallCommand($this->installId, $isInstalled));
    }
}
