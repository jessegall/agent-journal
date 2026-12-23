<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Engine\Updates\Contracts\UpdateFolder;
use Domain\Projects\Http\Requests\ProjectLinkScriptRequest;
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
     * The value of the address that makes the script open the journal once the folder is linked.
     */
    public const string OPENS = 'opens';

    /**
     * The script view path.
     */
    private const string SCRIPT_VIEW_PATH = 'resources/views/project-link-script.blade.php';

    /**
     * The script of the journal command.
     */
    private const string COMMAND_PATH = 'domain/Projects/resources/terminal/journal-command.sh';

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
     * Answers the script that reports its folder to the link route and keeps what the journal answers, and that opens
     * the journal in the folder afterwards when the address says so.
     */
    public function __invoke(ProjectLinkScriptRequest $request, string $code): Response
    {
        Project::query()->waitingOnLinkCode($code)->option()->getOrThrow(new NotFoundHttpException());

        $data = [
            'linkAddress' => route('projects.link-folder'),
            'journalAddress' => url('/'),
            'code' => $code,
            'serverName' => ConnectionFolderResolver::nameOf(url('/')),
            'journalCommand' => $this->files->get(base_path(self::COMMAND_PATH)),
            'repository' => $this->repository,
            'branch' => $this->branch,
            'opensJournal' => $request->boolean(self::OPENS),
            'commit' => $this->updates->status()->installed,
        ];

        $script = $this->views->file(dirname(__DIR__, 3).'/'.self::SCRIPT_VIEW_PATH, $data)->render();

        return new Response($script, 200, [
            'Content-Type' => 'text/plain',
            'Cache-Control' => 'no-store',
        ]);
    }
}
