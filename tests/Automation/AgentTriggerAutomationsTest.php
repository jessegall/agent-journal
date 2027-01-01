<?php

declare(strict_types=1);

namespace Tests\Automation;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Some;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\Triggers\Dto\MessageFacts;
use App\Engine\Triggers\Enums\MessageSender;
use App\Engine\Triggers\Events\WordsShown;
use App\Engine\Triggers\SpokenWords;
use App\Mcp\JournalServer;
use Domain\Automation\Data\EventTriggerData;
use Domain\Automation\Jobs\PerformAutomationRun;
use Domain\Automation\Jobs\StartMomentAutomations;
use Domain\Automation\Mcp\Tools\CreateAutomationTool;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Support\MomentAutomations;
use Domain\Automation\Tests\Support\AutomatesChats;
use Domain\Automation\Tests\Support\ReadsAutomationsCard;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Events\TaskHandedOut;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

/**
 * Automations that wait for what happens to an agent of their chat.
 */
#[TestSubject(MomentAutomations::class)]
final class AgentTriggerAutomationsTest extends EngineTestCase
{
    use AutomatesChats;
    use CountsDatabaseQueries;
    use ReadsAutomationsCard;
    use SeedsAccounts;
    use SeedsInbox;

    /**
     * What one read of the ids of 501 chats costs: a first look and two parts.
     */
    private const int QUERIES_FOR_ONE_READ = 3;

    public function test_a_command_of_an_agent_of_the_chat_starts_it_and_is_never_held(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();

        Queue::fake([ReplyToMessage::class, StartWithNotice::class]);

        $chat = $this->openInbox('Release', $user, $agent);

        $trigger = EventTriggerData::from([
            'key' => 'command.before',
            'condition' => [
                'program' => 'git',
                'arguments' => ['push'],
            ],
        ]);

        $this->sayingOn($trigger, 'Pushing', $chat->id);

        $other = $this->runs($agent, 'git status');

        $this->assertSame(0, AutomationRun::query()->count());

        $pushed = $this->runs($agent, 'git push --tags');

        $this->assertFalse($other->isRefusal());
        $this->assertFalse($pushed->isRefusal());
        $this->assertSame('succeeded', AutomationRun::query()->sole()->status->value);
    }

    public function test_the_command_of_an_agent_outside_the_chat_starts_nothing(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();

        Queue::fake([ReplyToMessage::class, StartWithNotice::class]);

        $chat = $this->openInbox('Release', $user);

        $trigger = EventTriggerData::from([
            'key' => 'command.before',
            'condition' => ['program' => 'git'],
        ]);

        $this->sayingOn($trigger, 'Pushing', $chat->id);
        $this->runs($agent, 'git push');

        $this->assertSame(0, AutomationRun::query()->count());
    }

    public function test_a_task_given_to_an_agent_starts_it_once_however_often_the_job_runs(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();

        Queue::fake([ReplyToMessage::class, StartWithNotice::class]);

        $chat = $this->openInbox('Release', $user, $agent);
        $data = CreateTaskData::new('Plan the interview', holder: $agent->actorId());
        $task = $this->dispatch(new CreateTaskCommand($data));

        $trigger = EventTriggerData::from([
            'key' => 'task.given',
            'condition' => ['words' => ['interview']],
        ]);

        $this->sayingOn($trigger, 'Assigned', $chat->id);

        Bus::fake([StartMomentAutomations::class]);

        $job = new StartMomentAutomations(new TaskHandedOut($task->id, $agent->actorId()));

        $this->app->call([$job, 'handle']);
        $this->app->call([$job, 'handle']);

        $this->assertSame(1, AutomationRun::query()->count());
    }

    public function test_a_message_shown_to_an_agent_starts_it(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();

        Queue::fake([ReplyToMessage::class, StartWithNotice::class]);

        $chat = $this->openInbox('Release', $user, $agent);

        $trigger = EventTriggerData::from([
            'key' => 'message.shown',
            'condition' => ['senders' => ['user']],
        ]);

        $this->sayingOn($trigger, 'Arrived', $chat->id);

        $facts = new MessageFacts($agent->actorId(), SpokenWords::of('Hello'), MessageSender::User);

        $this->app->call([new StartMomentAutomations(new WordsShown($agent->actorId(), [$facts])), 'handle']);

        $this->assertSame(1, AutomationRun::query()->count());
    }

    public function test_a_condition_that_misses_what_it_needs_makes_no_automation(): void
    {
        $chat = $this->openInbox('Release', $this->actor());

        $this->expectException(ValidationException::class);

        $this->sayingOn(EventTriggerData::from(['key' => 'command.before']), 'Pushing', $chat->id);
    }

    public function test_the_tool_offers_the_values_of_an_agent_trigger(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();

        Queue::fake([ReplyToMessage::class, StartWithNotice::class]);

        $chat = $this->openInbox('Release', $user, $agent);

        $this->workInRun($agent, $chat->id);

        $this->asActor($agent, static function (): void {
            JournalServer::tool(CreateAutomationTool::class, [
                'title' => 'Before a push',
                'requestKey' => 'push',
                'trigger' => [
                    'type' => 'event',
                    'key' => 'command.before',
                    'condition' => [
                        'program' => 'git',
                        'arguments' => ['push'],
                    ],
                ],
                'action' => [
                    'key' => 'chat.send_message',
                    'input' => ['text' => 'Pushing'],
                ],
            ])->assertHasNoErrors();
        });
    }

