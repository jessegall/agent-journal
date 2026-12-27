<?php

declare(strict_types=1);

namespace Domain\Terminals\Listeners;

use App\Engine\Settings\Events\SettingUpdated;
use Domain\Terminals\Support\MachineNetwork;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;

/**
 * Lets the host open or close the separate machine HTTPS port after its setting changes.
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
     * Gives the host the latest setting, leaving other settings alone.
     */
    public function handle(SettingUpdated $event): void
    {
        if ($event->key !== MachineNetwork::SETTING) {
            return;
        }

        $this->files->ensureDirectoryExists($this->folder);

        $mode = $this->network->isOn() ? 'network' : 'off';

        $this->files->replace($this->folder.'/machine-network', $mode."\n");
    }
}
