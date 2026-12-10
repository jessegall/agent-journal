<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Controllers;

use App\Http\Controllers\JournalController;
use Domain\Tasks\Http\Pages\Tasks\TaskBriefExcerptPage;
use Domain\Tasks\Http\Pages\Tasks\TaskBriefPage;
use Domain\Tasks\Http\Pages\Tasks\TaskCommentsPage;
use Domain\Tasks\Http\Pages\Tasks\TaskDependenciesPage;
use Domain\Tasks\Http\Pages\Tasks\TaskLogsPage;
use Domain\Tasks\Http\Pages\Tasks\TaskProofsPage;
use Domain\Tasks\Http\Pages\Tasks\TasksIndexPage;
use Inertia\Response;

/**
 * The Tasks pages: the list alone, and one task at each of its tabs.
 *
 * @deprecated
 */
final readonly class TasksController extends JournalController
{
    public function index(): Response
    {
        return $this->renderPage(TasksIndexPage::class);
    }

    public function waits(): Response
    {
        return $this->renderPage(TaskDependenciesPage::class);
    }

    public function logs(): Response
    {
        return $this->renderPage(TaskLogsPage::class);
    }

    public function proofs(): Response
    {
        return $this->renderPage(TaskProofsPage::class);
    }

    public function comments(): Response
    {
        return $this->renderPage(TaskCommentsPage::class);
    }

    public function brief(): Response
    {
        return $this->renderPage(TaskBriefPage::class);
    }

    public function briefExcerpt(): Response
    {
        return $this->renderPage(TaskBriefExcerptPage::class);
    }
}
