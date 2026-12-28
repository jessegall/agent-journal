<?php

declare(strict_types=1);

namespace Domain\Terminals\Listeners;

use App\Engine\Settings\Events\SettingUpdated;
use Domain\Terminals\Support\MachineNetwork;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;

/**
 * Opens or closes the separate HTTPS port for machines after its setting changes: its door reads one file at each
 * request, and the host starts or stops that door by the other.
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
     * Writes the setting for the host and for the door, leaving other settings alone.
     */
    public function handle(SettingUpdated $event): void
    {
        if ($event->key !== MachineNetwork::SETTING) {
            return;
        }

        $this->files->ensureDirectoryExists("{$this->folder}/network");

        $mode = $this->network->isOn() ? 'network' : 'off';

        foreach (['network/machines', 'machine-network'] as $file) {
            $this->files->replace("{$this->folder}/{$file}", $mode."\n");
        }
    }
}
