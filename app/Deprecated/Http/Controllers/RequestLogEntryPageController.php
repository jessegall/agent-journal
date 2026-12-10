<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers;

use App\Deprecated\Http\Pages\Settings\SettingsPage;
use Inertia\Response;
use App\Deprecated\Http\Controllers\JournalController;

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
