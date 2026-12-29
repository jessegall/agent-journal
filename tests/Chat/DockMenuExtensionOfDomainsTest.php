<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Http\Data\DialogReferenceData;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Chat\Http\Dialogs\DockInChatDialog;
use Domain\Chat\Http\Menus\DockMenuExtension;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Tests\Chat\Support\DocksTasks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DockMenuExtension::class)]
final class DockMenuExtensionOfDomainsTest extends EngineTestCase
{
    use DocksTasks;
    use SeedsDockItems;
    use SeedsInbox;

    public function test_a_task_offers_dock_in_chat(): void
    {
        $this->dockChat();
        $record = $this->taskRecord();

        $item = $this->dockItemsOf($this->menuOf($record), $record)[0];

        $this->assertNull($item['disabledReason']);
    }

    public function test_a_memory_offers_no_dock_in_chat(): void
    {
        $this->dockChat();

        $memory = $this->dispatch(new CreateMemoryCommand(CreateMemoryData::new(text: 'Use tabs', weight: 5)));

        $record = "memory:{$memory->id}";

        $this->assertSame([], $this->dockItemsOf($this->menuOf($record), $record));
    }

    public function test_without_chats_dock_in_chat_is_greyed_out(): void
    {
        $this->actor();

        $record = $this->taskRecord();

        $items = $this->dockItemsOf($this->menuOf($record), $record);

        $this->assertSame(__('chat.dock_form.no_chats'), $items[0]['disabledReason']);
    }

    /**
     * The menu's items that open the dialog for the record.
     *
     * @return list<array<string, mixed>>
     */
    private function dockItemsOf(MenuData $menu, string $record): array
    {
        $key = DialogReferenceData::forRecord(DockInChatDialog::class, $record)->key;
        $items = array_merge([], ...array_column($menu->toArray()['groups'], 'items'));

        return array_values(array_filter($items, static fn (array $item): bool => $item['key'] === $key));
    }

    /**
     * The record's menu as the viewer opens it.
     */
    private function menuOf(string $record): MenuData
    {
        $request = new MenuRequest(RecordMenu::KEY, $record, $this->current()->actor());

        return $this->app->make(ContextMenuRegistry::class)->open($request)->get();
    }
}
