<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Menus;

use App\Engine\Options\Some;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Enums\MenuTarget;
use Domain\Terminals\Menus\StartChoiceMenu;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartChoiceMenu::class)]
final class StartChoiceMenuTest extends EngineTestCase
{
    public function test_each_option_sends_its_choice_to_the_address_and_replaces_the_first_screen(): void
    {
        $screen = $this->menu()->toMenuResponse();

        $choice = MenuAction::postChoice(
            '/terminal/menus/v1/choose',
            'start-choice',
            'codex',
            target: MenuTarget::First,
        );

        $this->assertSame('start-choice', $screen->key);
        $this->assertSame('Driver', $screen->title);
        $this->assertSame(['header', 'list', 'text', 'keys'], array_column($screen->sections, 'type'));
        $this->assertSame(['claude', 'codex'], array_column($screen->sections[1]->items, 'key'));
        $this->assertEquals($choice->selection(), $screen->sections[1]->items[1]->onSelect);
    }

    public function test_the_values_of_the_start_screen_come_back_with_the_item_chosen_for(): void
    {
        $screen = $this->menu()->toMenuResponse();

        $this->assertSame([
            'driver' => 'claude',
            'item' => 'driver',
        ], $screen->values);
    }

    public function test_the_screen_shows_the_keys_it_was_given(): void
    {
        $screen = $this->menu()->toMenuResponse();

        $this->assertSame([MenuAction::goBack()->hint()->label], array_column($screen->sections[3]->keys, 'label'));
    }

    /**
     * The choice of a driver, with two options.
     */
    private function menu(): StartChoiceMenu
    {
        return new StartChoiceMenu(
            '/terminal/menus/v1/choose',
            'driver',
            'Driver',
            'line',
            [TerminalMenuItemData::of('claude', 'Claude'), TerminalMenuItemData::of('codex', 'Codex')],
            [MenuAction::goBack()],
            ['driver' => 'claude'],
            new Some('hint'),
        );
    }
}
