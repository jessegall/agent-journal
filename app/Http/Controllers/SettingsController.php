<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\View\Settings\SettingsPage;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The Settings page, rendered from its page object.
 */
final readonly class SettingsController
{
    public const string PAGE = 'settings/Settings';

    public function __construct(private ResponseFactory $inertia) {}

    public function __invoke(): Response
    {
        return $this->inertia->render(self::PAGE, SettingsPage::from());
    }
}
