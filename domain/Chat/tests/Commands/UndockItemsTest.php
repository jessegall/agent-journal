<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Records\RecordReference;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Models\Process;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Commands\DockRecord\DockRecordCommand;
use Domain\Chat\Commands\UndockItems\UndockItemsCommand;
use Domain\Chat\Commands\UpdateDockItem\UpdateDockItemCommand;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Data\DockItemPinData;
use Domain\Chat\Data\UndockItemsData;
use Domain\Chat\Data\UpdateDockItemData;
use Domain\Chat\Docking\ImmediateDockable;
use Domain\Chat\Jobs\CloseRecordDockLater;
use Domain\Chat\Listeners\ExpireEndedProcessDock;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(UndockItemsCommand::class)]
final class UndockItemsTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_the_card_of_a_record_closes_in_two_chats_also_when_pinned(): void
    {
        $firstInboxId = $this->dockChat();

        $secondInboxId = $this->domain(InboxesApi::class)
            ->create(label: 'Second', members: [$this->current()->actor()])
            ->id;

        $record = $this->taskRecord();
        $data = CreateDockItemData::new($record);
        $pinned = $this->dispatch(new CreateDockItemCommand($firstInboxId, $data));

        $this->dispatch(new CreateDockItemCommand($secondInboxId, $data));

        $this->dispatch(
            new UpdateDockItemCommand(
                $firstInboxId,
                $pinned->id,
                UpdateDockItemData::new(1, DockItemPinData::from(['isPinned' => true])),
            ),
        );

        $this->dispatch(new UndockItemsCommand($record, UndockItemsData::now()));

        $this->assertSame(0, DockItem::query()->openIn($firstInboxId)->count());
        $this->assertSame(0, DockItem::query()->openIn($secondInboxId)->count());
    }

    public function test_a_late_close_leaves_a_pinned_card_and_one_that_changed(): void
    {
        $firstInboxId = $this->dockChat();

        $secondInboxId = $this->domain(InboxesApi::class)
            ->create(label: 'Second', members: [$this->current()->actor()])
            ->id;

        $thirdInboxId = $this->domain(InboxesApi::class)
            ->create(label: 'Third', members: [$this->current()->actor()])
            ->id;

        $record = $this->taskRecord();
        $data = CreateDockItemData::new($record);
        $pinned = $this->dispatch(new CreateDockItemCommand($firstInboxId, $data));
        $unpinned = $this->dispatch(new CreateDockItemCommand($secondInboxId, $data));
        $changed = $this->dispatch(new CreateDockItemCommand($thirdInboxId, $data));
        $versions = DockItem::query()->openOfRecord(RecordReference::fromText($record))->pluck('version', 'id')->all();

        $this->dispatch(
            new UpdateDockItemCommand(
                $firstInboxId,
                $pinned->id,
                UpdateDockItemData::new(1, DockItemPinData::from(['isPinned' => true])),
            ),
        );

        $this->dispatch(
            new UpdateDockItemCommand(
                $thirdInboxId,
                $changed->id,
                UpdateDockItemData::new(1, DockItemPinData::from(['isPinned' => false])),
            ),
        );

        $this->app->call([new CloseRecordDockLater($record, $versions, 5), 'handle']);

        $this->assertSame(1, DockItem::query()->openIn($firstInboxId)->count());
        $this->assertSame(0, DockItem::query()->openIn($secondInboxId)->count());
        $this->assertSame(1, DockItem::query()->openIn($thirdInboxId)->count());
        $this->assertNotSame('', $unpinned->id);
    }

    public function test_a_command_that_ended_well_has_its_cards_closed_five_seconds_later(): void
    {
        Queue::fake();

        $inboxId = $this->dockChat();
        $processId = $this->commandIn($inboxId, 'call-1');

        $dockable = new ImmediateDockable(RecordReference::to(Process::class, $processId));

        $this->dispatch(new DockRecordCommand($inboxId, $dockable));

        $this->dispatch(new FinishProcessCommand($processId, FinishProcessData::new(0)));

        Queue::assertPushed(
            CloseRecordDockLater::class,
            static fn (CloseRecordDockLater $job): bool => $job->delay === ExpireEndedProcessDock::SECONDS,
        );
    }

    public function test_a_command_that_failed_keeps_its_cards(): void
    {
        Queue::fake();

        $inboxId = $this->dockChat();
        $processId = $this->commandIn($inboxId, 'call-2');

        $dockable = new ImmediateDockable(RecordReference::to(Process::class, $processId));

        $this->dispatch(new DockRecordCommand($inboxId, $dockable));

        $this->dispatch(new FinishProcessCommand($processId, FinishProcessData::new(2)));

        Queue::assertNotPushed(CloseRecordDockLater::class);
    }
}
