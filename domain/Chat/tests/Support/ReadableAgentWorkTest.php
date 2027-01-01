<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use App\Drivers\Claude\TerminalDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use Domain\Chat\Commands\MarkWorkMessage\MarkWorkMessageCommand;
use Domain\Chat\Contracts\AgentWorkReader;
use Domain\Chat\Events\ChatEvent;
use Domain\Chat\Support\ReadableAgentWork;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Agents\WorkMessageFilters;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\MessageEvent;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadableAgentWork::class)]
final class ReadableAgentWorkTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use RecordsNativeChildren;
    use SeedsAccounts;
    use SeedsAssignments;
    use SeedsInbox;
    use SeedsToolCalls;

    public function test_who_may_read_the_agent_gets_what_it_did_and_hears_of_its_tools_alone(): void
    {
        $host = $this->host();
        $user = auth()->user();
        $chatId = $this->inboxWith($user, $host)->id;
        $runId = $this->startChatRun($host, $chatId, driver: TerminalDriver::class);

        $this->play($runId, 'claude', 'subagent start');
        $this->play($runId, 'claude', 'subagent tool call');

        $child = $this->newestChildIn($chatId);
        $work = $this->app->make(AgentWorkReader::class);
        $hostActor = RecordReference::toActor($host->actorId)->toText();

        $this->asActor($user, function () use ($work, $child, $hostActor): void {
            $this->assertCount(1, $work->activityOf($child->id));
            $this->assertSame([".DriverRunEvent@{$hostActor}"], $work->activityEvents($child->id));
        });
    }

    public function test_a_line_of_its_work_opens_to_what_the_tool_was_given(): void
    {
        [$user, $child, $agent, $inboxId] = $this->assignedChild();
        $runId = $this->startChatRun($agent, $inboxId);
        $input = ['query' => 'routes'];

        $this->finishTool($runId, 'call-1', $input, [], 'mcp__journal__search', ToolType::Journal);

        $work = $this->app->make(AgentWorkReader::class);

        $this->asActor($user, function () use ($work, $child, $input): void {
            $calls = $work->openedCallOf($child, $work->activityOf($child)[0]->key);

            $this->assertSame(json_encode($input, JSON_PRETTY_PRINT), $calls[0]->input);
        });
    }

    public function test_it_gives_the_talk_with_the_agent_that_started_it(): void
    {
        [$user, $child] = $this->assignedChild();
        $work = $this->app->make(AgentWorkReader::class);

        $this->asActor($user, function () use ($work, $child): void {
            $talk = $work->talkOf($child);

            $this->assertSame(['Read the routes.', 'Which routes?'], array_column($talk, 'text'));
            $this->assertNotSame([], $work->talkEvents($child));
        });
    }

    public function test_an_agent_a_started_agent_started_gives_the_talk_in_their_own_inbox(): void
    {
        [$user, $child, $agent] = $this->assignedChild();
        $grandchild = $this->childOf($agent);
        $work = $this->app->make(AgentWorkReader::class);
        $stranger = $this->newActor();

        $shared = $this->domain(InboxesApi::class)->findMany(InboxFilters::onlyBetween($agent, $grandchild))->sole();
        $this->asActor($grandchild, fn (): string => $this->write($shared->id, 'Which tests?'));

        $this->asActor($user, function () use ($work, $child, $grandchild, $shared): void {
            $this->assertSame(['Read the tests.', 'Which tests?'], array_column($work->talkOf($grandchild->id), 'text'));
            $this->assertSame(['Read the routes.', 'Which routes?'], array_column($work->talkOf($child), 'text'));

            $inbox = RecordReference::to(Inbox::class, $shared->id);
            $called = DataResolver::broadcastNamesAt([MessageEvent::class], [$inbox]);

            $this->assertSame([], array_diff($called, $work->talkEvents($grandchild->id)));
        });

        $this->asActor($stranger, function () use ($work, $grandchild): void {
            $this->assertSame([], $work->talkOf($grandchild->id));
            $this->assertSame([], $work->talkEvents($grandchild->id));
        });
    }

    public function test_the_talk_of_several_chats_and_its_signals_read_the_work_once_and_leave_out_hidden_chats(): void
    {
        $user = $this->actor();
        $accountId = $this->codexAccount('Agents');
        [$viewer, $child, $grandchild, $last] = array_map(
            fn (): AgentResource => $this->agentOn($accountId),
            range(1, 4),
        );
        $first = $this->openInbox('First', [$user, $viewer, $grandchild])->id;
        $second = $this->openInbox('Second', [$user, $viewer])->id;
        $hidden = $this->openInbox('Hidden', [$this->newActor()])->id;

        Queue::fake();

        $this->assignIn($first, $viewer, $child, 'Read the routes.', $user);
        $this->assignIn($hidden, $child, $grandchild, 'Read the tests.', $user);
        $this->assignIn($second, $grandchild, $last, 'Read the words.', $user);

        // The brief is marked in the second chat by itself, and here in the first one too.
        $agents = $this->domain(AgentsApi::class);
        $briefId = $agents->findWorkMessages(WorkMessageFilters::withChild($last->id))->keys()->sole();

        $this->asActor($grandchild, fn () => $this->dispatch(new MarkWorkMessageCommand($first, $briefId)));

        $work = $this->app->make(AgentWorkReader::class);

        $this->asActor($viewer, function () use ($work, $last, $first, $second, $hidden): void {
            $talk = [];
            $signals = [];

            $asked = $this->questionsOf(function () use ($work, $last, &$talk, &$signals): void {
                $talk = $work->talkOf($last->id);
                $signals = $work->talkEvents($last->id);
            });

            $this->assertSame(['Read the words.', 'Read the words.'], array_column($talk, 'text'));
            $this->assertSame([], array_diff($this->chatSignalsOf($first, $second), $signals));
            $this->assertSame([], array_intersect($this->chatSignalsOf($hidden), $signals));
            // The messages of the child are picked once; each chat then reads the words of its own entries.
            $this->assertCount(1, preg_grep('/limit 200$/', self::askedOf('work_messages', $asked)) ?: []);
            $this->assertCount(1, self::askedOf('chat_marks', $asked), implode("\n", $asked));
        });
    }

    public function test_somebody_who_may_not_read_the_agent_gets_nothing(): void
    {
        [, $child] = $this->assignedChild();
        $stranger = $this->newActor();
        $work = $this->app->make(AgentWorkReader::class);

        $this->asActor($stranger, function () use ($work, $child): void {
            $this->assertSame([], $work->activityOf($child));
            $this->assertSame([], $work->openedCallOf($child, 'any'));
            $this->assertSame([], $work->talkOf($child));
            $this->assertSame([], $work->activityEvents($child));
            $this->assertSame([], $work->talkEvents($child));
        });
    }

    /**
     * A user and a child agent that was given work and asked about it, with the inbox it works in.
     *
     * @return array{Actor, string, AgentResource, string}
     */
    private function assignedChild(): array
    {
        $user = $this->actor();
        $accountId = $this->codexAccount('Agents');
        $parent = $this->agentOn($accountId);
        $child = $this->agentOn($accountId);
        $chatId = $this->inboxWith($user, $parent)->id;
        $inboxId = $this->inboxWith($parent, $child)->id;
        $receipt = AssignmentReceiptData::new(InboxSubject::of($chatId), hash('sha256', 'a'), hash('sha256', 'b'));
        $assign = new AssignAgentCommand($parent->id, $child->id, $inboxId, 'Read the routes.', $receipt);

        Queue::fake();

        $this->asActor($parent, fn () => $this->dispatch($assign));
        $this->asActor($child, fn () => $this->domain(InboxesApi::class)->send($inboxId, 'Which routes?'));

        return [$user, $child->id, $child, $inboxId];
    }

    /**
     * Has the parent give the child work in an inbox the user is in too, about the chat.
     */
    private function assignIn(string $chatId, AgentResource $parent, AgentResource $child, string $brief, Actor $user): void
    {
        $inboxId = $this->openInbox('Work', [$parent, $child, $user])->id;
        $digest = hash('sha256', $brief);
        $receipt = AssignmentReceiptData::new(InboxSubject::of($chatId), $digest, $digest);
        $assign = new AssignAgentCommand($parent->id, $child->id, $inboxId, $brief, $receipt);

        $this->asActor($parent, fn () => $this->dispatch($assign));
    }

    /**
     * The broadcasts of entries added to the chats.
     *
     * @return list<string>
     */
    private function chatSignalsOf(string ...$chatIds): array
    {
        $places = array_map(static fn (string $id): RecordReference => RecordReference::to(Inbox::class, $id), $chatIds);

        return DataResolver::broadcastNamesAt([ChatEvent::class], array_values($places));
    }

    /**
     * The queries that read the table.
     *
     * @param  list<string>  $asked
     * @return list<string>
     */
    private static function askedOf(string $table, array $asked): array
    {
        return array_values(array_filter(
            $asked,
            static fn (string $sql): bool => str_contains($sql, "from \"{$table}\""),
        ));
    }
}
