<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Http\Controllers;

use Illuminate\Http\Response;

/**
 * The controller of the Notes module's pages: it answers a page's address, so a test can reach the route and its checks.
 */
final readonly class NotesPageController
{
    public function __invoke(): Response
    {
        return new Response('notes page');
    }
}
