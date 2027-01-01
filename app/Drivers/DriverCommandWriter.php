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

    public function __construct(
        private AccountProviderRegistry $providers,
        private Filesystem $files,
        private SignInLender $signIns,
    ) {}

    /**
     * Makes the folder with the command line of the start, and its settings and lent sign-in when it has them.
     *
     * @param  string  $folder
     * @param  string  $inside  the path the driver sees the folder at
     * @param  DriverProcessOptions  $start
     * @return void
     */
    public function write(string $folder, string $inside, DriverProcessOptions $start): void
    {
        $provider = $this->providers->of($start->driver);
        $executableName = $provider->executableName();

        $this->files->ensureDirectoryExists($folder);

        $lending = [];

        foreach ($start->accountId as $accountId) {
            $lending = $this->signIns->lend($folder, $inside, $accountId, $provider);
        }

        $words = [...$lending, $executableName, ...$start->arguments];
        $argv = json_encode($words, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

        $this->files->put("{$folder}/argv.json", $argv);

        foreach ($start->settings as $settings) {
            $this->files->put("{$folder}/settings", $settings);
        }

        // The driver may write there only once the command line is written.
        $this->files->chmod($folder, self::FOLDER_MODE);
    }
}
