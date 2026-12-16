<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Records\RecordReference;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Commands\DockRecord\DockRecordCommand;
use Domain\Chat\Commands\UndockItems\UndockItemsCommand;
use Domain\Chat\Commands\UpdateDockItem\UpdateDockItemCommand;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Data\UndockItemsData;
use Domain\Chat\Data\UpdateDockItemData;
use Domain\Chat\Docking\DockableProcess;
use Domain\Chat\Jobs\CloseRecordDockLater;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Support\Facades\Queue;

#[CommandTest(UndockItemsCommand::class)]
final class UndockItemsTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_the_card_of_a_record_closes_in_two_chats_also_when_pinned(): void
    {
        $firstInboxId = $this->dockChat();
        $secondInboxId = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Second']), [$this->current()->actor()])->id;
        $record = $this->taskRecord();
        $data = CreateDockItemData::from(['record' => $record]);
        $pinned = $this->dispatch(new CreateDockItemCommand($firstInboxId, $data));

        $this->dispatch(new CreateDockItemCommand($secondInboxId, $data));

        $this->dispatch(new UpdateDockItemCommand($firstInboxId, $pinned->id, UpdateDockItemData::from([
            'version' => 1,
            'state' => [
                'isPinned' => true,
            ],
        ])));

        $this->dispatch(new UndockItemsCommand($record, UndockItemsData::now()));

        $this->assertSame(0, DockItem::query()->openIn($firstInboxId)->count());
        $this->assertSame(0, DockItem::query()->openIn($secondInboxId)->count());
    }

    public function test_a_late_close_leaves_a_pinned_card_and_one_that_changed(): void
    {
        $firstInboxId = $this->dockChat();
        $secondInboxId = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Second']), [$this->current()->actor()])->id;
        $thirdInboxId = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Third']), [$this->current()->actor()])->id;
        $record = $this->taskRecord();
        $data = CreateDockItemData::from(['record' => $record]);
        $pinned = $this->dispatch(new CreateDockItemCommand($firstInboxId, $data));
        $unpinned = $this->dispatch(new CreateDockItemCommand($secondInboxId, $data));
        $changed = $this->dispatch(new CreateDockItemCommand($thirdInboxId, $data));
        $versions = DockItem::query()->openOfRecord(RecordReference::fromText($record))->pluck('version', 'id')->all();

        $this->dispatch(new UpdateDockItemCommand($firstInboxId, $pinned->id, UpdateDockItemData::from([
            'version' => 1,
            'state' => [
                'isPinned' => true,
            ],
        ])));

        $this->dispatch(new UpdateDockItemCommand($thirdInboxId, $changed->id, UpdateDockItemData::from([
            'version' => 1,
            'state' => [
                'isPinned' => false,
            ],
        ])));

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

        $this->nameProcessServer($processId);

        $this->dispatch(new DockRecordCommand($inboxId, new DockableProcess($processId)));

        $this->dispatch(new FinishProcessCommand($processId, FinishProcessData::from([
            'output' => '',
            'exitCode' => 0,
        ])));

        Queue::assertPushed(CloseRecordDockLater::class, static fn (CloseRecordDockLater $job): bool => $job->delay === DockableProcess::SECONDS);
    }

    public function test_a_command_that_failed_keeps_its_cards(): void
    {
        Queue::fake();

        $inboxId = $this->dockChat();
        $processId = $this->commandIn($inboxId, 'call-2');

        $this->dispatch(new DockRecordCommand($inboxId, new DockableProcess($processId)));

        $this->dispatch(new FinishProcessCommand($processId, FinishProcessData::from([
            'output' => '',
            'exitCode' => 2,
        ])));

        Queue::assertNotPushed(CloseRecordDockLater::class);
    }
}
