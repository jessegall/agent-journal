<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Models\Process;
use App\Mcp\JournalServer;
use Domain\Chat\Commands\MarkAndDockRecord\MarkAndDockRecordCommand;
use Domain\Chat\Commands\UpdateDockItem\UpdateDockItemCommand;
use Domain\Chat\Data\DockItemPinData;
use Domain\Chat\Data\UpdateDockItemData;
use Domain\Chat\Docking\ImmediateDockable;
use Domain\Chat\Http\Resolvers\ChatDockDataResolver;
use Domain\Chat\Mcp\Tools\CreateDockItemTool;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Inboxes\Commands\ChangeInboxAccess\ChangeInboxAccessCommand;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;
use Tests\Support\SwitchesPages;

#[TestSubject(ChatDockDataResolver::class)]
final class ChatDockDataResolverTest extends EngineTestCase
{
    use SeedsDockItems;
    use SwitchesPages;

    private const string RETIRED_TYPE = 'retired';

    public function test_cards_whose_type_has_no_card_now_take_no_space_and_do_not_show(): void
    {
        $chatId = $this->dockChat();
        $retiredRecords = [];

        foreach (range(1, 6) as $ignored) {
            $retiredRecords[] = self::RETIRED_TYPE.':'.Str::ulid();
        }

        $pinned = $this->pinnedCardsIn($chatId, $retiredRecords);

        $task = $this->dockBookmark($chatId);

        $this->get("/chats/{$chatId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('dock.items.0.key', $task->id)
            ->count('dock.items', 1));

        $this->assertSame(7, DockItem::query()->openIn($chatId)->count());

        $this->assertSame(
            $pinned,
            DB::table('chat_dock_items')->where('is_pinned', true)->whereNull('closed_at')->count(),
        );
    }

    public function test_every_docked_card_says_where_its_entry_stands_in_the_chat(): void
    {
        $chatId = $this->workingChat();
        $record = RecordReference::to(Process::class, $this->commandIn($chatId, 'call-1'));

        $this->dispatch(new MarkAndDockRecordCommand($chatId, new ImmediateDockable($record)));

        $place = ChatMark::query()->inInbox($chatId)->forRecord($record)->firstOrFail();

        $this->travel(1)->seconds();
        $item = $this->dockBookmark($chatId);
        $entry = ChatMark::query()->inInbox($chatId)->forRecord(RecordReference::fromText($item->record))->sole();

        $this->get("/chats/{$chatId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('dock.items.0.place.entryId', $place->id)
            ->where('dock.items.0.place.position', ChronologicalPosition::of($place)->toText())
            ->where('dock.items.1.place.entryId', $entry->id));
    }

