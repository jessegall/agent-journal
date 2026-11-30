<?php

declare(strict_types=1);

namespace Tests\Fixtures\Web;

use Illuminate\Http\Response;

/**
 * The controller of a fixture domain's page: it answers the page's address, so a test can reach the route and its
 * checks; what a real page renders is tested on the real page.
 */
final readonly class FixturePageController
{
    public function __invoke(): Response
    {
        return new Response('fixture page');
    }
}
