<?php

declare(strict_types=1);

namespace Domain\Terminals\Files;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Options\Option;
use Domain\Terminals\Data\MachineReadingData;
use Domain\Terminals\Data\MachineWorkerUpdateData;
use Illuminate\Filesystem\Filesystem;

/**
 * Packages the worker with its shared terminal libraries and the installed driver definitions.
 */
final readonly class MachineWorkerFile
{
    private const string LOGIN_PATH = 'resources/terminal/lib/login-path.sh';

    private const array SOURCES = [
        'resources/terminal/lib/signed-request.sh',
        'resources/terminal/lib/machine-process.sh',
        'domain/Terminals/resources/terminal/lib/digest.sh',
        'domain/Terminals/resources/terminal/lib/journal-updates.sh',
        'domain/Terminals/resources/terminal/lib/worker-drivers.sh',
        'domain/Terminals/resources/terminal/lib/machine-drivers.sh',
        'domain/Terminals/resources/terminal/lib/machine-memory.sh',
        'domain/Terminals/resources/terminal/lib/machine-work.sh',
        'domain/Terminals/resources/terminal/lib/machine-window.sh',
        'domain/Terminals/resources/terminal/connect-worker.sh',
    ];

    private const string WINDOW = 'domain/Terminals/resources/terminal/connect-window.sh';

    public function __construct(
        private Filesystem $files,
        private AccountProviderRegistry $providers,
        private MachineWindowFile $window,
    ) {}

    /**
     * The script saved on the machine when it confirms its connection.
     */
    public function contents(): string
    {
        $paths = array_map(base_path(...), self::SOURCES);
        $sources = array_map($this->files->get(...), $paths);
        $loginPath = $this->files->get(base_path(self::LOGIN_PATH));
        $source = implode("\n", ['#!/bin/sh', $loginPath, ...$sources]);
        $providers = array_map(DriversFile::lineOf(...), $this->providers->all());
        $window = $this->files->get(base_path(self::WINDOW));
        $stop = escapeshellarg(__('terminals.machines.window_stop'));
        $windowFiles = json_encode($this->window->contents(), JSON_THROW_ON_ERROR);
        $windowScript = strtr($window, [
            '@STOP@' => $stop,
            '@LOGIN_PATH@' => $loginPath,
        ]);

        return strtr($source, [
            '@WINDOW@' => escapeshellarg($windowScript),
            '@WINDOW_FILES@' => escapeshellarg($windowFiles),
            '@DRIVERS@' => implode("\n", $providers),
            '@REFUSED@' => escapeshellarg(__('terminals.machines.window_removed')),
            '@OFFLINE@' => escapeshellarg(__('machines.offline')),
            '@UNREACHABLE@' => escapeshellarg(__('terminals.machines.window_unreachable')),
            '@NEW_VERSION@' => escapeshellarg(__('terminals.machines.window.new_version')),
            '@NO_AGENTS@' => escapeshellarg(__('terminals.machines.window.no_agents')),
        ]);
    }

    /**
     * The current worker version, sending the script only when the old worker asks for it.
     *
     * @param  MachineReadingData  $reading
     * @return Option<MachineWorkerUpdateData>
     */
    public function updateFor(MachineReadingData $reading): Option
    {
        return $reading->workerDigest->map($this->replacementOf($reading, ?));
    }

    /**
     * The next version for this worker after considering whether it asked to receive it.
     */
    private function replacementOf(MachineReadingData $reading, string $previous): MachineWorkerUpdateData
    {
        $script = $this->installedScript();
        $digest = hash('sha256', $script);
        $send = $reading->wantsUpdate && $digest !== $previous;
        $replacement = Option::when($send, $script);

        return new MachineWorkerUpdateData($digest, $replacement);
    }

    /**
     * The script including the newline used by the connection script when it writes the file.
     */
    private function installedScript(): string
    {
        return $this->contents()."\n";
    }
}
