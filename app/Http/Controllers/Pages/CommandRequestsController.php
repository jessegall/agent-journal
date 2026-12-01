<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pages;

use App\Http\View\Processes\CommandRequestPage;
use App\Http\View\Processes\CommandRequestsPage;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The command requests pages, rendered from their page objects: the requests waiting for review, and one request.
 */
final readonly class CommandRequestsController
{
    public const string PAGE = 'processes/CommandRequests';

    public const string REQUEST_PAGE = 'processes/CommandRequest';

    public function __construct(private ResponseFactory $inertia) {}

    public function index(): Response
    {
        return $this->inertia->render(self::PAGE, CommandRequestsPage::from());
    }

    public function show(string $request): Response
    {
        return $this->inertia->render(self::REQUEST_PAGE, CommandRequestPage::from(['requestId' => $request]));
    }
}
