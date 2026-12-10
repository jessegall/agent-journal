<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers;

use App\Deprecated\Http\Pages\Settings\SettingsPage;
use Inertia\Response;
use App\Deprecated\Http\Controllers\JournalController;

/**
 * The Settings page, rendered from its page object.
 *
 * @deprecated
 */
final readonly class SettingsController extends JournalController
{
    public function __invoke(): Response
    {
        return $this->renderPage(SettingsPage::class);
    }
}
