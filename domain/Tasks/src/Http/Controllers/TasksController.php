<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Controllers;

use Domain\Tasks\Http\Pages\Tasks\TasksPage;
use Domain\Tasks\Http\Requests\TaskRequest;

/**
 * The Tasks page, rendered from its page object.
 */
final readonly class TasksController
{
    public const string PAGE = TasksPage::COMPONENT;

    public function index(): TasksPage
    {
        return TasksPage::from();
    }

    public function task(TaskRequest $request): TasksPage
    {
        return TasksPage::from();
    }
}
