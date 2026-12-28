<?php

declare(strict_types=1);

namespace Domain\Projects\Installers;

use App\Engine\Installers\Contracts\Installer;
use App\Engine\Installers\Dto\InstallerCode;
use App\Engine\Options\Option;
use App\Engine\Settings\Contracts\InstallationId;
use App\Engine\Updates\Contracts\UpdateFolder;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\ConnectionFolderResolver;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\View\Factory;
use Illuminate\Filesystem\Filesystem;
use Override;

/**
 * Gives the script that links a folder on a machine of the user to a project.
 */
final readonly class ProjectFolderInstaller implements Installer
{
    private const string SCRIPT_VIEW_PATH = 'domain/Projects/resources/views/project-link-script.blade.php';

    /**
     * The script of the journal command.
     */
    private const string COMMAND_PATH = 'domain/Projects/resources/terminal/journal-command.sh';

    public function __construct(
        private Factory $views,
        private Filesystem $files,
        private UpdateFolder $updates,
        private InstallationId $installation,
        #[Config('journal.release.repository')]
        private string $repository,
        #[Config('journal.release.branch')]
        private string $branch,
        #[Config('app.url')]
        private string $journalAddress,
    ) {}

    /**
     * The script that reports its folder to the journal and keeps what the journal answers, and that opens the journal
     * in the folder afterwards when the code says so.
     */
    #[Override]
    public function scriptFor(InstallerCode $code): Option
    {
        return Project::query()
            ->waitingOnLinkCode($code->code)
            ->option()
            ->map(fn (): string => $this->script($code));
    }

    /**
     * The script with the code and the addresses of this journal.
     */
    private function script(InstallerCode $code): string
    {
        $installationId = $this->installation->value();

        $data = [
            'linkAddress' => route('projects.link-folder'),
            'journalAddress' => url('/'),
            'code' => $code->code,
            'serverNames' => ConnectionFolderResolver::namesOf($this->journalAddress, $installationId),
            'installation' => $installationId,
            'journalCommand' => $this->files->get(base_path(self::COMMAND_PATH)),
            'repository' => $this->repository,
            'branch' => $this->branch,
            'opensJournal' => $code->opensJournal,
            'commit' => $this->updates->status()->installed,
        ];

        return $this->views->file(base_path(self::SCRIPT_VIEW_PATH), $data)->render();
    }
}
