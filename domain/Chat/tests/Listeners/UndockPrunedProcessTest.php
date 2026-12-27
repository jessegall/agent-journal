<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Records\RecordReference;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Models\Process;
use Domain\Chat\Commands\DockIfRoom\DockIfRoomCommand;
use Domain\Chat\Commands\MarkAndDockRecord\MarkAndDockRecordCommand;
use Domain\Chat\Commands\UpdateDockItem\UpdateDockItemCommand;
use Domain\Chat\Data\DockItemPinData;
use Domain\Chat\Data\UpdateDockItemData;
use Domain\Chat\Docking\ImmediateDockable;
use Domain\Chat\Listeners\UndockPrunedProcess;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;
use Tests\Support\PrunesRecords;

#[ListenerTest(UndockPrunedProcess::class)]
final class UndockPrunedProcessTest extends EngineTestCase
{
    use PrunesRecords;
    use SeedsDockItems;

    public function test_a_pruned_command_leaves_no_open_card_also_when_it_was_pinned(): void
    {
        Queue::fake();

        $chatId = $this->workingChat();
        $prunedId = $this->endedCommandShownIn($chatId, 'call-1');
        $keptId = $this->endedCommandShownIn($chatId, 'call-2');

        $card = DockItem::query()->openOfRecord(self::referenceOf($prunedId))->sole();
        $pinned = UpdateDockItemData::new($card->version, new DockItemPinData(true));

        $this->dispatch(new UpdateDockItemCommand($chatId, $card->id, $pinned));

        $this->pruneKeeping(Process::KEPT, 1);

        $openRecords = DockItem::query()->openIn($chatId)->pluck('record')->all();

        $this->assertSame([self::referenceOf($keptId)->toText()], $openRecords);
    }

    public function test_the_line_of_a_pruned_command_stays_in_the_chat_and_says_it_is_no_longer_kept(): void
    {
        Queue::fake();

        $chatId = $this->workingChat();

        $this->endedCommandShownIn($chatId, 'call-1');
        $this->endedCommandShownIn($chatId, 'call-2');

        $this->pruneKeeping(Process::KEPT, 1);

        $goneText = __('chat.mark.process_gone');

        $this->get("/chats/{$chatId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.items', static fn (Collection $entries): bool => $entries->contains('text', $goneText)));
    }

    /**
     * A command of the chat that shows there as a card, docked too, and ended a second after the one before it.
     */
    private function endedCommandShownIn(string $chatId, string $toolCallId): string
    {
        $processId = $this->commandIn($chatId, $toolCallId);

        $dockable = new ImmediateDockable(self::referenceOf($processId));

        $this->travel(1)->seconds();
        $this->dispatch(new MarkAndDockRecordCommand($chatId, $dockable));
        $this->dispatch(new DockIfRoomCommand($chatId, $dockable));
        $this->dispatch(new FinishProcessCommand($processId, FinishProcessData::new(0)));

        return $processId;
    }

    /**
     * The reference of the process.
     */
    private static function referenceOf(string $processId): RecordReference
    {
        return RecordReference::to(Process::class, $processId);
    }
}
