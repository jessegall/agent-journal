<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Console;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Extensions\Commands\KeepExtensionData\KeepExtensionDataCommand;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Override;

/**
 * Notes, for the host updater, that an extension it uninstalled has its data kept, or says that the data is deleted.
 */
final class ExtensionDataKeeper extends Command
{
    /**
     * {@inheritDoc}
     */
    protected $signature = 'journal:keep-extension-data {extension}';

    /**
     * Names the command with its text.
     */
    #[Override]
    protected function configure(): void
    {
        $this->setDescription(__('core.engine.extensions.console.extension_data_keeper.description'));
    }

    /**
     * Keeps the data and gives success; prints the word deleted for data that is gone.
     */
    public function handle(CommandBus $commands): int
    {
        $command = new KeepExtensionDataCommand((string) $this->argument('extension'), CarbonImmutable::now());
        $extension = $commands->dispatch($command);

        if ($extension->dataKeptAt->isEmpty()) {
            $this->line('deleted');
        }

        return self::SUCCESS;
    }
}
