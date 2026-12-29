<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Records\RecordReference;
use App\Engine\Shell\Models\Process;
use App\Http\Data\DialogReferenceData;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Chat\Http\Dialogs\DockInChatDialog;
use Domain\Chat\Http\Menus\DockMenuExtension;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Inboxes\Commands\ChangeInboxAccess\ChangeInboxAccessCommand;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(DockMenuExtension::class)]
final class DockMenuExtensionTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsDockItems;
    use SeedsInbox;

    public function test_a_command_offers_no_dock_in_chat_as_it_belongs_to_its_chat(): void
    {
        $processId = $this->commandIn($this->workingChat(), 'toolu_1');
        $record = RecordReference::to(Process::class, $processId)->toText();

        $this->assertSame([], $this->dockItemsOf($this->menuOf($record), $record));
    }

    public function test_the_item_opens_the_dialog_of_the_record_and_carries_no_chat(): void
    {
        $this->dockChat();
        $record = $this->bookmarkRecord();

        $menu = $this->menuOf($record);
        $items = $this->dockItemsOf($menu, $record);

        $this->assertCount(1, $items);
        $this->assertNull($items[0]['disabledReason']);
        $this->assertSame([], $menu->forms);
    }

    public function test_a_viewer_who_only_reads_has_it_greyed_out(): void
    {
        $viewer = $this->actor();
        $reading = $this->inboxWith($viewer, $this->newActor())->id;

        $this->dispatch(new ChangeInboxAccessCommand($reading, $viewer->actorId(), InboxAccess::Read));

        $record = $this->bookmarkRecord();
        $items = $this->dockItemsOf($this->menuOf($record), $record);

        $this->assertSame(__('chat.dock_form.no_chats'), $items[0]['disabledReason']);
    }

    public function test_the_menu_is_as_large_and_as_costly_with_60_chats_as_with_1(): void
    {
        $this->dockChat();
        $record = $this->bookmarkRecord();
        [$oneQueries, $oneMenu] = $this->measuredMenuOf($record);

        for ($number = 2; $number <= 60; $number++) {
            $this->openInbox("Chat {$number}", [$this->current()->actor()]);
        }

        [$manyQueries, $manyMenu] = $this->measuredMenuOf($record);

        $this->assertSame($oneQueries, $manyQueries);
        $this->assertSame(strlen($oneMenu), strlen($manyMenu));
    }

    /**
     * How many queries of inboxes opening the menu sends, and the menu as it is sent.
     *
     * @return array{int, string}
     */
    private function measuredMenuOf(string $record): array
    {
        $menu = null;
        $queries = $this->queriesOn('inboxes', function () use ($record, &$menu): void {
            $menu = $this->menuOf($record);
        });

        return [count($queries), json_encode($menu?->toArray(), JSON_THROW_ON_ERROR)];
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
