<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Engine\Updates\UpdateFolder;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\ConnectionFolderResolver;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\View\Factory;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The link script of a project whose link waits, fetched with its one-time code and no session; any other code is not
 * found.
 */
final readonly class ShowProjectLinkScriptController
{
    /**
     * The script view path.
     */
    private const string SCRIPT_VIEW_PATH = 'resources/views/project-link-script.blade.php';

    /**
     * The project stub path.
     */
    private const string PROJECT_STUB_PATH = 'resources/host-scripts/journal-stub.sh';

    /**
     * The launcher path.
     */
    private const string LAUNCHER_PATH = 'resources/host-scripts/journal-launcher.sh';

    public function __construct(
        private Factory $views,
        private Filesystem $files,
        private UpdateFolder $updates,
        #[Config('journal.release.repository')]
        private string $repository,
        #[Config('journal.release.branch')]
        private string $branch,
    ) {}

    /**
     * Answers the script that reports its folder to the link route and keeps what the journal answers, and that starts a
     * chat in the folder afterwards when the link was made for that.
     */
    public function __invoke(string $code): Response
    {
        $project = Project::query()->waitingOnLinkCode($code)->option()->getOrThrow(new NotFoundHttpException());

        $data = [
            'linkAddress' => route('projects.link-folder'),
            'journalAddress' => url('/'),
            'code' => $code,
            'serverName' => ConnectionFolderResolver::nameOf(url('/')),
            'projectCommand' => $this->files->get(base_path(self::PROJECT_STUB_PATH)),
            'journalCommand' => $this->files->get(base_path(self::LAUNCHER_PATH)),
            'repository' => $this->repository,
            'branch' => $this->branch,
            'commit' => $this->updates->status()->installed,
            'startsChat' => $project->getLink()->starts_chat,
        ];

        $script = $this->views->file(dirname(__DIR__, 3).'/'.self::SCRIPT_VIEW_PATH, $data)->render();

        return new Response($script, 200, [
            'Content-Type' => 'text/plain',
            'Cache-Control' => 'no-store',
        ]);
    }
}
