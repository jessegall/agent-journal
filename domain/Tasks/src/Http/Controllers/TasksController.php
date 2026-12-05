<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Controllers;

use Domain\Tasks\Http\Pages\Tasks\TaskBriefExcerptPage;
use Domain\Tasks\Http\Pages\Tasks\TaskBriefPage;
use Domain\Tasks\Http\Pages\Tasks\TaskCommentsPage;
use Domain\Tasks\Http\Pages\Tasks\TaskLogsPage;
use Domain\Tasks\Http\Pages\Tasks\TaskProofsPage;
use Domain\Tasks\Http\Pages\Tasks\TasksIndexPage;
use Domain\Tasks\Http\Pages\Tasks\TaskWaitsPage;

/**
 * The Tasks pages: the list alone, and one task at each of its tabs.
 */
final readonly class TasksController
{
    public function index(): TasksIndexPage
    {
        return TasksIndexPage::from();
    }

    public function waits(): TaskWaitsPage
    {
        return TaskWaitsPage::from();
    }

    public function logs(): TaskLogsPage
    {
        return TaskLogsPage::from();
    }

    public function proofs(): TaskProofsPage
    {
        return TaskProofsPage::from();
    }

    public function comments(): TaskCommentsPage
    {
        return TaskCommentsPage::from();
    }

    public function brief(): TaskBriefPage
    {
        return TaskBriefPage::from();
    }

    public function briefExcerpt(): TaskBriefExcerptPage
    {
        return TaskBriefExcerptPage::from();
    }
}
