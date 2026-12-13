<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use Domain\Projects\Models\Project;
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
    private const string SCRIPT_VIEW_PATH = 'resources/views/project-link-script.blade.php';

    private const string PROJECT_STUB_PATH = 'resources/host-scripts/journal-stub.sh';

    private const string LAUNCHER_PATH = 'resources/host-scripts/journal-launcher.sh';

    private const string DEFAULT_SERVER_NAME = 'journal';

    public function __construct(private Factory $views, private Filesystem $files) {}

    /**
     * Answers the script that reports its folder to the link route and keeps what the journal answers.
     */
    public function __invoke(string $code): Response
    {
        Project::query()->waitingOnLinkCode($code)->option()->getOrThrow(new NotFoundHttpException());

        $data = [
            'linkAddress' => route('projects.link-folder'),
            'statusAddress' => route('projects.link-status', $code),
            'journalAddress' => url('/'),
            'code' => $code,
            'serverName' => self::serverName(),
            'projectCommand' => $this->files->get(base_path(self::PROJECT_STUB_PATH)),
            'journalCommand' => $this->files->get(base_path(self::LAUNCHER_PATH)),
        ];

        $script = $this->views->file(dirname(__DIR__, 3).'/'.self::SCRIPT_VIEW_PATH, $data)->render();

        return new Response($script, 200, ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store']);
    }

    /**
     * The folder name the journal's address and key are kept under: the journal's host, or journal without one.
     */
    private static function serverName(): string
    {
        $host = (string) parse_url(url('/'), PHP_URL_HOST);
        $name = preg_replace('/[^a-z0-9.-]/', '', strtolower($host));

        if ($name === '') {
            return self::DEFAULT_SERVER_NAME;
        }

        return $name;
    }
}
