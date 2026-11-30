<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Http\View\Projects\ProjectsPage;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The Projects page, rendered from its page object.
 */
final readonly class ProjectsController
{
    public const string PAGE = 'connections/Projects';

    public function __construct(private ResponseFactory $inertia) {}

    public function __invoke(): Response
    {
        return $this->inertia->render(self::PAGE, ProjectsPage::from());
    }
}
