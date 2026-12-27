<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Records\RecordReference;
use App\Engine\Shell\Models\Process;
use App\Http\Menus\Actions\CopyTextMenuActionData;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Commands\DockIfRoom\DockIfRoomCommand;
use Domain\Chat\Docking\ImmediateDockable;
use Domain\Chat\Http\Menus\DockCardMenu;
use Domain\Chat\Http\Menus\DockedProcessMenuExtension;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DockedProcessMenuExtension::class)]
final class DockedProcessMenuExtensionTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_docked_command_copies_its_command_and_another_docked_card_does_not(): void
    {
        $chatId = $this->workingChat();
        $record = RecordReference::to(Process::class, $this->commandIn($chatId, 'call-1'));

        $this->dispatch(new DockIfRoomCommand($chatId, new ImmediateDockable($record)));

        $docked = $this->itemsOf(DockItem::query()->openIn($chatId)->firstOrFail()->id);
        $task = $this->itemsOf($this->dockBookmark($chatId)->id);

        $copy = $docked[array_key_last($docked)]->action->get();

        $this->assertInstanceOf(CopyTextMenuActionData::class, $copy);
        $this->assertSame('make', $copy->text);
        $this->assertNotContains('copy-command', array_column($task, 'key'));
    }

    /**
     * The items of the menu the actor opens on the docked card.
     *
     * @param  string  $subject
     * @return list<MenuItemData>
     */
    private function itemsOf(string $subject): array
    {
        $request = new MenuRequest(DockCardMenu::KEY, $subject, $this->current()->actor());
        $menu = $this->app->make(ContextMenuRegistry::class)->open($request)->get();

        return array_merge(...array_column($menu->groups, 'items'));
    }
}
