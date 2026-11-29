<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Connections\Integrations\ModuleInstaller;
use Illuminate\Console\Command;

/**
 * Removes an installed integration module: no new use starts from this moment, and its release stays for the cleanup
 * of the credentials it issued.
 */
final class RemoveIntegrationCommand extends Command
{
    protected $signature = 'integration:remove {key : The installed module}';

    protected $description = 'Remove an installed integration module';

    public function handle(ModuleInstaller $installer): int
    {
        $receipt = $installer->remove((string) $this->argument('key'));
        $this->line("Removed {$receipt->key}; its release {$receipt->release} stays until its cleanup ends.");
        $this->call('queue:restart');

        return self::SUCCESS;
    }
}
