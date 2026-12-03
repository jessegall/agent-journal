<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pages;

use App\Http\View\Processes\ShellRequestPage;
use App\Http\View\Processes\ShellRequestsPage;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The command requests pages, rendered from their page objects: the requests waiting for review, and one request.
 */
final readonly class ShellRequestsController
{
    public const string PAGE = 'processes/ShellRequests';

    public const string REQUEST_PAGE = 'processes/ShellRequest';

    public function __construct(private ResponseFactory $inertia) {}

    public function index(): Response
    {
        $page = ShellRequestsPage::from();

        return $this->inertia->render(self::PAGE, $page)->with('title', $page->title());
    }

    public function show(string $request): Response
    {
        $page = ShellRequestPage::from(['requestId' => $request]);

        return $this->inertia->render(self::REQUEST_PAGE, $page)->with('title', $page->title());
    }
}
