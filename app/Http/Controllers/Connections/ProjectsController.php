<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Http\Controllers\JournalController;
use App\Http\Pages\Projects\ProjectShowPage;
use App\Http\Pages\Projects\ProjectsIndexPage;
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
