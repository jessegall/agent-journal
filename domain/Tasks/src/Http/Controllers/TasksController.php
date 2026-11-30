<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Controllers;

use Domain\Tasks\Http\View\TasksPage;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The Tasks page, rendered from its page object.
 */
final readonly class TasksController
{
    public const string PAGE = 'tasks/Index';

    public function __construct(private ResponseFactory $inertia) {}

    public function __invoke(): Response
    {
        return $this->inertia->render(self::PAGE, TasksPage::from());
    }
}
