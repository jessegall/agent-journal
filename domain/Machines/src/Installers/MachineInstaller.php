<?php

declare(strict_types=1);

namespace Domain\Machines\Installers;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Installers\Contracts\Installer;
use App\Engine\Installers\Dto\InstallerCode;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Updates\NetworkAddress;
use Domain\Machines\Contracts\MachineWorkerFiles;
use Domain\Machines\Models\Machine;
use Domain\Machines\Models\MachineOffer;
use Domain\Machines\Support\MachineAddress;
use Domain\Machines\Support\ProcessLine;
use Illuminate\Filesystem\Filesystem;
use Override;

/**
 * Gives the script that connects a machine to this journal.
 */
final readonly class MachineInstaller implements Installer
{
    private const string FOLDER = 'domain/Machines/resources/terminal/';

    /**
     * What the script uses of the journal's own shell library: bringing jq, and random values.
     */
    private const array LIBRARIES = ['scripts/lib/jq.sh', 'scripts/lib/random.sh'];

    public function __construct(
        private Filesystem $files,
        private Journal $journal,
        private MachineAddress $address,
        private NetworkAddress $network,
        private ProcessLine $processLine,
    ) {}

    /**
     * The script for Runs processes of the line that gave out the code, else the one that hosts agents with the words
     * the user reads and the addresses the machine may use; none for another code, and while no domain gives the files
     * of a worker.
     */
    #[Override]
    public function scriptFor(InstallerCode $code): Option
    {
        foreach (MachineOffer::query()->forCode($code->code)->option() as $offer) {
            if ($offer->isUsed()) {
                return new Some($this->processLine->refusal(__('machines.script_used')));
            }

            if ($offer->isExpired()) {
                return new Some($this->processLine->refusal(__('machines.script_expired')));
            }

            return new Some($this->processLine->withCode($offer->script, $code));
        }

        if (! Machine::query()->withOpenCode($code->code)->exists()) {
            return new None();
        }

        foreach ($this->journal->extensions()->implementing(MachineWorkerFiles::class)->make() as $files) {
            $script = strtr($this->fileOf('connect.sh'), [...$this->words($files), ...$this->connectionOf($code)]);

            return new Some($script);
        }

        return new None();
    }

    /**
     * The addresses of the journal, the code that lets the machine connect and the certificate to expect.
     *
     * @param  InstallerCode  $code
     * @return array<string, string>
     */
    #[KeyedByName('each mark of the script')]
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
     * @param  MachineWorkerFiles  $files
     * @return array<string, string>
     */
    #[KeyedByName('each mark of the script')]
    private function words(MachineWorkerFiles $files): array
    {
        return [
            '@LIBRARY@' => implode(PHP_EOL, array_map($this->libraryOf(...), self::LIBRARIES)),
            '@EXISTS_TITLE@' => escapeshellarg(__('machines.exists_title')),
            '@EXISTS_ACCEPT@' => escapeshellarg(__('machines.exists_accept')),
            '@FAILED@' => escapeshellarg(__('machines.failed')),
            '@NOT_CONNECTED@' => escapeshellarg(__('machines.not_connected')),
            '@RETRY@' => escapeshellarg(__('machines.retry')),
            '@TERMINAL@' => escapeshellarg(__('machines.needs_terminal')),
            '@TRUST_TITLE@' => escapeshellarg(__('machines.trust_title')),
            '@TRUST_ACCEPT@' => escapeshellarg(__('machines.trust_accept')),
            '@TRUST_REFUSE@' => escapeshellarg(__('machines.trust_refuse')),
            '@CANCEL@' => escapeshellarg(__('core.terminal_menus.actions.cancel')),
            '@EXISTS@' => escapeshellarg(__('machines.already_connected')),
            '@REQUIRED@' => escapeshellarg(__('machines.required_tools')),
            '@TRUST@' => escapeshellarg(__('machines.trust')),
            '@UNREACHABLE@' => escapeshellarg(__('machines.unreachable')),
            '@WORKER@' => escapeshellarg($files->worker()),
            '@COMMAND@' => escapeshellarg($files->command()),
            '@COMMAND_PATH@' => escapeshellarg(__('machines.command_path')),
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
