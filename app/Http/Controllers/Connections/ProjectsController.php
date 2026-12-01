<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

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

    public function __construct(private ResponseFactory $inertia) {}

    public function index(): Response
    {
        return $this->inertia->render(self::PAGE, ProjectsPage::from());
    }

    public function link(): Response
    {
        return $this->inertia->render(self::PAGE, ProjectsPage::from(['isLinking' => true]));
    }
}
