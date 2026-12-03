<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Http\Contracts\LivePageProps;
use App\Http\View\Projects\ProjectsPage;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The Projects page, rendered from its page object: the projects with the one shown, or at its link address the
 * connected projects beside them.
 */
final readonly class ProjectsController
{
    public const string PAGE = 'connections/Projects';

    /**
     * The props a page change reloads while the page is open, such as a folder that became ready.
     */
    private const array LIVE = [
        'projects',
        'shown',
        'exports',
        'exportAttempt',
        'githubAccount',
    ];

    public function __construct(private ResponseFactory $inertia, private LivePageProps $live) {}

    public function index(): Response
    {
        return $this->inertia->render(self::PAGE, $this->live->page(ProjectsPage::from(), self::LIVE));
    }
}
