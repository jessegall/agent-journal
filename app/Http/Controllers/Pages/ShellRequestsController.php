<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pages;

use App\Http\Pages\ShellRequest\ShellRequestPage;
use App\Http\Pages\ShellRequests\ShellRequestsPage;

/**
 * The command requests pages, rendered from their page objects: the requests waiting for review, and one request.
 */
final readonly class ShellRequestsController
{
    public const string PAGE = ShellRequestsPage::COMPONENT;

    public const string REQUEST_PAGE = ShellRequestPage::COMPONENT;

    public function index(): ShellRequestsPage
    {
        return ShellRequestsPage::from();
    }

    public function show(): ShellRequestPage
    {
        return ShellRequestPage::from();
    }
}
