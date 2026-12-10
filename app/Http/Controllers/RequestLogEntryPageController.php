<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Pages\Settings\SettingsPage;
use Inertia\Response;

/**
 * Opens a particular request inside the settings log.
 *
 * @deprecated
 */
final readonly class RequestLogEntryPageController extends JournalController
{
    public function __invoke(): Response
    {
        return $this->renderPage(SettingsPage::class);
    }
}
