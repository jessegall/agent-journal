<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Console;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Extensions\Commands\KeepExtensionTables\KeepExtensionTablesCommand;
use Illuminate\Console\Command;
use Override;

/**
 * Keeps, for the host updater, the tables and sequences it put in the database for a version.
 */
final class ExtensionTablesKeeper extends Command
{
    /**
     * {@inheritDoc}
     */
    protected $signature = 'journal:keep-extension-tables {version} {table?*}';

    /**
     * Names the command with its text.
     */
    #[Override]
    protected function configure(): void
    {
        $this->setDescription(__('core.engine.extensions.console.extension_tables_keeper.description'));
    }

    /**
     * Keeps the names and gives success.
     */
    public function handle(CommandBus $commands): int
    {
        $tables = array_values((array) $this->argument('table'));

        $commands->dispatch(new KeepExtensionTablesCommand((string) $this->argument('version'), $tables));

        return self::SUCCESS;
    }
}
