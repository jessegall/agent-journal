<?php

declare(strict_types=1);

namespace Domain\Machines\Listeners;

use App\Engine\Settings\Events\SettingUpdated;
use App\Engine\Updates\UpdateFolder;
use Domain\Machines\Support\MachineNetwork;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;

/**
 * Asks the host to open or close the separate HTTPS port for machines after its setting changes.
 */
final readonly class WriteMachineNetwork
{
    public function __construct(
        private MachineNetwork $network,
        private Filesystem $files,
        #[Config('journal.updates.folder')]
        private string $folder,
    ) {}

    /**
     * Writes the setting for the host, leaving other settings alone.
     */
    public function handle(SettingUpdated $event): void
    {
        if ($event->key !== MachineNetwork::SETTING) {
            return;
        }

        $requests = "{$this->folder}/".UpdateFolder::REQUESTS;

        $this->files->ensureDirectoryExists($requests);

        $mode = $this->network->isOn() ? 'network' : 'off';

        $this->files->replace("{$requests}/machine-network", $mode."\n");
    }
}
