<?php

declare(strict_types=1);

namespace Domain\Projects\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Events\DriverRunStarted;
use Domain\Projects\Commands\RecordRunCheckout\RecordRunCheckoutCommand;
use Domain\Projects\Support\ProjectFolderSource;

/**
 * Records the checkout a run mounted when it starts in the project folder; a run in its scratch folder or on a user's
 * machine has none.
 */
final readonly class RecordRunCheckout
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Dispatches the record of the run's checkout for a run started in the project folder.
     */
    public function handle(DriverRunStarted $started): void
    {
        $inProjectFolder = $started->workingFolder->filter(self::isProjectFolder(...))->isDefined();

        if ($inProjectFolder) {
            $this->commands->dispatch(new RecordRunCheckoutCommand($started->runId));
        }
    }

    /**
     * Whether the folder is the one a project's checkout is mounted at.
     */
    private static function isProjectFolder(string $folder): bool
    {
        return $folder === ProjectFolderSource::FOLDER;
    }
}
