<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Http\Menus\FloatingCardMenu;
use Domain\Chat\Tests\Support\SeedsDockItems;

#[Tests(FloatingCardMenu::class)]
final class FloatingCardMenuTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_floating_window_offers_its_chat_and_close_and_no_window_chores(): void
    {
        $chatId = $this->dockChat();
        $item = $this->dockTask($chatId);

        $groups = $this->open($item->id, $this->current()->actor())->get()->groups;
        $chatItems = $groups[0]->items;

        $this->assertCount(1, $groups);
        $this->assertSame(route('chats.show', $chatId), $chatItems[0]->action->page->href);
        $this->assertCount(2, $chatItems);
    }

    public function test_a_window_of_a_chat_the_viewer_is_not_in_has_its_menu(): void
    {
        $item = $this->dockTask($this->dockChat());

        $this->assertTrue($this->open($item->id, $this->newActor())->isDefined());
    }

    /**
     * The menu of the window as the actor opens it.
     *
     * @param  string  $dockItemId
     * @param  Actor  $actor
     * @return Option<MenuData>
     */
    private function open(string $dockItemId, Actor $actor): Option
    {
        $request = MenuRequest::from(['key' => FloatingCardMenu::KEY, 'subject' => $dockItemId, 'actor' => $actor]);

        return $this->app->make(ContextMenuRegistry::class)->open($request);
    }
}
