<?php

declare(strict_types=1);

namespace Domain\Reminders\Http\Controllers;

use Domain\Reminders\Http\Pages\Reminders\RemindersPage;

/**
 * The Reminders page, rendered from its page object.
 */
final readonly class RemindersController
{
    public const string PAGE = RemindersPage::COMPONENT;

    public function __invoke(): RemindersPage
    {
        return RemindersPage::from();
    }
}
