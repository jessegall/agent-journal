<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Http\Menus\FloatingCardMenu;
use Domain\Chat\Tests\Support\SeedsDockItems;
use PhpOption\Option;

#[Tests(FloatingCardMenu::class)]
final class FloatingCardMenuTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_floating_window_offers_move_and_resize_then_its_chat_dock_back_and_close(): void
    {
        $chatId = $this->dockChat();
        $item = $this->dockTask($chatId);

        $groups = $this->open($item->id, $this->current()->actor())->get()->groups;
        $chatItems = $groups[1]->items;

        $this->assertSame(['move', 'resize'], array_column($groups[0]->items, 'key'));
        $this->assertSame(route('chats.show', $chatId), $chatItems[0]->action->page->href);
        $this->assertSame('dock-back', $chatItems[1]->key);
        $this->assertCount(3, $chatItems);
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
