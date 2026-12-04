<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Http\Pages\Projects\ProjectsPage;

/**
 * The Projects page, rendered from its page object: the projects with the one shown, or at its link address the
 * connected projects beside them.
 */
final readonly class ProjectsController
{
    public const string PAGE = ProjectsPage::COMPONENT;

    public function index(): ProjectsPage
    {
        return ProjectsPage::from();
    }
}
