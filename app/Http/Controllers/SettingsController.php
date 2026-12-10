<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Pages\Settings\SettingsPage;
use Inertia\Response;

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
