<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Projects;

use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Illuminate\Container\Attributes\Config;
use PhpOption\Option;

/**
 * The mark the updater leaves on the journal's machine: a random id in the installation folder, and that folder's
 * path on the machine. A folder's command reads it first, so run on another machine it reports that machine's name
 * with the folder, which is then linked as a folder on that machine.
 *
 * @deprecated
 */
final readonly class MachineMark
{
    /**
     * A folder of the machine, plain enough to name in a shell line without quoting.
     */
    private const string PLAIN_PATH = '#^/[A-Za-z0-9._/-]+$#';

    public function __construct(
        private FileService $files,
        #[Config('project-exports.machine_id')]
        private string $machineId,
        #[Config('project-exports.installation_root')]
        private string $installationRoot,
    ) {}

    /**
     * The shell step the command runs first: on another machine it puts that machine's name in m, and where the
     * journal was never marked, such as a development checkout no updater runs in, it leaves m empty.
     */
    public function machineLine(): string
    {
        $idFile = FilePath::in(RootFolder::Project, $this->machineId);
        $rootFile = FilePath::in(RootFolder::Project, $this->installationRoot);
        $id = $this->files->readWhenPresent($idFile)->filter($this->isMachineId(...));
        $root = $this->files->readWhenPresent($rootFile)->filter($this->isPlainPath(...));

        if ($this->hasIncompleteMark($id, $root)) {
            return ':;';
        }

        return sprintf(
            '[ "$(cat %s/%s 2>/dev/null)" = %s ] || m=$(hostname -s 2>/dev/null || hostname);',
            $root->get(),
            $this->machineId,
            $id->get(),
        );
    }

    private function isMachineId(string $text): bool
    {
        return preg_match('/^[0-9a-f]{32}$/', $text) === 1;
    }

    private function isPlainPath(string $text): bool
    {
        return preg_match(self::PLAIN_PATH, $text) === 1;
    }

    /**
     * @param  \PhpOption\Option<*>  $id
     * @param  \PhpOption\Option<*>  $root
     */
    private function hasIncompleteMark(Option $id, Option $root): bool
    {
        return $id->isEmpty() || $root->isEmpty();
    }
}
