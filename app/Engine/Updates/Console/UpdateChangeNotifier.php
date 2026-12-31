<?php

declare(strict_types=1);

namespace App\Engine\Updates\Console;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Updates\Commands\NotifyUpdateChange\NotifyUpdateChangeCommand;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Engine\Updates\OutdatedJobRetrier;
use Illuminate\Console\Command;
use Override;

/**
 * Passes on the host updater's report that its update started, moved to another step or ended, so every open page
 * shows the update as it stands.
 */
final class UpdateChangeNotifier extends Command
{
    /**
     * {@inheritDoc}
     */
    protected $signature = 'journal:update-reported';

    /**
     * Names the command with its text.
     */
    #[Override]
    protected function configure(): void
    {
        $this->setDescription(__('core.engine.updates.console.update_change_notifier.description'));
    }

    /**
     * Passes the change on and gives success. Once the update ended every worker is of one version, so the jobs an older
     * one could not read are queued again.
     */
    public function handle(CommandBus $commands, UpdateFolder $folder, OutdatedJobRetrier $jobs): int
    {
        $commands->dispatch(new NotifyUpdateChangeCommand());

        if (! $folder->status()->isRunning) {
            $jobs->retry();
        }

        return self::SUCCESS;
    }
}
