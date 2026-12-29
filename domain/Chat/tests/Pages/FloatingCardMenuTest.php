<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Http\Menus\FloatingCardMenu;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FloatingCardMenu::class)]
final class FloatingCardMenuTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_floating_window_offers_its_chat_and_close_and_no_window_chores(): void
    {
        $chatId = $this->dockChat();
        $item = $this->dockBookmark($chatId);

        $groups = $this->open($item->id, $this->current()->actor())->get()->groups;
        $chatItems = $groups[0]->items;

        $this->assertCount(1, $groups);
        $this->assertSame(route('chats.show', $chatId), $chatItems[0]->action->get()->page->href->get());
        $this->assertCount(2, $chatItems);
    }

    public function test_a_window_of_a_chat_the_viewer_is_not_in_has_its_menu_too(): void
    {
        $item = $this->dockBookmark($this->dockChat());

        $this->assertFalse($this->open($item->id, $this->newActor())->isEmpty());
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
        $request = new MenuRequest(FloatingCardMenu::KEY, $dockItemId, $actor);

        return $this->app->make(ContextMenuRegistry::class)->open($request);
    }
}
