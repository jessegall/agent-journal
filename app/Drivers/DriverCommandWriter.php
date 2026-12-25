<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\DriverProcessOptions;
use Illuminate\Filesystem\Filesystem;

/**
 * Writes a driver's command line and the settings of its run into its stdio folder, where journal-provider reads them.
 */
final readonly class DriverCommandWriter
{
    /**
     * The driver runs as the agent image's own user, which must be able to make its socket in the folder.
     */
    private const int FOLDER_MODE = 0777;

    public function __construct(private AccountProviderRegistry $providers, private Filesystem $files) {}

    /**
     * Makes the folder with the command line of the start, and its settings when it has some.
     */
    public function write(string $folder, DriverProcessOptions $start): void
    {
        $executableName = $this->providers->of($start->driver)->executableName();
        $argv = json_encode([$executableName, ...$start->arguments], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

        $this->files->ensureDirectoryExists($folder);
        $this->files->put("{$folder}/argv.json", $argv);

        foreach ($start->settings as $settings) {
            $this->files->put("{$folder}/settings", $settings);
        }

        // The driver may write there only once the command line is written.
        $this->files->chmod($folder, self::FOLDER_MODE);
    }
}
