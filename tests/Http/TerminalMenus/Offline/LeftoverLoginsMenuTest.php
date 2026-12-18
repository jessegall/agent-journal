<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\Cancel;
use App\Http\TerminalMenus\Actions\GoOn;
use App\Http\TerminalMenus\Offline\LeftoverLoginsMenu;

#[TerminalMenuTest(LeftoverLoginsMenu::class)]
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
        $this->assertSame(new Cancel()->selection(), $sections[2]->items[0]->onSelect);
        $this->assertSame(new GoOn()->selection(), $sections[2]->items[1]->onSelect);
    }
}
