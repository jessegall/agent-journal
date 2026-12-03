<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Http\Contracts\LivePageProps;
use App\Http\Enums\PageData;
use App\Http\View\Projects\ProjectsPage;
use App\Projects\Project\LocalFolderSearch;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The Projects page, rendered from its page object: the projects with the one shown, or at its link address the
 * connected projects beside them.
 */
final readonly class ProjectsController
{
    public const string PAGE = 'projects/Index';

    /**
     * The props a page change reloads while the page is open, such as a folder that became ready.
     */
    private const array LIVE = [
        'projects',
        'layout',
        'shown',
        'exports',
        'exportAttempt',
        'exportRefusal',
        'machineFolders',
        'githubAccount',
    ];

    public function __construct(private ResponseFactory $inertia, private LivePageProps $live) {}

    public function index(LocalFolderSearch $search): Response
    {
        $page = ProjectsPage::from();
        $response = $this->inertia->render(self::PAGE, $this->live->page($page, self::LIVE));

        if ($page->isLocalInstallation) {
            $response->with(PageData::FolderSearch->value, $this->live->readOn(
                PageData::FolderSearch,
                $search->current(...),
            ));
        }

        return $response;
    }
}
