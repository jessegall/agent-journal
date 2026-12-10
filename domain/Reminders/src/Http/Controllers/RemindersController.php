<?php

declare(strict_types=1);

namespace Domain\Reminders\Http\Controllers;

use App\Deprecated\Http\Controllers\JournalController;
use Domain\Reminders\Http\Pages\Reminders\RemindersPage;
use Inertia\Response;

/**
 * The Reminders page, rendered from its page object.
 *
 * @deprecated
 */
final readonly class RemindersController extends JournalController
{
    public function __invoke(): Response
    {
        return $this->renderPage(RemindersPage::class);
    }
}
