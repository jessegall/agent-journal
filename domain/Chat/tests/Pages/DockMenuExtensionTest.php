<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Records\RecordReference;
use App\Engine\Shell\Models\Process;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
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
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;

#[Tests(DockMenuExtension::class)]
final class DockMenuExtensionTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_task_offers_dock_in_chat_with_the_viewers_chats(): void
    {
        $firstChatId = $this->dockChat();

        $secondChatId = $this->domain(InboxesApi::class)
            ->create(label: 'Second', members: [$this->current()->actor()])
            ->id;

        $record = $this->taskRecord();

        $form = $this->dockFormsOf($this->menuOf($record))[0];
        $chats = array_column($form->fields[0]->options, 'value');

        $this->assertEqualsCanonicalizing([$firstChatId, $secondChatId], $chats);
    }

    public function test_a_command_offers_no_dock_in_chat_as_it_belongs_to_its_chat(): void
    {
        $processId = $this->commandIn($this->workingChat(), 'toolu_1');
        $record = RecordReference::to(Process::class, $processId)->toText();

        $this->assertSame([], $this->dockFormsOf($this->menuOf($record)));
    }

    public function test_a_memory_offers_no_dock_in_chat(): void
    {
        $this->dockChat();

        $memory = $this->dispatch(new CreateMemoryCommand(CreateMemoryData::new(text: 'Use tabs', weight: 5)));

        $this->assertSame([], $this->dockFormsOf($this->menuOf("memory:{$memory->id}")));
    }

    public function test_without_chats_dock_in_chat_is_greyed_out(): void
    {
        $this->actor();

        $menu = $this->menuOf($this->taskRecord());
        $items = array_merge(...array_column($menu->toArray()['groups'], 'items'));

        $dock = array_values(
            array_filter(
                $items,
                static fn (array $item): bool => $item['key'] === DialogReferenceData::to(
                    CreateDockItemCommand::class,
                )->key,
            ),
        );

        $this->assertSame([], $this->dockFormsOf($menu));
        $this->assertSame(__('chat.dock_form.no_chats'), $dock[0]['disabledReason']);
    }

    public function test_the_form_docks_the_record_in_the_chosen_chat_and_names_it(): void
    {
        $chatId = $this->dockChat();
        $record = $this->taskRecord();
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
