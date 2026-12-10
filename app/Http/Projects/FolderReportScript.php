<?php

declare(strict_types=1);

namespace App\Http\Projects;

use App\Http\Exceptions\ConnectionAddressMissing;
use App\Http\Handover\OneTimeCode;
use App\Http\Resolvers\WaitingExportAttemptResolver;
use App\Projects\Models\ProjectExportAttempt;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\View\Factory;
use SensitiveParameter;

/**
 * The script reports its folder with a one-time code and waits for the owner's decision.
 *
 * @deprecated
 */
final readonly class FolderReportScript
{
    private const string TERMINAL_LIBRARY = 'resources/host-scripts/lib/terminal-ui.sh';

    private const string TERMINAL_LINK = 'resources/host-scripts/lib/terminal-link.sh';

    private const string LAUNCHER = 'resources/host-scripts/journal-launcher.sh';

    private const string STUB = 'resources/host-scripts/journal-stub.sh';

    public function __construct(
        private Factory $views,
        private MachineMark $mark,
        private UrlGenerator $urls,
        private FileService $files,
        private OneTimeCode $codes,
    ) {}

    /**
     * @throws ConnectionAddressMissing when no folder report waits on the code
     */
    public function text(#[SensitiveParameter] string $code): string
    {
        $digest = $this->codes->digestOf($code);
        $waiting = WaitingExportAttemptResolver::withCodeDigest($digest)->resolve();

        if ($waiting->isEmpty()) {
            throw ConnectionAddressMissing::oneTimeCode();
        }

        $values = [
            'code' => escapeshellarg($code),
            'origin' => escapeshellarg($this->origin()),
            'machineLine' => $this->mark->machineLine(),
            'reportAddress' => escapeshellarg($this->urls->route('connections.projects.folder-reports')),
            'statusAddress' => escapeshellarg($this->urls->route('connections.projects.folder-report-status')),
            'projectsAddress' => escapeshellarg($this->urls->route('connections.projects')),
            'confirmationSeconds' => ProjectExportAttempt::MINUTE_LIMIT * 60,
            'terminalLibrary' => $this->files->read(FilePath::in(RootFolder::Project, self::TERMINAL_LIBRARY)),
            'terminalLink' => $this->files->read(FilePath::in(RootFolder::Project, self::TERMINAL_LINK)),
            'launcher' => $this->files->read(FilePath::in(RootFolder::Project, self::LAUNCHER)),
            'stub' => $this->files->read(FilePath::in(RootFolder::Project, self::STUB)),
        ];

        return $this->views->make('generators.folder-report-script', $values)->render();
    }

    /**
     * The journal's address, which a linked folder keeps to find its journal again.
     */
    private function origin(): string
    {
        return rtrim($this->urls->to('/'), '/');
    }
}