    public function test_the_form_offers_the_agent_triggers_with_their_fields(): void
    {
        $chat = $this->openInbox('Release', $this->actor());

        $events = array_column($this->choicesIn($chat->id)['events'], null, 'value');

        $this->assertSame(['program', 'arguments', 'option', 'value'], array_column($events['command.before']['inputs'], 'name'));
        $this->assertSame([], $events['tasks.completed']['inputs']);
        $this->assertArrayNotHasKey('task.completed', $events);
        $this->assertArrayNotHasKey('message.word', $events);
    }

    public function test_a_tool_of_an_agent_in_many_chats_reads_its_chats_once_for_all_waiting_keys(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();

        Queue::fake([ReplyToMessage::class, StartWithNotice::class]);

        $chat = $this->openInbox('Release', $user, $agent);
        $unrelated = $this->openInbox('Elsewhere', $user);

        foreach ([$chat->id, $unrelated->id] as $place) {
            $this->sayingOn($this->beforeCommand('git'), 'Pushing', $place);
            $this->sayingOn(EventTriggerData::from([
                'key' => 'file.before',
                'condition' => ['endings' => ['sql']],
            ]), 'Writing', $place);
            $this->sayingOn(EventTriggerData::from([
                'key' => 'mcp.before',
                'condition' => [
                    'server' => 'mail',
                    'tool' => 'send',
                ],
            ]), 'Mailing', $place);
        }

        $this->joinMoreChats($chat->id, $agent, 500);

        $quiet = [];
        $reads = $this->queriesOn('automations', function () use ($agent, &$quiet): void {
            $quiet = $this->queriesOn('inbox_members', fn () => $this->runs($agent, 'ls'));
        });

        $this->assertSame(0, AutomationRun::query()->count());
        $this->assertCount(self::QUERIES_FOR_ONE_READ, array_filter($quiet, self::isChatRead(...)));
        $this->assertCount(1, array_filter($reads, self::isMomentRead(...)));

        $this->runs($agent, 'git push');

        $this->assertSame(1, AutomationRun::query()->count());
    }

    public function test_messages_shown_together_read_the_chats_of_their_agent_once(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();

        Queue::fake([ReplyToMessage::class, StartWithNotice::class]);

        $chat = $this->openInbox('Release', $user, $agent);
        $unrelated = $this->openInbox('Elsewhere', $user);
        $trigger = EventTriggerData::from([
            'key' => 'message.shown',
            'condition' => ['senders' => ['user']],
        ]);

        $this->sayingOn($trigger, 'Arrived', $chat->id);
        $this->sayingOn($trigger, 'Arrived', $unrelated->id);
        $this->joinMoreChats($chat->id, $agent, 500);

        $facts = new MessageFacts($agent->actorId(), SpokenWords::of('Hello'), MessageSender::User);
        $job = new StartMomentAutomations(new WordsShown($agent->actorId(), [$facts, $facts, $facts]));

        Bus::fake([PerformAutomationRun::class]);

        $reads = $this->queriesOn('inbox_members', fn () => $this->app->call([$job, 'handle']));

        $this->assertSame(1, AutomationRun::query()->count());
        $this->assertCount(self::QUERIES_FOR_ONE_READ, array_filter($reads, self::isChatRead(...)));
    }

    /**
     * Whether the query reads which chats hold an actor.
     */
    private static function isChatRead(string $sql): bool
    {
        return str_starts_with($sql, 'select "id" from "inboxes"');
    }

    /**
     * Whether the query reads which automations wait for a moment in some chats.
     */
    private static function isMomentRead(string $sql): bool
    {
        return str_starts_with($sql, 'select * from "automations"') && str_contains($sql, '"said_place"');
    }

    private function beforeCommand(string $program): EventTriggerData
    {
        return EventTriggerData::from([
            'key' => 'command.before',
            'condition' => ['program' => $program],
        ]);
    }

    /**
     * Puts the agent of the chat in that many chats more, as rows copied from it.
     */
    #[WritesRecords('more chats than one query may read, which takes longer than a test has')]
    private function joinMoreChats(string $chatId, Actor $agent, int $count): void
    {
        $chat = (array) DB::table('inboxes')->where('id', $chatId)->first();
        $member = (array) DB::table('inbox_members')
            ->where('inbox_id', $chatId)->where('actor_id', $agent->actorId())->first();

        foreach (range(1, $count) as $number) {
            $id = Str::lower((string) Str::ulid());

            $ownNumber = array_intersect_key(['number' => 1000 + $number], $chat);

            DB::table('inboxes')->insert([...$chat, ...$ownNumber, 'id' => $id, 'label' => "Chat {$number}"]);
            DB::table('inbox_members')->insert([
                ...$member,
                'id' => Str::lower((string) Str::ulid()),
                'inbox_id' => $id,
            ]);
        }
    }

    /**
     * What the agent is answered when it is about to run the line.
     */
    private function runs(Actor $agent, string $line): HookResponse
    {
        $call = new HookCall(
            'PreToolUse',
            [
                'tool_input' => ['command' => $line],
                'tool_use_id' => 'call-'.md5($line),
            ],
            ToolType::Shell,
            toolName: new Some('Bash'),
        );

        return $this->dispatch(new ListenHookCommand($agent->actorId(), $call));
    }
}
