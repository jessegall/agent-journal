<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Pages;

use App\Engine\Records\RecordReference;
use App\Http\Live\RecordsChanged;
use App\Http\Screens\Attributes\ChildScreen;
use Domain\Chat\Contracts\ChatApi;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Http\Pages\ChatTaskPage;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\Fluent\AssertableJson;
use Inertia\Support\Header;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\OpensRecordMenus;

#[TestSubject(ChatTaskPage::class)]
final class ChatTaskPageTest extends EngineTestCase
{
    use OpensRecordMenus;
    use RecordsNativeChildren;
    use SeedsInbox;
    use SeedsToolCalls;

    private const array PARTS = [
        'newestEntries',
        'dock',
        'record',
        'layout',
        'cardBadges',
        'agentBar',
        'agentMessageStates',
        'childStates',
        'agentText',
        'agentMenu',
    ];

    #[DataProvider('partGroups')]
    public function test_partial_reload_cost_with_five_working_children(string $part): void
    {
        $host = $this->hostOn('claude');
        $viewer = $this->actor();
        $chat = $this->openInbox('Open chat', [$viewer, $host]);
        $other = $this->openInbox('Other chat', [$viewer, $host]);
        $run = $this->startChatRun($host, $chat->id);

        foreach (range(1, 5) as $number) {
            $this->play($run, 'claude', 'subagent start', "child-{$number}");
        }

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Socket', brief: 'It drops.')));

        $this->domain(ChatApi::class)->dockRecord($chat->id, RecordReference::to(Task::class, $task->id));

        $uri = route('chats.tasks.show', [
            'inbox' => $chat->id,
            'record' => $task->id,
        ]);

        $page = $this->get($uri)->assertOk()->viewData('page');

        Event::fake([RecordsChanged::class]);

        $this->startChatRun($host, $other->id, 'other-chat-run');

        $events = Event::dispatched(RecordsChanged::class)->map(static fn (array $sent): string => '.'.$sent[0]->group);
        $runEvents = $events->filter(static fn (string $event): bool => str_starts_with($event, '.DriverRun'));
        $affected = [];

        foreach ($page['liveProps'] as $name => $prop) {
            if ($runEvents->intersect(array_merge(...array_column($prop['listeners'], 'events')))->isNotEmpty()) {
                $affected[] = $name;
            }
        }

        $only = $part === 'all' ? implode(',', self::PARTS) : $part;
        $measurements = [$part => $this->measure($uri, $only, $page['version'])];

        // The tab of the other chat gets how its agent stands in a broadcast of its own, so nothing is read again.
        $this->assertSame([], $affected);

        if ($part === 'newestEntries') {
            $this->assertLessThanOrEqual(37, $measurements[$part]['queries']);
        }

        if (getenv('JOURNAL_MEASURE_CHAT_RELOADS') === '1') {
            $report = json_encode([
                'unrelatedRunProps' => $affected,
                'parts' => $measurements,
            ], JSON_THROW_ON_ERROR);

            fwrite(STDOUT, $report."\n");
        }
    }

    /**
     * Each part uses a fresh chat and its own ordinary test limit.
     *
     * @return iterable<string, array{string}>
     */
    public static function partGroups(): iterable
    {
        foreach ([...self::PARTS, 'all'] as $part) {
            yield $part => [$part];
        }
    }

    /**
     * The query count and median wall time over three reads of the same partial response.
     *
     * @param  string  $uri
     * @param  string  $only
     * @param  string|null  $version
     * @return array{queries: int, ms: float, duplicateQueries: array<string, int>}
     */
    private function measure(string $uri, string $only, string|null $version): array
    {
        $times = [];
        $log = [];

        foreach (range(1, 3) as $sample) {
            DB::flushQueryLog();

            DB::enableQueryLog();

            $start = hrtime(true);

            try {
                $this->get($uri, [
                    Header::INERTIA => 'true',
                    Header::VERSION => (string) $version,
                    Header::PARTIAL_COMPONENT => 'chat/Chat',
                    Header::PARTIAL_ONLY => $only,
                ])->assertOk();

                $times[] = (hrtime(true) - $start) / 1e6;

                $log = DB::getQueryLog();
            } finally {
                DB::disableQueryLog();
            }
        }

        sort($times);

        $duplicates = array_count_values(array_map(self::queryKey(...), $log));
        $duplicates = array_filter($duplicates, static fn (int $times): bool => $times > 1);

        return [
            'queries' => count($log),
            'ms' => round($times[1], 2),
            'duplicateQueries' => $duplicates,
        ];
    }

    /**
     * Identifies identical SQL and bindings without including the binding values in the report.
     *
     * @param  array{query: string, bindings: array<array-key, mixed>, time: float}  $entry
     * @return string
     */
    private static function queryKey(array $entry): string
    {
        $bindings = hash('sha256', serialize($entry['bindings']));

        return substr($bindings, 0, 8).' '.$entry['query'];
    }

    public function test_the_docked_task_reads_in_the_panel_under_its_tab(): void
    {
        [$chatId, $recordId] = $this->dockedChat();

        $uri = route('chats.tasks.show', [
            'inbox' => $chatId,
            'record' => $recordId,
        ]);

        $this->get($uri)
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('panel.openKey', ChildScreen::of(ChatTaskPage::class)->key)
                ->where('panel.backHref', route('chats.tasks', ['inbox' => $chatId]))
                ->where('panel.recordHref', $uri)
                ->has('record.title')
                ->has('record.state')
                ->where('record.contextMenu.mark', $this->opensMenu(
                    static fn (AssertableJson $menu): AssertableJson => $menu
                        ->has('groups.0.items')
                ))
                ->has('timeline.entries', 0));
    }

    public function test_the_list_of_tasks_has_no_way_back(): void
    {
        [$chatId] = $this->dockedChat();

        $this->get(route('chats.tasks', ['inbox' => $chatId]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->missing('panel.backHref')
                ->missing('panel.recordHref'));
    }

    public function test_a_task_that_does_not_exist_opens_the_chat_alone(): void
    {
        [$chatId] = $this->dockedChat();

        $this->withExceptionHandling()
            ->get(route('chats.tasks.show', [
                'inbox' => $chatId,
                'record' => $chatId,
            ]))
            ->assertRedirect(route('chats.show', $chatId));
    }

    /**
     * A chat of the signed-in user with a task docked in it; gives the chat's id and the id of its record.
     *
     * @return array{string, string}
     */
    private function dockedChat(): array
    {
        $user = $this->actor();
        $chatId = $this->openInbox('Talk', [$user])->id;

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Socket', brief: 'It drops.')));

        $this->domain(ChatApi::class)->dockRecord($chatId, RecordReference::to(Task::class, $task->id));

        return [$chatId, $task->id];
    }
}
