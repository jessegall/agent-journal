<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Contracts\LivePageProps;
use App\Http\Enums\PageData;
use App\Http\View\Settings\SettingsPage;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The Settings page, rendered from its page object.
 */
final readonly class SettingsController
{
    public const string PAGE = 'settings/Settings';

    public function __construct(private ResponseFactory $inertia, private LivePageProps $live) {}

    public function __invoke(): Response
    {
        $page = SettingsPage::from();
        $response = $this->inertia->render(self::PAGE, $page);
        $data = match ($page->section) {
            'services' => PageData::Services,
            'request-log' => PageData::RequestLog,
            default => null,
        };

        if ($data !== null) {
            $response->with($data->value, $this->live->version($data));
        }

        return $response;
    }
}
