<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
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

    public function test_a_task_offers_dock_in_chat_with_the_viewers_chats(): void
    {
        $firstChatId = $this->dockChat();

        $secondChatId = $this->openInbox('Second', [$this->current()->actor()])
            ->id;

        $record = $this->taskRecord();

        $form = $this->dockFormsOf($this->menuOf($record))[0];
        $chats = array_column($form->fields[0]->options, 'value');

        $this->assertEqualsCanonicalizing([$firstChatId, $secondChatId], $chats);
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
