<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageActions\Controllers;

use App\Http\Controllers\JournalController;
use App\Http\Pages\Home\HomePage;
use Inertia\Response;

final readonly class RenderPageController extends JournalController
{
    public function __invoke(): Response
    {
        return $this->renderPage(HomePage::class);
    }
}
