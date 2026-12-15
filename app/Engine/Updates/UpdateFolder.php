<?php

declare(strict_types=1);

namespace App\Engine\Updates;

use App\Engine\Settings\Settings;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;

/**
 * The folder the journal shares with the host updater (scripts/updater.sh): the journal writes whether it updates by
 * itself and asks for an update there.
 */
final readonly class UpdateFolder
{
    /**
     * The setting that lets the journal install a newer version of its branch by itself.
     */
    public const string AUTOMATIC = 'updates.automatic';

    public function __construct(
        private Filesystem $files,
        private Settings $settings,
        #[Config('journal.updates.folder')]
        private string $folder,
    ) {}

    /**
     * Writes whether the journal updates by itself, as the setting says now.
     */
    public function writeAutomatic(): void
    {
        $this->files->ensureDirectoryExists($this->folder);

        $switch = $this->settings->switchOf(self::AUTOMATIC) ? 'on' : 'off';

        $this->files->put($this->folder.'/auto', $switch.PHP_EOL);
    }
}
