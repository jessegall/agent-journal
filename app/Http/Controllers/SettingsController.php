<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Pages\Settings\SettingsPage;

/**
 * The Settings page, rendered from its page object.
 */
final readonly class SettingsController
{
    public function __invoke(): SettingsPage
    {
        return SettingsPage::from();
    }
}
