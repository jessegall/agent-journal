<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Models\Process;
use Domain\Chat\Commands\ShowRecord\ShowRecordCommand;
use Domain\Chat\Docking\ImmediateDockable;
use Domain\Chat\Http\Resolvers\ChatDockDataResolver;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Models\Memory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\Tests;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[Tests(ChatDockDataResolver::class)]
final class ChatDockDataResolverTest extends EngineTestCase
{
    use SeedsDockItems;

    /**
     * The retired type.
     */
    private const string RETIRED_TYPE = 'retired';

    public function test_cards_whose_type_has_no_card_now_take_no_space_and_do_not_show(): void
    {
        $chatId = $this->dockChat();
        $retiredRecords = [];

        foreach (range(1, 6) as $ignored) {
            $retiredRecords[] = self::RETIRED_TYPE.':'.Str::ulid();
        }

        $pinned = $this->pinnedCardsIn($chatId, $retiredRecords);

        $task = $this->dockTask($chatId);

        $this->get("/chats/{$chatId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('dock.items.0.key', $task->id)
            ->count('dock.items', 1));

        $this->assertSame(7, DockItem::query()->openIn($chatId)->count());

        $this->assertSame(
            $pinned,
            DB::table('chat_dock_items')->where('is_pinned', true)->whereNull('closed_at')->count(),
        );
    }

    public function test_when_the_domain_is_back_its_cards_show_again_the_newest_six(): void
    {
        $chatId = $this->dockChat();
        $records = [];

        foreach (range(1, 6) as $ignored) {
            $memory = $this->dispatch(
                new CreateMemoryCommand(CreateMemoryData::new(text: 'Run the tests.', weight: 5)),
            );

            $records[] = RecordReference::to(Memory::class, $memory->id)->toText();
        }

        $this->pinnedCardsIn($chatId, $records);

        $this->travel(1)->seconds();

        $taskRecord = $this->taskRecord();

        $this->pinnedCardsIn($chatId, [$taskRecord]);

        $this->get("/chats/{$chatId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->count('dock.items', 6)
            ->where(
                'dock.items.5.card.href',
                static fn (string $href): bool => str_starts_with($href, url("/chats/{$chatId}/tasks/")),
            ));
    }

    public function test_a_docked_command_says_where_its_card_stands_in_the_chat_and_another_card_does_not(): void
    {
        $chatId = $this->workingChat();
        $record = RecordReference::to(Process::class, $this->commandIn($chatId, 'call-1'));

        $this->dispatch(new ShowRecordCommand($chatId, new ImmediateDockable($record)));

        $place = ChatMark::query()->inInbox($chatId)->forRecord($record)->firstOrFail();

        $this->travel(1)->seconds();
        $this->dockTask($chatId);

        $this->get("/chats/{$chatId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('dock.items.0.place.entryId', $place->id)
            ->where('dock.items.0.place.position', ChronologicalPosition::of($place)->toText())
            ->missing('dock.items.1.place'));
    }

    public function test_six_cards_all_show_beside_newer_ones_whose_record_is_gone(): void
    {
        $chatId = $this->dockChat();
        $tasks = array_map(fn (): string => $this->taskRecord(), range(1, 6));

        $this->pinnedCardsIn($chatId, $tasks);
        $this->travel(1)->seconds();

        $goneCommand = RecordReference::to(Process::class, (string) Str::ulid());

        $this->pinnedCardsIn($chatId, [$goneCommand->toText()]);

        $this->get("/chats/{$chatId}")->assertInertia(fn (AssertableInertia $page) => $page->count('dock.items', 6));
    }

    /**
     * Pinned cards of the records in the chat, as they were stored while their domain was on, by their count.
     *
     * @param  string  $chatId
     * @param  list<string>  $records
     * @return int
     */
    #[WritesRecords('cards stored while their domain was on, which no command docks once it is off')]
    private function pinnedCardsIn(string $chatId, array $records): int
    {
        foreach ($records as $record) {
            DB::table('chat_dock_items')->insert([
                'id' => (string) Str::ulid(),
                'inbox_id' => $chatId,
                'record' => $record,
                'is_pinned' => true,
                'is_waiting' => false,
                'shown_at' => now(),
                'version' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return count($records);
    }
}
