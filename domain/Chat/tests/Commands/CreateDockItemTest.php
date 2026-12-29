<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Commands\UndockItem\UndockItemCommand;
use Domain\Chat\Commands\UpdateDockItem\UpdateDockItemCommand;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Data\DockItemPinData;
use Domain\Chat\Data\UndockItemData;
use Domain\Chat\Data\UpdateDockItemData;
use Domain\Chat\Exceptions\DockItemRefused;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateDockItemCommand::class)]
final class CreateDockItemTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_docking_a_record_twice_keeps_one_card(): void
    {
        $inboxId = $this->dockChat();
        $record = $this->bookmarkRecord();
        $data = CreateDockItemData::new($record);

        $first = $this->dispatch(new CreateDockItemCommand($inboxId, $data));
        $second = $this->dispatch(new CreateDockItemCommand($inboxId, $data));

        $this->assertSame($first->id, $second->id);
        $this->assertSame(2, $second->version);
        $this->assertTrue($second->shownAt->greaterThan($first->shownAt));
        $this->assertDatabaseCount('chat_dock_items', 1);
    }

    public function test_a_seventh_card_closes_the_oldest_that_is_neither_pinned_nor_waiting(): void
    {
        $inboxId = $this->dockChat();
        $pinned = $this->dockBookmark($inboxId);
        $waiting = $this->dockQuestion($inboxId);
        $oldest = $this->dockBookmark($inboxId);

        $this->dispatch(
            new UpdateDockItemCommand(
                $inboxId,
                $pinned->id,
                UpdateDockItemData::new(1, DockItemPinData::from(['isPinned' => true])),
            ),
        );

        $this->travel(1)->seconds();

        foreach (range(1, 4) as $ignored) {
            $this->dockBookmark($inboxId);
        }

        $this->assertSame(6, DockItem::query()->openIn($inboxId)->count());
        $this->assertTrue($this->storedDockItem($oldest->id)->closed_at->isDefined());
        $this->assertTrue($this->storedDockItem($waiting->id)->closed_at->isEmpty());
    }

    public function test_a_seventh_card_is_refused_when_all_six_are_pinned(): void
    {
        $inboxId = $this->dockChat();

        foreach (range(1, 6) as $ignored) {
            $item = $this->dockBookmark($inboxId);

            $this->dispatch(
                new UpdateDockItemCommand(
                    $inboxId,
                    $item->id,
                    UpdateDockItemData::new(1, DockItemPinData::from(['isPinned' => true])),
                ),
            );
        }

        $this->assertThrows(fn () => $this->dockBookmark($inboxId), DockItemRefused::class);
    }

    public function test_a_closed_card_comes_back(): void
    {
        $inboxId = $this->dockChat();
        $item = $this->dockBookmark($inboxId);

        $this->dispatch(new UndockItemCommand($inboxId, $item->id, UndockItemData::new(1)));

        $this->dispatch(new CreateDockItemCommand($inboxId, CreateDockItemData::new($item->record)));

        $shown = $this->storedDockItem($item->id);

        $this->assertTrue($shown->closed_at->isEmpty());
        $this->assertSame(3, $shown->version);
    }

    public function test_a_question_docked_by_hand_waits_while_it_waits_for_its_answer(): void
    {
        $docked = $this->dockQuestion($this->dockChat());

        $this->assertTrue($this->storedDockItem($docked->id)->is_waiting);
    }

    public function test_a_list_where_the_record_belongs_is_refused_in_words(): void
    {
        $this->assertThrows(
            static fn () => CreateDockItemData::validateAndCreate(['record' => ['task:1']]),
            ValidationException::class,
        );
    }

    public function test_a_record_that_is_gone_is_refused(): void
    {
        $inboxId = $this->dockChat();

        $this->assertThrows(
            fn () => $this->dispatch(
                new CreateDockItemCommand($inboxId, CreateDockItemData::new('task:01JZZZZZZZZZZZZZZZZZZZZZZZ')),
            ),
            ValidationException::class,
        );
    }

    public function test_somebody_outside_the_chat_docks_a_card_too(): void
    {
        $inboxId = $this->dockChat();
        $data = CreateDockItemData::new($this->bookmarkRecord());

        $outsider = $this->newActor();
        $docked = $this->asActor($outsider, fn () => $this->dispatch(new CreateDockItemCommand($inboxId, $data)));

        $this->assertSame($data->record, $this->storedDockItem($docked->id)->record);
    }
}
