<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Listeners;

use App\Engine\Settings\Events\SettingUpdated;
use Domain\JournalLinks\Support\MachineTunnel;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;

/**
 * Writes the machine tunnel switch for the front door.
 */
final readonly class WriteMachineTunnel
{
    public function __construct(
        private MachineTunnel $machines,
        private Filesystem $files,
        #[Config('journal.updates.folder')]
        private string $folder,
    ) {}

    /**
     * Writes the switch when its setting changes.
     */
    public function handle(SettingUpdated $event): void
    {
        if ($event->key !== MachineTunnel::SETTING) {
            return;
        }

        $this->write();
    }

    /**
     * Writes the current switch for the front door.
     */
    public function write(): void
    {
        $switch = "{$this->folder}/tunnel-switch";

        $this->files->ensureDirectoryExists($switch);

        $mode = $this->machines->isOn() ? 'on' : 'off';

        $this->files->replace("{$switch}/machine-tunnel", $mode);
    }
}
