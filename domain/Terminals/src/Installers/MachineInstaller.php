<?php

declare(strict_types=1);

namespace Domain\Terminals\Installers;

use App\Engine\Installers\Contracts\Installer;
use App\Engine\Installers\Dto\InstallerCode;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Updates\NetworkAddress;
use Domain\Terminals\Files\MachineWindowFile;
use Domain\Terminals\Files\MachineWorkerFile;
use Domain\Terminals\Models\Machine;
use Domain\Terminals\Support\MachineAddress;
use Illuminate\Filesystem\Filesystem;
use Override;

/**
 * Gives the script that connects a machine to this journal.
 */
final readonly class MachineInstaller implements Installer
{
    private const string FOLDER = 'domain/Terminals/resources/terminal/';

    /**
     * What the script uses of the journal's own shell library: bringing jq, and random values.
     */
    private const array LIBRARIES = ['scripts/lib/jq.sh', 'scripts/lib/random.sh'];

    public function __construct(
        private Filesystem $files,
        private MachineWorkerFile $worker,
        private MachineWindowFile $windowFiles,
        private MachineAddress $address,
        private NetworkAddress $network,
    ) {}

    /**
     * The script with the words the user reads in the terminal and the addresses the machine may use.
     */
    #[Override]
    public function scriptFor(InstallerCode $code): Option
    {
        if (! Machine::query()->withOpenCode($code->code)->exists()) {
            return new None();
        }

        $script = strtr($this->fileOf('connect.sh'), [...$this->words(), ...$this->connectionOf($code)]);

        return new Some($script);
    }

    /**
     * The addresses of the journal, the code that lets the machine connect and the certificate to expect.
     *
     * @param  InstallerCode  $code
     * @return array<string, string>
     */
    private function connectionOf(InstallerCode $code): array
    {
        $site = $this->address->site();
        $addresses = array_map(escapeshellarg(...), $site->addresses());

        return [
            '@ADDRESSES@' => implode(' ', $addresses),
            '@CODE@' => escapeshellarg($code->code),
            '@PIN@' => implode(array_map(escapeshellarg(...), [...$site->pin])),
            '@PAGE_CERTIFICATE@' => implode(array_map(escapeshellarg(...), [...$this->network->certificate()])),
        ];
    }

    /**
     * The texts and files the script writes on the machine.
     *
     * @return array<string, string>
     */
    private function words(): array
    {
        $stop = escapeshellarg(__('terminals.machines.window_stop'));
        $window = strtr($this->fileOf('connect-window.sh'), ['@STOP@' => $stop]);
        $windowFiles = json_encode($this->windowFiles->contents(), JSON_THROW_ON_ERROR);

        return [
            '@LIBRARY@' => implode(PHP_EOL, array_map($this->libraryOf(...), self::LIBRARIES)),
            '@TITLE@' => escapeshellarg(__('terminals.machines.connect_title')),
            '@NAME@' => escapeshellarg(__('terminals.machines.enter_name')),
            '@CONSENT@' => escapeshellarg(__('terminals.machines.consent')),
            '@QUESTION@' => escapeshellarg(__('terminals.machines.confirm_connect')),
            '@CONNECTED@' => escapeshellarg(__('terminals.machines.connected')),
            '@EXISTS@' => escapeshellarg(__('terminals.machines.already_connected')),
            '@REQUIRED@' => escapeshellarg(__('terminals.machines.required_tools')),
            '@TRUST@' => escapeshellarg(__('terminals.machines.trust')),
            '@TRUST_LATER@' => escapeshellarg(__('terminals.machines.trust_later')),
            '@UNREACHABLE@' => escapeshellarg(__('terminals.machines.unreachable')),
            '@WORKER@' => escapeshellarg($this->worker->contents()),
            '@WINDOW@' => escapeshellarg($window),
            '@WINDOW_FILES@' => escapeshellarg($windowFiles),
            '@COMMAND@' => escapeshellarg($this->fileOf('connect-command.sh')),
            '@COMMAND_PATH@' => escapeshellarg(__('terminals.machines.command_path')),
        ];
    }

    /**
     * The contents of a script of the journal's own shell library.
     */
    private function libraryOf(string $path): string
    {
        return $this->files->get(base_path($path));
    }

    /**
     * The contents of a script of this domain.
     */
    private function fileOf(string $name): string
    {
        return $this->files->get(base_path(self::FOLDER.$name));
    }
}