    public function test_docking_an_old_open_card_again_brings_it_back_to_the_front_after_twenty_processes(): void
    {
        $chatId = $this->workingChat();
        $old = $this->dockBookmark($chatId);
        $pin = UpdateDockItemData::new($old->version, DockItemPinData::from(['isPinned' => true]));
        $pinned = $this->dispatch(new UpdateDockItemCommand($chatId, $old->id, $pin));

        $this->travel(30)->minutes();
        $this->seedFinishedProcesses($chatId);

        $this->get("/chats/{$chatId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('dock.items.0.key', $old->id)
            ->count('dock.items', 6));

        $this->travel(1)->seconds();
        JournalServer::tool(CreateDockItemTool::class, ['record' => $old->record])->assertHasNoErrors();

        $shown = $this->storedDockItem($old->id);

        $this->assertTrue($shown->closed_at->isEmpty());
        $this->assertTrue($shown->is_pinned);
        $this->assertGreaterThan($old->shownAt, $shown->shown_at);
        $this->assertSame($pinned->version + 1, $shown->version);

        $this->get("/chats/{$chatId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('dock', fn (AssertableInertia $dock) => $dock
                ->where('dock.items.5.key', $old->id)
                ->count('dock.items', 6)));
    }

    public function test_waiting_cards_stay_in_view_and_older_information_cards_open_in_place(): void
    {
        $chatId = $this->dockChat();
        $waiting = $this->dockQuestion($chatId);
        $records = array_map(fn (): string => $this->bookmarkRecord(), range(1, 7));

        $this->travel(1)->seconds();
        $this->pinnedCardsIn($chatId, $records);

        $response = $this->get("/chats/{$chatId}");

        $this->assertTrue($waiting->isWaiting);
        $this->assertContains($waiting->id, array_column($response->inertiaProps('dock.items'), 'key'));

        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->count('dock.items', 6)
            ->where('dock.overflowCount', 2)
            ->missing('dockOverflow')
            ->reloadOnly('dockOverflow', fn (AssertableInertia $overflow) => $overflow->count('dockOverflow', 2)));
    }

    /**
     * Adds the history of twenty finished processes, including five whose cards are still open.
     */
    #[WritesRecords('twenty finished processes and their dock cards take too long to create through commands')]
    private function seedFinishedProcesses(string $chatId): void
    {
        $processId = $this->commandIn($chatId, 'finished-template');
        $this->dispatch(new FinishProcessCommand($processId, FinishProcessData::new(0)));

        $template = Process::query()->findOrFail($processId)->getRawOriginal();
        $processes = [];
        $cards = [];

        foreach (range(1, 20) as $number) {
            $id = (string) Str::ulid();
            $record = RecordReference::to(Process::class, $id);
            $processes[] = [
                ...$template,
                'id' => $id,
                'number' => null,
                'tool_call_id' => (string) Str::ulid(),
            ];
            $cards[] = [
                'id' => (string) Str::ulid(),
                'inbox_id' => $chatId,
                'record' => $record->toText(),
                'is_pinned' => false,
                'is_waiting' => false,
                'shown_at' => now(),
                'closed_at' => $number <= 15 ? now() : null,
                'version' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        DB::table('processes')->insert($processes);
        DB::table('chat_dock_items')->insert($cards);
    }

    public function test_six_cards_all_show_beside_newer_ones_whose_record_is_gone(): void
    {
        $chatId = $this->dockChat();
        $tasks = array_map(fn (): string => $this->bookmarkRecord(), range(1, 6));

        $this->pinnedCardsIn($chatId, $tasks);
        $this->travel(1)->seconds();

        $goneCommand = RecordReference::to(Process::class, (string) Str::ulid());

        $this->pinnedCardsIn($chatId, [$goneCommand->toText()]);

        $this->get("/chats/{$chatId}")->assertInertia(fn (AssertableInertia $page) => $page->count('dock.items', 6));
    }

    public function test_closing_a_card_brings_the_dock_without_it_in_the_same_answer(): void
    {
        $chatId = $this->dockChat();
        $this->dockBookmark($chatId);

        $shown = $this->openWhole("/chats/{$chatId}");
        $close = $shown['props']['dock']['items'][0]['close'];
        $this->assertStringStartsWith('dock:', $close['removes'][0]);

        // The button is a request of its own, which knows nothing of what was raised before it.
        $this->app->forgetScopedInstances();

        $sent = $this->press($shown, $close['method'], $close['href'])->assertOk()->json('props');

        $this->assertSame([], $sent['dock']['items']);
    }

    public function test_a_user_who_only_reads_along_pins_and_closes_the_cards_too(): void
    {
        $viewer = $this->actor();
        $chatId = $this->inboxWith($viewer, $this->newActor())->id;

        $this->dockBookmark($chatId, 'Done: stock list');
        $this->dockBookmark($chatId);

        $this->get("/chats/{$chatId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->whereNot('dock.items.1.pin', null)
            ->whereNot('dock.items.0.close', null)
            ->whereNot('dock.closeFinished', null)
            ->has('dock.closeFinished.removes', 1));

        $this->dispatch(new ChangeInboxAccessCommand($chatId, $viewer->actorId(), InboxAccess::Read));

        $this->get("/chats/{$chatId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('dock.items.0.isFinished', true)
            ->whereNot('dock.items.1.pin', null)
            ->whereNot('dock.items.0.close', null)
            ->whereNot('dock.closeFinished', null));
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
