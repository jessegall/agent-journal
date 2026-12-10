<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pages;

use App\Http\Controllers\JournalController;
use App\Http\Pages\ShellRequest\ShellRequestPage;
use App\Http\Pages\ShellRequests\ShellRequestsPage;
use Inertia\Response;

/**
 * The command requests pages, rendered from their page objects: the requests waiting for review, and one request.
 *
 * @deprecated
 */
final readonly class ShellRequestsController extends JournalController
{
    public function index(): Response
    {
        return $this->renderPage(ShellRequestsPage::class);
    }

    public function show(): Response
    {
        return $this->renderPage(ShellRequestPage::class);
    }
}
