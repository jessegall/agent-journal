<?php

declare(strict_types=1);

namespace App\Projects\Support;

use App\Support\Files\Contracts\Files;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\Place;
use Illuminate\Container\Attributes\Config;

/**
 * The mark the updater leaves on the journal's machine: a random id in the installation folder, and that folder's
 * path on the machine. A folder's command checks it first, so run on another computer it refuses instead of
 * reporting a path the journal's machine does not have.
 */
final readonly class MachineMark
{
    /**
     * A folder of the machine, plain enough to name in a shell line without quoting.
     */
    private const string PLAIN_PATH = '#^/[A-Za-z0-9._/-]+$#';

    public function __construct(
        private Files $files,
        #[Config('project-exports.machine_id')]
        private string $machineId,
        #[Config('project-exports.installation_root')]
        private string $installationRoot,
    ) {}

    /**
     * The shell step the command runs first: it stops on another computer, and passes where the journal was never
     * marked, such as a development checkout no updater runs in.
     */
    public function checkLine(): string
    {
        $idFile = FilePath::in(Place::Project, $this->machineId);
        $rootFile = FilePath::in(Place::Project, $this->installationRoot);
        $id = $this->files->readWhenPresent($idFile)->filter($this->isMachineId(...));
        $root = $this->files->readWhenPresent($rootFile)->filter($this->isPlainPath(...));

        if ($id->isEmpty() || $root->isEmpty()) {
            return ':;';
        }

        return sprintf(
            '[ "$(cat %s/%s 2>/dev/null)" = %s ] || { echo "%s" >&2; exit 1; };',
            $root->get(),
            $this->machineId,
            $id->get(),
            'This is another computer: run the command on the machine the journal runs on.',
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
}
