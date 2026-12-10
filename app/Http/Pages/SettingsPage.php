<?php

declare(strict_types=1);

namespace App\Http\Pages;

use App\Engine\Settings\Settings;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * Every declared setting with its label, its value and its default.
 */
final readonly class SettingsPage
{
    private const string TITLE = 'Settings';

    /**
     * Shows the settings page with every setting.
     */
    public function __invoke(Settings $settings, ResponseFactory $inertia): Response
    {
        return $inertia->render('settings/Index', ['title' => self::TITLE, 'settings' => $settings->all()]);
    }
}
