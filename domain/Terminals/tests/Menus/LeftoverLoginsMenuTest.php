<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Menus;

use App\Http\TerminalMenus\Actions\MenuAction;
use Domain\Terminals\Menus\LeftoverLoginsMenu;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LeftoverLoginsMenu::class)]
final class LeftoverLoginsMenuTest extends EngineTestCase
{
    public function test_the_folders_are_listed_and_the_question_keeps_them_first(): void
    {
        $response = app(LeftoverLoginsMenu::class)->toMenuResponse();
        $sections = $response->sections;

        $this->assertSame('leftover-logins', $response->key);
        $this->assertSame(['header', 'list', 'confirm', 'keys'], array_column($sections, 'type'));
        $this->assertFalse($sections[1]->isChoosable);
        $this->assertSame('folders', $sections[1]->repeatFor->get());
        $this->assertEquals(MenuAction::cancel()->selection(), $sections[2]->items[0]->onSelect);
        $this->assertEquals(MenuAction::goOn()->selection(), $sections[2]->items[1]->onSelect);
    }
}
