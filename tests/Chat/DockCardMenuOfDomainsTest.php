<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Http\Menus\Actions\ShowInWindowMenuActionData;
use Domain\Chat\Http\Menus\DockCardMenu;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Tests\Chat\Support\DocksTasks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DockCardMenu::class)]
final class DockCardMenuOfDomainsTest extends EngineTestCase
{
    use DocksTasks;
    use SeedsDockItems;

    public function test_a_docked_card_offers_its_controls_first_and_its_records_menu_after_with_delete_last(): void
    {
        $item = $this->dockTask($this->dockChat());

        $groups = $this->open($item->id, $this->current()->actor())->get()->groups;
        $cardKeys = array_column($groups[0]->items, 'key');

        $this->assertSame('card', $groups[0]->key);
        $this->assertCount(3, $cardKeys);
        $this->assertSame(ShowInWindowMenuActionData::TYPENAME, $groups[0]->items[2]->action->get()->type);
        $this->assertSame('close', $groups[1]->key);
        $this->assertSame(MenuGroupData::DELETE, end($groups)->key);
    }

    public function test_a_card_of_a_chat_the_viewer_is_not_in_and_one_of_a_record_that_is_gone_have_no_menu(): void
    {
        $item = $this->dockTask($this->dockChat());

        $this->assertTrue($this->open($item->id, $this->newActor())->isEmpty());

        $this->dispatch(new DeleteTaskCommand(explode(':', $item->record)[1]));

        $this->assertTrue($this->open($item->id, $this->current()->actor())->isEmpty());
    }

    /**
     * The menu of the docked card as the actor opens it.
     *
     * @param  string  $dockItemId
     * @param  Actor  $actor
     * @return Option<MenuData>
     */
    private function open(string $dockItemId, Actor $actor): Option
    {
        $request = new MenuRequest(DockCardMenu::KEY, $dockItemId, $actor);

        return $this->app->make(ContextMenuRegistry::class)->open($request);
    }
}
