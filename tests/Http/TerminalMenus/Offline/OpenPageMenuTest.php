<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\Choose;
use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Offline\OpenPageMenu;

#[TerminalMenuTest(OpenPageMenu::class)]
final class OpenPageMenuTest extends EngineTestCase
{
    public function test_the_screen_shows_the_address_with_open_and_back(): void
    {
        $response = $this->app->make(OpenPageMenu::class)->toMenuResponse();

        $this->assertSame('open-page', $response->key);
        $this->assertSame(['header', 'text', 'button', 'keys'], array_column($response->sections, 'type'));
        $this->assertSame(['{state.address}'], $response->sections[1]->lines);
        $this->assertSame('open', $response->sections[2]->key);
        $this->assertEquals([new Choose()->hint(), new GoBack()->hint()], $response->sections[3]->keys);
    }
}
