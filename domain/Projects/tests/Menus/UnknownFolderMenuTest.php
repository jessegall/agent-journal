<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Menus;

use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Data\MenuSelectionData;
use Domain\Projects\Menus\UnknownFolderMenu;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UnknownFolderMenu::class)]
final class UnknownFolderMenuTest extends EngineTestCase
{
    public function test_the_screen_is_known_by_its_key(): void
    {
        $response = $this->app->make(UnknownFolderMenu::class)->toMenuResponse();

        $this->assertSame('unknown-folder', $response->key);
    }

    public function test_enter_goes_on_and_esc_stops(): void
    {
        $keys = $this->app->make(UnknownFolderMenu::class)->toMenuResponse()->sections[4];
        $expected = [MenuAction::goOn()->selection(), MenuAction::cancel()->selection()];
        $actual = array_map(static fn ($key): MenuSelectionData => $key->onSelect, $keys->keys);

        $this->assertEquals(
            $expected,
            $actual,
        );
    }
}
