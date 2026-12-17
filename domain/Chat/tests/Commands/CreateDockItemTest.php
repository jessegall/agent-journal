<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Commands\UndockItem\UndockItemCommand;
use Domain\Chat\Commands\UpdateDockItem\UpdateDockItemCommand;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Data\UndockItemData;
use Domain\Chat\Data\UpdateDockItemData;
use Domain\Chat\Enums\DockItemCloser;
use Domain\Chat\Exceptions\DockItemRefused;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsChatQuestions;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Questions\Models\Question;
use Illuminate\Validation\ValidationException;

#[CommandTest(CreateDockItemCommand::class)]
final class CreateDockItemTest extends EngineTestCase
{
    use SeedsChatQuestions;
    use SeedsDockItems;

    public function test_docking_a_record_twice_keeps_one_card(): void
    {
        $inboxId = $this->dockChat();
        $record = $this->taskRecord();
        $data = CreateDockItemData::from(['record' => $record]);

        $first = $this->dispatch(new CreateDockItemCommand($inboxId, $data));
        $second = $this->dispatch(new CreateDockItemCommand($inboxId, $data));

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, $second->version);
        $this->assertDatabaseCount('chat_dock_items', 1);
    }

    public function test_a_seventh_card_closes_the_oldest_that_is_neither_pinned_nor_waiting(): void
    {
        $inboxId = $this->workingChat();
        $pinned = $this->dockTask($inboxId);
        $waiting = $this->dockQuestion($inboxId);
        $oldest = $this->dockTask($inboxId);

        $this->dispatch(new UpdateDockItemCommand($inboxId, $pinned->id, UpdateDockItemData::from([
            'version' => 1,
            'state' => [
                'isPinned' => true,
            ],
        ])));

        $this->travel(1)->seconds();

        foreach (range(1, 4) as $ignored) {
            $this->dockTask($inboxId);
        }

        $this->assertSame(6, DockItem::query()->openIn($inboxId)->count());
        $this->assertTrue($this->storedDockItem($oldest->id)->closed_at->isDefined());
        $this->assertTrue($this->storedDockItem($waiting->id)->closed_at->isEmpty());
    }

    public function test_a_seventh_card_is_refused_when_all_six_are_pinned(): void
    {
        $inboxId = $this->dockChat();

        foreach (range(1, 6) as $ignored) {
            $item = $this->dockTask($inboxId);

            $this->dispatch(new UpdateDockItemCommand($inboxId, $item->id, UpdateDockItemData::from([
                'version' => 1,
                'state' => [
                    'isPinned' => true,
                ],
            ])));
        }

        $this->assertThrows(fn () => $this->dockTask($inboxId), DockItemRefused::class);
    }

    public function test_a_closed_card_comes_back(): void
    {
        $inboxId = $this->dockChat();
        $item = $this->dockTask($inboxId);

        $this->dispatch(new UndockItemCommand($inboxId, $item->id, UndockItemData::from([
            'version' => 1,
            'closer' => DockItemCloser::User,
        ])));

        $this->dispatch(new CreateDockItemCommand($inboxId, CreateDockItemData::from(['record' => $item->record])));

        $shown = $this->storedDockItem($item->id);

        $this->assertTrue($shown->closed_at->isEmpty());
        $this->assertSame(3, $shown->version);
    }

    public function test_a_question_docked_by_hand_waits_while_it_waits_for_its_answer(): void
    {
        $actor = $this->actor();
        $chat = $this->chatOf($actor);
        $question = $this->question();
        $record = RecordReference::to(Question::class, $question->id)->toText();

        $docked = $this->dispatch(new CreateDockItemCommand($chat->id, CreateDockItemData::from(['record' => $record])));

        $this->assertTrue($this->storedDockItem($docked->id)->is_waiting);
    }

    public function test_a_record_that_is_gone_is_refused(): void
    {
        $inboxId = $this->dockChat();
        $data = CreateDockItemData::from(['record' => 'task:01JZZZZZZZZZZZZZZZZZZZZZZZ']);

        $this->assertThrows(fn () => $this->dispatch(new CreateDockItemCommand($inboxId, $data)), ValidationException::class);
    }

    public function test_somebody_outside_the_chat_docks_a_card_too(): void
    {
        $inboxId = $this->dockChat();
        $data = CreateDockItemData::from(['record' => $this->taskRecord()]);

        $outsider = $this->newActor();
        $docked = $this->asActor($outsider, fn () => $this->dispatch(new CreateDockItemCommand($inboxId, $data)));

        $this->assertSame($data->record, $this->storedDockItem($docked->id)->record);
    }
}
