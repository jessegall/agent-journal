<?php

declare(strict_types=1);

namespace Domain\Reminders\Http\Controllers;

use Domain\Reminders\Http\Pages\Reminders\RemindersPage;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The Reminders page, rendered from its page object.
 */
final readonly class RemindersController
{
    public const string PAGE = 'reminders/Index';

    public function __construct(private ResponseFactory $inertia) {}

    public function __invoke(): Response
    {
        return $this->inertia->render(self::PAGE, RemindersPage::from());
    }
}
