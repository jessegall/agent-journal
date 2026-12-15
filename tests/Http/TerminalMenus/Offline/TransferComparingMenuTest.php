<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Offline\TransferComparingMenu;

#[TerminalMenuTest(TransferComparingMenu::class)]
final class TransferComparingMenuTest extends EngineTestCase
{
    public function test_the_screen_turns_a_spinner_while_the_files_are_compared(): void
    {
        $response = $this->app->make(TransferComparingMenu::class)->toMenuResponse();

        $this->assertSame('comparing', $response->key);
        $this->assertSame(['header', 'progress', 'keys'], array_column($response->sections, 'type'));
        $this->assertSame('comparing', $response->sections[1]->key);
        $this->assertEquals([new GoBack()->hint()], $response->sections[2]->keys);
    }
}
