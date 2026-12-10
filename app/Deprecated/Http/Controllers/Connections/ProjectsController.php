<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Connections;

use App\Deprecated\Http\Controllers\JournalController;
use App\Deprecated\Http\Pages\Projects\ProjectShowPage;
use App\Deprecated\Http\Pages\Projects\ProjectsIndexPage;
use Inertia\Response;

/**
 * The Projects page, rendered from its page object: the projects with the one shown, or at its link address the
 * connected projects beside them.
 *
 * @deprecated
 */
final readonly class ProjectsController extends JournalController
{
    public function index(): Response
    {
        return $this->renderPage(ProjectsIndexPage::class);
    }

    public function project(): Response
    {
        return $this->renderPage(ProjectShowPage::class);
    }
}
