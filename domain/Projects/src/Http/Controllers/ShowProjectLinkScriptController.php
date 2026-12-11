<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use Domain\Projects\ProjectsStore;
use Illuminate\Contracts\View\Factory;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The link script of a project whose link waits, fetched with its one-time code and no session; any other code is not
 * found.
 */
final readonly class ShowProjectLinkScriptController
{
    private const string VIEW = 'resources/views/project-link-script.blade.php';

    public function __construct(private ProjectsStore $projects, private Factory $views) {}

    /**
     * Answers the script that reports its folder to the link route and keeps what the journal answers.
     */
    public function __invoke(string $code): Response
    {
        $this->projects->findWaitingOnLinkCode($code)->getOrThrow(new NotFoundHttpException());
        $data = [
            'linkAddress' => route('projects.link-folder'),
            'journalAddress' => url('/'),
            'code' => $code,
        ];
        $script = $this->views->file(dirname(__DIR__, 3).'/'.self::VIEW, $data)->render();

        return new Response($script, 200, ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store']);
    }
}
