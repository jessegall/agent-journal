<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Records\RecordReference;
use App\Engine\Shell\Models\Process;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Http\Menus\DockMenuExtension;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Inboxes\Commands\ChangeInboxAccess\ChangeInboxAccessCommand;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DockMenuExtension::class)]
final class DockMenuExtensionTest extends EngineTestCase
{
    use SeedsDockItems;
    use SeedsInbox;

    public function test_a_command_offers_no_dock_in_chat_as_it_belongs_to_its_chat(): void
    {
        $processId = $this->commandIn($this->workingChat(), 'toolu_1');
        $record = RecordReference::to(Process::class, $processId)->toText();

        $this->assertSame([], $this->dockFormsOf($this->menuOf($record)));
    }

    public function test_the_form_offers_only_the_chats_the_viewer_writes_in(): void
    {
        $writable = $this->dockChat();
        $viewer = $this->current()->actor();
        $reading = $this->inboxWith($viewer, $this->newActor())->id;

        $this->dispatch(new ChangeInboxAccessCommand($reading, $viewer->actorId(), InboxAccess::Read));

        $forms = $this->dockFormsOf($this->menuOf($this->bookmarkRecord()));

        $this->assertCount(1, $forms);
        $offered = array_map(static fn ($chat): string => $chat->value, $forms[0]->fields[0]->options);

        $this->assertSame([$writable], $offered);
    }

    public function test_the_form_docks_the_record_in_the_chosen_chat_and_names_it(): void
    {
        $chatId = $this->dockChat();
        $record = $this->bookmarkRecord();
        $url = ReaderActionAddress::withoutRecord(CreateDockItemCommand::class, ['record' => $record]);
        $notice = __('chat.dock_item.created_notice', ['chat' => 'Talk']);

        $this->from('/tasks')
            ->post($url, ['inbox' => $chatId])
            ->assertRedirect('/tasks')
            ->assertInertiaFlash('notice', $notice);

        $this->assertDatabaseHas('chat_dock_items', [
            'inbox_id' => $chatId,
            'record' => $record,
        ]);
    }

    /**
     * The dock forms of the menu.
     *
     * @param  MenuData  $menu
     * @return list<CreationFormData>
     */
    private function dockFormsOf(MenuData $menu): array
    {
        return array_values(array_filter($menu->forms, self::isDockForm(...)));
    }

    /**
     * Whether the form is the dock's.
     */
    private static function isDockForm(CreationFormData $form): bool
    {
        return $form->dialog->key === DialogReferenceData::to(CreateDockItemCommand::class)->key;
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
