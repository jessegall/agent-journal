<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Enums\MenuRole;
use App\Http\TerminalMenus\Offline\FailureMenu;

#[TerminalMenuTest(FailureMenu::class)]
final class FailureMenuTest extends EngineTestCase
{
    public function test_the_reason_stands_in_danger_under_the_title_and_esc_goes_back(): void
    {
        $response = app(FailureMenu::class)->toMenuResponse();
        $sections = $response->sections;

        $this->assertSame('failure', $response->key);
        $this->assertSame(['header', 'notice', 'keys'], array_column($sections, 'type'));
        $this->assertSame('{state.title}', $sections[0]->title);
        $this->assertSame(MenuRole::Danger, $sections[1]->role);
        $this->assertSame('{state.message}', $sections[1]->notice->title);
        $this->assertEquals([MenuAction::goBack()->hint()], $sections[2]->keys);
    }
}
