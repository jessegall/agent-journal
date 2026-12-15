<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\CloseUnpinnedDockItems\CloseUnpinnedDockItemsCommand;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Commands\DockRecord\DockRecordCommand;
use Domain\Chat\Commands\UpdateDockItem\UpdateDockItemCommand;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Data\UpdateDockItemData;
use Domain\Chat\Docking\DockableProcess;
use Domain\Chat\Jobs\CloseRecordDockLater;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

#[Tests(CloseUnpinnedDockItemsCommand::class)]
final class CloseUnpinnedDockItemsTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_pinned_card_stays_and_an_unpinned_one_closes(): void
    {
        $firstChatId = $this->dockChat();
        $secondChatId = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Second']), [$this->current()->actor()])->id;
        $record = $this->taskRecord();
        $data = CreateDockItemData::from(['record' => $record]);
        $pinned = $this->dispatch(new CreateDockItemCommand($firstChatId, $data));

        $this->dispatch(new CreateDockItemCommand($secondChatId, $data));
        $this->dispatch(new UpdateDockItemCommand($firstChatId, $pinned->id, UpdateDockItemData::from([
            'version' => 1,
            'isPinned' => true,
        ])));
        $this->dispatch(new CloseUnpinnedDockItemsCommand($record));

        $this->assertSame(1, DockItem::query()->openIn($firstChatId)->count());
        $this->assertSame(0, DockItem::query()->openIn($secondChatId)->count());
    }

    public function test_a_command_that_ended_well_has_its_cards_closed_five_seconds_later(): void
    {
        Queue::fake();

        $chatId = $this->dockChat();
        $processId = $this->commandIn($chatId, 'call-1');

        DB::table('processes')->where('id', $processId)->update(['name' => 'server']);

        $this->dispatch(new DockRecordCommand($chatId, new DockableProcess($processId)));

        $this->dispatch(new FinishProcessCommand($processId, FinishProcessData::from([
            'output' => '',
            'exitCode' => 0,
        ])));

        Queue::assertPushed(CloseRecordDockLater::class, static fn (CloseRecordDockLater $job): bool => $job->delay === DockableProcess::SECONDS);
    }

    public function test_a_command_that_failed_keeps_its_cards(): void
    {
        Queue::fake();

        $chatId = $this->dockChat();
        $processId = $this->commandIn($chatId, 'call-2');

        $this->dispatch(new DockRecordCommand($chatId, new DockableProcess($processId)));

        $this->dispatch(new FinishProcessCommand($processId, FinishProcessData::from([
            'output' => '',
            'exitCode' => 2,
        ])));

        Queue::assertNotPushed(CloseRecordDockLater::class);
    }
}
