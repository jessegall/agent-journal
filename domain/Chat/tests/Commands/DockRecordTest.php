<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Models\Process;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Commands\DockRecord\DockRecordCommand;
use Domain\Chat\Commands\UndockItem\UndockItemCommand;
use Domain\Chat\Commands\UpdateDockItem\UpdateDockItemCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Data\DockItemPinData;
use Domain\Chat\Data\UndockItemData;
use Domain\Chat\Data\UpdateDockItemData;
use Domain\Chat\Docking\Concerns\DocksAtOnce;
use Domain\Chat\Docking\Contracts\Dockable;
use Domain\Chat\Docking\DockableProcess;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Enums\DockItemCloser;
use Domain\Chat\Jobs\DockRecordWhenReady;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Resources\DockItemResource;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Override;

#[CommandTest(DockRecordCommand::class)]
final class DockRecordTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_an_offered_record_is_docked_in_the_chat(): void
    {
        $chatId = $this->dockChat();

        $this->offer($chatId, $this->taskRecord());

        $this->assertSame(1, DockItem::query()->openIn($chatId)->count());
    }

    public function test_a_card_closed_before_is_not_offered_again(): void
    {
        $inboxId = $this->dockChat();
        $item = $this->dockTask($inboxId);

        $this->dispatch(new UndockItemCommand($inboxId, $item->id, UndockItemData::new(DockItemCloser::User, 1)));

        $this->offer($inboxId, $item->record);

        $this->assertSame(0, DockItem::query()->openIn($inboxId)->count());
    }

    public function test_an_offer_on_a_dock_of_six_pinned_cards_changes_nothing_and_succeeds(): void
    {
        $inboxId = $this->dockChat();

        foreach (range(1, 6) as $ignored) {
            $item = $this->dockTask($inboxId);

            $this->dispatch(
                new UpdateDockItemCommand(
                    $inboxId,
                    $item->id,
                    UpdateDockItemData::new(1, DockItemPinData::from(['isPinned' => true])),
                ),
            );
        }

        $this->offer($inboxId, $this->taskRecord());

        $this->assertSame(6, DockItem::query()->openIn($inboxId)->count());
        $this->assertDatabaseCount('chat_dock_items', 6);
    }

    public function test_an_offer_on_a_full_dock_closes_the_oldest_card_and_reads_the_open_cards_once(): void
    {
        $inboxId = $this->dockChat();
        $items = array_map(fn (): DockItemResource => $this->dockTask($inboxId), range(1, 6));
        $record = $this->taskRecord();

        DB::enableQueryLog();

        $this->offer($inboxId, $record);

        $reads = array_filter(
            array_column(DB::getQueryLog(), 'query'),
            static fn (string $query): bool => str_starts_with($query, 'select * from "chat_dock_items"'),
        );

        $this->assertCount(1, $reads);
        $this->assertSame(6, DockItem::query()->openIn($inboxId)->count());
        $this->assertTrue(DockItem::query()->findOrFail($items[0]->id)->closed_at->isDefined());
    }

    public function test_a_named_background_command_is_docked_at_once(): void
    {
        Queue::fake();

        $inboxId = $this->dockChat();
        $processId = $this->commandIn($inboxId, 'call-1');

        $this->nameProcessServer($processId);

        $this->dispatch(new DockRecordCommand($inboxId, new DockableProcess($processId)));

        $this->assertSame(1, DockItem::query()->openIn($inboxId)->count());
    }

    public function test_a_command_still_running_after_five_seconds_is_docked(): void
    {
        Queue::fake();

        $chatId = $this->workingChat();

        $this->commandIn($chatId, 'call-2');
        $this->travel(DockableProcess::SECONDS)->seconds();
        $this->runQueuedDocks();

        $this->assertSame(1, DockItem::query()->openIn($chatId)->count());
    }

    public function test_a_command_that_ended_after_four_seconds_is_not_docked(): void
    {
        Queue::fake();

        $this->freezeTime();

        $chatId = $this->workingChat();
        $processId = $this->commandIn($chatId, 'call-3');

        $this->travel(4)->seconds();

        $this->dispatch(new FinishProcessCommand($processId, FinishProcessData::new(0)));

        $this->travel(1)->seconds();
        $this->runQueuedDocks();

        $this->assertSame(0, DockItem::query()->openIn($chatId)->count());
    }

    public function test_a_command_is_not_docked_in_a_chat_its_run_did_not_work_in_even_where_its_tool_call_is_marked(): void
    {
        Queue::fake();

        $processId = $this->commandIn($this->dockChat(), 'call-4');
        $process = Process::query()->findOrFail($processId);
        $inboxId = $this->dockChat();

        $data = CreateChatMarkData::new(ChatMarkType::Using, 'Bash');

        $this->dispatch(
            new CreateChatMarkCommand($inboxId, $data, new Some($process->run_id), new Some($process->tool_call_id)),
        );

        $this->nameProcessServer($processId);

        $this->dispatch(new DockRecordCommand($inboxId, new DockableProcess($processId)));

        $this->assertSame(0, DockItem::query()->openIn($inboxId)->count());
    }

    /**
     * Runs the queued offers of commands to the dock, which the queue holds for five seconds.
     */
    private function runQueuedDocks(): void
    {
        $jobs = Queue::pushed(DockRecordWhenReady::class);

        $this->assertNotEmpty($jobs);

        foreach ($jobs as $job) {
            $this->assertSame(DockableProcess::SECONDS, $job->delay);

            $this->app->call($job->handle(...));
        }
    }

    /**
     * Docks the record in the chat.
     */
    private function offer(string $chatId, string $record): void
    {
        $dockable = new readonly class(RecordReference::fromText($record)) implements Dockable
        {
            use DocksAtOnce;

            public function __construct(private RecordReference $record) {}

            #[Override]
            public function record(): RecordReference
            {
                return $this->record;
            }

            #[Override]
            public function isWaiting(): bool
            {
                return false;
            }
        };

        $this->dispatch(new DockRecordCommand($chatId, $dockable));
    }
}
