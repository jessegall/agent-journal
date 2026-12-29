<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Console;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Extensions\Commands\DeleteExtensionData\DeleteExtensionDataCommand;
use Illuminate\Console\Command;
use Override;

/**
 * Deletes, for the host updater, the data of an extension that is no longer installed.
 */
final class ExtensionDataRemover extends Command
{
    /**
     * {@inheritDoc}
     */
    protected $signature = 'journal:delete-extension-data {extension}';

    /**
     * Names the command with its text.
     */
    #[Override]
    protected function configure(): void
    {
        $this->setDescription(__('core.engine.extensions.console.extension_data_remover.description'));
    }

    /**
     * Deletes the data and gives success.
     */
    public function handle(CommandBus $commands): int
    {
        $commands->dispatch(new DeleteExtensionDataCommand((string) $this->argument('extension')));

        return self::SUCCESS;
    }
}
