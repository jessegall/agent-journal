<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Http\Pages\Projects\ProjectShowPage;
use App\Http\Pages\Projects\ProjectsIndexPage;

/**
 * The Projects page, rendered from its page object: the projects with the one shown, or at its link address the
 * connected projects beside them.
 */
final readonly class ProjectsController
{
    public function index(): ProjectsIndexPage
    {
        return ProjectsIndexPage::from();
    }

    public function project(): ProjectShowPage
    {
        return ProjectShowPage::from();
    }
}
