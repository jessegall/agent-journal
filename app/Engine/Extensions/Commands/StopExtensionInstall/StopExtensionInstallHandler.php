<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\StopExtensionInstall;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Engine\Updates\Dto\ExtensionRun;
use App\Engine\Updates\Enums\ExtensionStep;

#[Handles(StopExtensionInstallCommand::class)]
final readonly class StopExtensionInstallHandler extends CommandHandler
{
    public function __construct(private UpdateFolder $folder) {}

    /**
     * Writes the stop for the updater, unless the run is already switching over.
     */
    public function handle(): void
    {
        $isPast = $this->folder->status()->extension->filter(static fn (ExtensionRun $run): bool => $run->step
            ->filter(static fn (ExtensionStep $found): bool => ! $found->canStop($run->change))
            ->isDefined());

        if ($isPast->isDefined()) {
            return;
        }

        $this->folder->requestExtensionStop();
    }
}
