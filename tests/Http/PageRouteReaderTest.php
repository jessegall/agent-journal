<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Screens\Exceptions\ScreenRefused;
use App\Http\Screens\PageRouteReader;
use Tests\Fixtures\Screens\BoardNotesScreen;
use Tests\Fixtures\Screens\BoardPage;
use Tests\Fixtures\Screens\BoardShowPage;

#[EngineTest(PageRouteReader::class)]
final class PageRouteReaderTest extends EngineTestCase
{
    public function test_a_page_opens_at_the_route_it_declares(): void
    {
        $route = $this->domain(PageRouteReader::class)->routeOf(BoardShowPage::class);

        $this->assertSame([
            '/boards/{board}',
            'boards.show',
            [
                'guest',
            ],
        ], [
            $route->path,
            $route->name,
            $route->middleware,
        ]);
    }

    public function test_a_child_screen_opens_behind_the_address_of_its_parent_page(): void
    {
        $route = $this->domain(PageRouteReader::class)->routeOf(BoardNotesScreen::class);

        $this->assertSame([
            '/boards/{board}/notes',
            'board.notes',
            [
                'guest',
            ],
        ], [
            $route->path,
            $route->name,
            $route->middleware,
        ]);
    }

    public function test_a_listed_page_without_an_address_is_refused(): void
    {
        $this->expectExceptionObject(ScreenRefused::withoutRoute(BoardPage::class));

        $this->domain(PageRouteReader::class)->routeOf(BoardPage::class);
    }
}
