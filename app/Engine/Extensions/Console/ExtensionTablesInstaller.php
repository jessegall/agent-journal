<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Console;

use App\Engine\Extensions\Trial\SilentQueues;
use Illuminate\Console\Command;
use Override;

/**
 * Runs the migrations of an extension on a copy of the database. What came of it is read by another program, so nothing
 * this one prints counts. It never runs against the database of the journal.
 */
final class ExtensionTablesInstaller extends Command
{
    /**
     * {@inheritDoc}
     */
    protected $signature = 'journal:install-extension-tables';

    /**
     * Names the command with its text.
     */
    #[Override]
    protected function configure(): void
    {
        $this->setDescription(__('core.engine.extensions.console.extension_tables_installer.description'));
    }

    /**
     * Migrates the copy.
     */
    public function handle(SilentQueues $queues): int
    {
        $queues->silence();

        return $this->call('migrate', ['--force' => true]);
    }
}
