<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Http\View\Projects\ProjectsPage;
use App\Web\LiveProps;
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
     * What a job changes while the link address is open: a clone that ends, a folder that connects.
     */
    private const array LIVE_WHILE_LINKING = ['connections'];

    public function __construct(private ResponseFactory $inertia, private LiveProps $live) {}

    public function index(): Response
    {
        return $this->inertia->render(self::PAGE, ProjectsPage::from());
    }

    public function link(): Response
    {
        $page = ProjectsPage::from(['isLinking' => true]);

        return $this->inertia->render(self::PAGE, $this->live->page($page, self::LIVE_WHILE_LINKING));
    }
}
