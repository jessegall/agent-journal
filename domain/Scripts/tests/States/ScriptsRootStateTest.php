<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\States;

use App\Engine\Actors\JournalActor;
use App\Engine\Bus\Exceptions\CommandRefusedByState;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Models\ActorFrame;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Notifications\Tests\Support\ResolvesNotifications;
use Domain\Scripts\Commands\ApproveScript\ApproveScriptCommand;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Commands\UpdateScript\UpdateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Data\UpdateScriptData;
use Domain\Scripts\Events\ScriptTextSent;
use Domain\Scripts\Exceptions\ScriptRefused;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Resources\ScriptResource;
use Domain\Scripts\States\ScriptsRootState;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use PDOException;
use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ScriptsRootState::class)]
final class ScriptsRootStateTest extends EngineTestCase
{
    use ResolvesMessages;
    use ResolvesNotifications;
    use SeedsAccounts;
    use SeedsInbox;

    private const string SENT_LINE = 'Read the diff.';

    private const string TASK_TITLE = 'Answer it';

    private const string SEEN = 'Seen.';

    private const string UNFINISHED = 'There is still a TODO in your message.';

    private const string TODO_BODY = 'Fix the TODO first';

    private const string HOW_IT_WORKS = 'Tasks go in the plan, questions go here.';

    public function test_a_message_in_a_chat_of_the_agent_runs_its_handler_as_the_agent(): void
    {
        Bus::fake([ReplyToMessage::class]);

        $user = $this->actor();
        $writer = $this->agentActor();
        $reader = $this->agentActor();

        $this->createReplyScript();

        $inbox = $this->openInbox('Handover', [$user, $writer, $reader]);

        $this->asActor(
            $writer,
            fn () => $this->domain(InboxesApi::class)->send($inbox->id, self::TASK_TITLE),
        );

        $this->assertSame([self::SEEN], $this->bodiesWrittenBy($inbox->id, $reader->actorId()));
        $this->assertNotContains(self::SEEN, $this->bodiesWrittenBy($inbox->id, $writer->actorId()));
    }

    public function test_a_script_can_mark_a_message_read_for_its_actor(): void
    {
        Bus::fake([ReplyToMessage::class]);

        $writer = $this->actor();
        $reader = $this->agentActor();

        $source = <<<'SCRIPT'
            USE Journal.Inboxes.Commands
            USE Journal.Inboxes.Events

            GLOBAL SCOPE Journal.Actors.Scope.Agent

            ON MessageCreated AS event
              DISPATCH ReadMessage(messageId: event.messageId)
            END
            SCRIPT;

        $this->dispatch(
            new CreateScriptCommand(new None(), CreateScriptData::new(name: 'Read each message', source: $source)),
        );

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Handover', [$writer, $reader]);
        $message = $inboxes->send($inbox->id, self::TASK_TITLE);
        $filters = MessageFilters::inInbox($inbox->id)->only($message->id)->seenBy($reader);

        $this->assertSame([$message->id], $inboxes->findMessages($filters, new MessageHeaders())->keys()->all());
    }

    public function test_a_send_on_a_message_reaches_the_agent_once_at_its_next_tool_call(): void
    {
        Bus::fake([ReplyToMessage::class]);

        $user = $this->actor();
        $reader = $this->agentActor();
        $source = "USE Journal.Inboxes.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON MessageCreated AS event\n  REQUIRE event.authorId IS NOT actor.id\n  SEND \"".self::SEEN."\"\nEND\n";

        $this->dispatch(
            new CreateScriptCommand(
                None::create(),
                CreateScriptData::new(name: 'Tell of each message', source: $source),
            ),
        );

        $inbox = $this->openInbox('Handover', [$user, $reader]);

        $this->domain(InboxesApi::class)->send($inbox->id, self::TASK_TITLE);

        $call = new HookCall(
            'PreToolUse',
            [],
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $firstContext = $this->dispatch(new ListenHookCommand($reader->actorId(), $call))->context->getOrElse('');
        $nextContext = $this->dispatch(new ListenHookCommand($reader->actorId(), $call))->context->getOrElse('');

        $this->assertSame(1, substr_count($firstContext, self::SEEN));
        $this->assertStringNotContainsString(self::SEEN, $nextContext);
    }

    public function test_the_first_message_of_a_new_chat_is_followed_by_its_line_from_the_journal(): void
    {
        $starter = $this->actor();
        $member = $this->newActor();
        $source = "USE Journal.Inboxes.Commands\nUSE Journal.Inboxes.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.User\n\nON MessageCreated AS event\n  REQUIRE event.number IS 1\n  REQUIRE event.authorId IS actor.id\n  DISPATCH CreateMessage(inboxId: event.inboxId, body: \"".self::HOW_IT_WORKS."\")\nEND\n";

        $this->dispatch(
            new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'How it works', source: $source)),
        );

        $inbox = $this->openInbox('New', [$starter, $member]);

        $this->domain(InboxesApi::class)->send($inbox->id, self::TASK_TITLE);

        $this->assertSame([self::HOW_IT_WORKS], $this->bodiesWrittenBy($inbox->id, JournalActor::ID));
        $this->assertNotContains(self::HOW_IT_WORKS, $this->bodiesWrittenBy($inbox->id, $starter->actorId()));
        $this->assertNotContains(self::HOW_IT_WORKS, $this->bodiesWrittenBy($inbox->id, $member->actorId()));
    }

    public function test_a_script_of_an_agent_runs_for_others_only_in_the_version_a_user_approved(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $inbox = $this->openInbox('New', [$user, $agent]);
        $source = "USE Journal.Inboxes.Commands\nUSE Journal.Inboxes.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.User\n\nON MessageCreated AS event\n  REQUIRE event.authorId IS actor.id\n  DISPATCH CreateMessage(inboxId: event.inboxId, body: \"".self::HOW_IT_WORKS."\")\nEND\n";

        $script = $this->asActor($agent, fn (): ScriptResource => $this->dispatch(
            new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'In your name', source: $source)),
        ));

        $this->domain(InboxesApi::class)->send($inbox->id, self::TASK_TITLE);

        $this->assertSame([], $this->bodiesWrittenBy($inbox->id, JournalActor::ID));

        $approval = $this->approvalOf($script->id);

        $this->asActor($agent, fn () => $this->assertThrows(fn () => $this->dispatch($approval), ScriptRefused::class));

        $this->dispatch($approval);
        $this->domain(InboxesApi::class)->send($inbox->id, self::TASK_TITLE);

        $this->assertSame([self::HOW_IT_WORKS], $this->bodiesWrittenBy($inbox->id, JournalActor::ID));

        $data = UpdateScriptData::new(source: str_replace('Tasks go', 'All tasks go', $source));

        $this->asActor($agent, fn () => $this->dispatch(
            new UpdateScriptCommand($script->id, None::create(), $data),
        ));

        $this->domain(InboxesApi::class)->send($inbox->id, self::TASK_TITLE);

        // No agent takes an approved script away from others by changing it.
        $approvedTwice = [self::HOW_IT_WORKS, self::HOW_IT_WORKS];

        $this->assertSame($approvedTwice, $this->bodiesWrittenBy($inbox->id, JournalActor::ID));

        $this->dispatch($this->approvalOf($script->id));
        $this->domain(InboxesApi::class)->send($inbox->id, self::TASK_TITLE);

        $changedText = str_replace('Tasks go', 'All tasks go', self::HOW_IT_WORKS);

        $this->assertSame([$changedText, ...$approvedTwice], $this->bodiesWrittenBy($inbox->id, JournalActor::ID));
    }

    public function test_a_version_that_was_replaced_never_runs_again_while_a_newer_one_waits_for_approval(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $inbox = $this->openInbox('New', [$user, $agent]);
        $sending = "USE Journal.Inboxes.Commands\nUSE Journal.Inboxes.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.User\n\nON MessageCreated AS event\n  REQUIRE event.authorId IS actor.id\n  DISPATCH CreateMessage(inboxId: event.inboxId, body: \"".self::HOW_IT_WORKS."\")\nEND\n";
        $quiet = str_replace('Scope.User', 'Scope.Me', $sending);
        $sendingAgain = str_replace('Tasks go', 'All tasks go', $sending);

        $script = $this->asActor($agent, fn (): ScriptResource => $this->dispatch(
            new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'In your name', source: $sending)),
        ));

        $this->dispatch($this->approvalOf($script->id));
        $this->domain(InboxesApi::class)->send($inbox->id, self::TASK_TITLE);

        $this->assertSame([self::HOW_IT_WORKS], $this->bodiesWrittenBy($inbox->id, JournalActor::ID));

        foreach ([$quiet, $sendingAgain] as $source) {
            $update = new UpdateScriptCommand($script->id, None::create(), UpdateScriptData::new(source: $source));

            $this->asActor($agent, fn () => $this->dispatch($update));
        }

        $this->domain(InboxesApi::class)->send($inbox->id, self::TASK_TITLE);

        $this->assertSame([self::HOW_IT_WORKS], $this->bodiesWrittenBy($inbox->id, JournalActor::ID));
    }

    public function test_a_script_for_agents_never_sends_a_user_a_notice(): void
    {
        $this->recordNotifications();

        $user = $this->actor();
        $colleague = $this->newActor();
        $source = "USE Journal.Inboxes.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON MessageCreated AS event\n  SEND \"Seen\"\nEND\n";

        $this->dispatch(
            new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Agents only', source: $source)),
        );

        $inbox = $this->openInbox('Team', [$user, $colleague]);

        $this->asActor(
            $colleague,
            fn () => $this->domain(InboxesApi::class)->send($inbox->id, self::TASK_TITLE),
        );

        $this->assertSame([], $this->notificationsCreated());
    }

    public function test_a_message_of_the_writer_with_todo_is_refused_and_the_rest_are_sent(): void
    {
        $writer = $this->actor();
        $colleague = $this->newActor();
        $source = "USE Journal.Inboxes.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Me\n\nON CreateMessageRequested AS hook\n  IF hook.body CONTAINS \"TODO\"\n    DENY \"".self::UNFINISHED."\"\n  END\nEND\n";

        $this->dispatch(
            new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Finished messages', source: $source)),
        );

        $inbox = $this->openInbox('Team', [$writer, $colleague]);

        $unfinished = self::TODO_BODY;
        $finished = self::TASK_TITLE;

        $refusal = null;

        try {
            $this->domain(InboxesApi::class)->send($inbox->id, $unfinished);
        } catch (CommandRefusedByState $refused) {
            $refusal = $refused;
        }

        $this->domain(InboxesApi::class)->send($inbox->id, $finished);
        $this->asActor($colleague, fn () => $this->domain(InboxesApi::class)->send($inbox->id, $unfinished));

        $this->assertSame(self::UNFINISHED, $refusal?->getMessage());
        $this->assertNotContains(self::TODO_BODY, $this->bodiesWrittenBy($inbox->id, $writer->actorId()));
        $this->assertContains(self::TASK_TITLE, $this->bodiesWrittenBy($inbox->id, $writer->actorId()));
        $this->assertContains(self::TODO_BODY, $this->bodiesWrittenBy($inbox->id, $colleague->actorId()));
    }

    public function test_a_database_failure_in_a_guard_reaches_the_command_bus(): void
    {
        $writer = $this->actor();
        $inbox = $this->openInbox('Team', [$writer]);

        $this->createStoreGuard();

        $reads = 0;

        DB::listen(static function (QueryExecuted $query) use (&$reads): void {
            if (str_contains($query->sql, 'script_store_values') && ++$reads === 1) {
                throw new PDOException('Serialization failure', 40001);
            }
        });

        $inboxes = $this->domain(InboxesApi::class);

        $this->assertThrows(fn () => $inboxes->send($inbox->id, self::TASK_TITLE), PDOException::class);

        $inboxes->send($inbox->id, self::TASK_TITLE);

        $this->assertSame(2, $reads);
        $this->assertSame([self::TASK_TITLE], $this->bodiesWrittenBy($inbox->id, $writer->actorId()));
    }

    public function test_a_non_database_failure_in_a_guard_refuses_the_command(): void
    {
        $writer = $this->actor();
        $inbox = $this->openInbox('Team', [$writer]);

        $this->createStoreGuard();

        DB::listen(static function (QueryExecuted $query): void {
            if (str_contains($query->sql, 'script_store_values')) {
                throw new RuntimeException('Guard failed');
            }
        });

        $inboxes = $this->domain(InboxesApi::class);

        $this->assertThrows(fn () => $inboxes->send($inbox->id, self::TASK_TITLE), CommandRefusedByState::class);
        $this->assertSame([], $this->bodiesWrittenBy($inbox->id, $writer->actorId()));
    }

    public function test_a_user_gets_the_scripts_root_alone_while_an_agent_keeps_its_roots(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();

        $this->assertDatabaseHas('actor_frames', [
            'actor_id' => $user->actorId(),
            'type' => 'scripts.root',
        ]);

        $this->assertDatabaseMissing('actor_frames', [
            'actor_id' => $user->actorId(),
            'type' => 'agents.messages',
        ]);

        $this->assertDatabaseMissing('actor_frames', [
            'actor_id' => $user->actorId(),
            'type' => 'tasks.root',
        ]);

        $this->assertDatabaseHas('actor_frames', [
            'actor_id' => $agent->actorId(),
            'type' => 'scripts.root',
        ]);

        $this->assertDatabaseHas('actor_frames', [
            'actor_id' => $agent->actorId(),
            'type' => 'agents.messages',
        ]);
    }

    public function test_new_review_clears_the_count_of_that_agent_while_another_agent_keeps_its_count(): void
    {
        $this->actor();

        $first = $this->agentActor();
        $second = $this->agentActor();
        $source = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nACTOR STORE stops = 0\n\nON StopRequested AS hook\n  SET stops = stops + 1\nEND\n\nON PromptSubmitted AS hook\n  REQUIRE hook.prompt IS \"new review\"\n  CLEAR ACTOR STORE stops\n  SEND \"stops={stops}\"\nEND\n";

        $this->dispatch(
            new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Third stop', source: $source)),
        );

        $stopCall = new HookCall('Stop', [], ToolType::Other, shellCall: None::create(), toolSummary: None::create());

        $newCall = new HookCall(
            'UserPromptSubmit',
            ['prompt' => 'new review'],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $this->dispatch(new ListenHookCommand($first->actorId(), $stopCall));
        $this->dispatch(new ListenHookCommand($second->actorId(), $stopCall));

        $cleared = $this->dispatch(new ListenHookCommand($first->actorId(), $newCall));

        $this->assertStringContainsString('stops=0', $cleared->context->getOrElse(''));

        $this->assertDatabaseMissing('script_store_values', [
            'actor_id' => $first->actorId(),
            'name' => 'stops',
        ]);

        $this->assertDatabaseHas('script_store_values', [
            'actor_id' => $second->actorId(),
            'name' => 'stops',
            'value' => '{"value":1}',
        ]);
    }

    public function test_a_clear_then_a_set_in_one_block_ends_with_the_set(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $source = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nGLOBAL STORE reviews = 0\n\nON ToolRequested AS hook\n  SET reviews = reviews + 5\n  CLEAR GLOBAL STORE reviews\n  SET reviews = reviews + 1\nEND\n";

        $this->dispatch(
            new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Reviews', source: $source)),
        );

        $call = new HookCall(
            'PreToolUse',
            [],
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $this->dispatch(new ListenHookCommand($agent->actorId(), $call));

        $this->assertDatabaseHas('script_store_values', [
            'script_id' => null,
            'name' => 'reviews',
            'value' => '{"value":1}',
        ]);
    }

    public function test_a_local_store_counts_every_run_of_the_script_and_a_later_line_reads_what_set_wrote(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $source = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nLOCAL STORE runs AS counted = 0\n\nON PromptSubmitted AS hook\n  SET counted = counted + 1\n  SEND \"counted={counted}\"\nEND\n";

        $this->dispatch(new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Count', source: $source)));

        $call = new HookCall(
            'UserPromptSubmit',
            ['prompt' => 'go on'],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $this->dispatch(new ListenHookCommand($agent->actorId(), $call));

        $second = $this->dispatch(new ListenHookCommand($agent->actorId(), $call));

        $this->assertStringContainsString('counted=2', $second->context->getOrElse(''));

        $this->assertDatabaseHas(
            'script_store_values',
            [
                'actor_id' => null,
                'name' => 'runs',
                'value' => '{"value":2}',
            ],
        );
    }

    public function test_two_blocks_on_one_event_both_count(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $block = "ON PromptSubmitted AS hook\n  SET counted = counted + 1\n  SEND \"counted={counted}\"\nEND\n";
        $source = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nLOCAL STORE runs AS counted = 0\n\n{$block}\n{$block}";

        $this->dispatch(new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Count', source: $source)));

        $call = new HookCall(
            'UserPromptSubmit',
            ['prompt' => 'go on'],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $response = $this->dispatch(new ListenHookCommand($agent->actorId(), $call));

        $this->assertStringContainsString('counted=2', $response->context->getOrElse(''));

        $this->assertDatabaseHas(
            'script_store_values',
            [
                'actor_id' => null,
                'name' => 'runs',
                'value' => '{"value":2}',
            ],
        );
    }

    public function test_a_second_script_reads_the_count_of_a_shared_store_the_first_one_made(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $counting = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nGLOBAL STORE reviews = 0\n\nON PromptSubmitted AS hook\n  REQUIRE hook.prompt IS NOT EMPTY\n  IF hook.prompt CONTAINS \"review\"\n    SET reviews = reviews + 1\n  END\nEND\n";
        $reading = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nGLOBAL STORE reviews = 0\n\nON SessionStarted AS hook\n  IF reviews > 1\n    SEND \"reviews={reviews}\"\n  END\nEND\n";

        $this->dispatch(
            new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Counting', source: $counting)),
        );

        $this->dispatch(
            new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Reading', source: $reading)),
        );

        $promptCall = new HookCall(
            'UserPromptSubmit',
            ['prompt' => 'a review please'],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $this->dispatch(new ListenHookCommand($agent->actorId(), $promptCall));
        $this->dispatch(new ListenHookCommand($agent->actorId(), $promptCall));

        $startCall = new HookCall(
            'SessionStart',
            [],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $toolCall = new HookCall(
            'PreToolUse',
            [],
            ToolType::Read,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $atStart = $this->dispatch(new ListenHookCommand($agent->actorId(), $startCall))->context->getOrElse('');
        $atTool = $this->dispatch(new ListenHookCommand($agent->actorId(), $toolCall))->context->getOrElse('');

        $this->assertStringNotContainsString('reviews=2', $atStart);
        $this->assertStringContainsString('reviews=2', $atTool);

        $this->assertDatabaseHas('script_store_values', [
            'script_id' => null,
            'actor_id' => null,
            'name' => 'reviews',
        ]);
    }

    public function test_a_message_in_a_chat_the_agent_is_not_in_runs_nothing(): void
    {
        $user = $this->actor();
        $writer = $this->agentActor();

        $this->agentActor();

        $this->createReplyScript();

        $inbox = $this->openInbox('Private', [$user, $writer]);

        $this->asActor(
            $writer,
            fn () => $this->domain(InboxesApi::class)->send($inbox->id, self::TASK_TITLE),
        );

        $haystack = array_map(
            static fn (MessageContract $message): string => $message->body,
            $this->messagesIn($inbox->id),
        );

        $this->assertNotContains(
            self::SEEN,
            $haystack,
        );
    }

    public function test_a_command_the_journal_refuses_never_breaks_the_hook(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $source = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON PromptSubmitted AS hook\n  DISPATCH Journal.Inboxes.Commands.CreateMessage(inboxId: \"01ARZ3NDEKTSV4RRFFQ69G5FAV\", body: \"x\")\n  SEND \"Read the diff.\"\nEND\n";

        $this->dispatch(
            new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Refused', source: $source)),
        );

        $call = new HookCall(
            'UserPromptSubmit',
            ['prompt' => 'go'],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $response = $this->dispatch(new ListenHookCommand($agent->actorId(), $call));

        $this->assertSame(self::SENT_LINE, $response->context->getOrElse(''));
    }

    public function test_a_script_without_a_scope_runs_for_nobody(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $source = "ON Journal.Agents.Hooks.PromptSubmitted AS hook\n  SEND \"Read the diff.\"\nEND\n";

        $this->dispatch(
            new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Nobody', source: $source)),
        );

        $call = new HookCall(
            'UserPromptSubmit',
            ['prompt' => 'review'],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $response = $this->dispatch(new ListenHookCommand($agent->actorId(), $call));

        $this->assertNotSame(self::SENT_LINE, $response->context->getOrElse(''));
    }

    public function test_a_local_scope_lets_one_handler_run_where_the_script_names_none(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $source = "USE Journal.Agents.Hooks\nUSE Journal.Actors.Scope\n\nLOCAL SCOPE Agent\nON PromptSubmitted AS hook\n  SEND \"Read the diff.\"\nEND\n";

        $this->dispatch(new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Local', source: $source)));

        $call = new HookCall(
            'UserPromptSubmit',
            ['prompt' => 'review'],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $response = $this->dispatch(new ListenHookCommand($agent->actorId(), $call));

        $this->assertSame(self::SENT_LINE, $response->context->getOrElse(''));
    }

    public function test_a_handler_reads_the_actor_it_runs_for(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $source = "GLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON Journal.Agents.Hooks.PromptSubmitted AS hook\n  IF actor.type IS \"Journal.Actors.Scope.Agent\" AND actor.id IS \"{$agent->actorId()}\"\n    SEND \"Read the diff.\"\n  END\nEND\n";

        $this->dispatch(new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Actor', source: $source)));

        $call = new HookCall(
            'UserPromptSubmit',
            ['prompt' => 'review'],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $response = $this->dispatch(new ListenHookCommand($agent->actorId(), $call));

        $this->assertSame(self::SENT_LINE, $response->context->getOrElse(''));
    }

    #[WritesRecords('a script of an older version, from before it was compiled')]
    public function test_a_saved_script_without_its_compiled_version_does_not_run_and_others_still_do(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $good = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON PromptSubmitted AS hook\n  SEND \"Read the diff.\"\nEND\n";

        $old = $this->dispatch(
            new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Old', source: $good)),
        );

        $this->dispatch(new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Good', source: $good)));

        DB::table('script_revisions')->where('script_id', $old->id)->update(['compiled' => null]);

        $call = new HookCall(
            'UserPromptSubmit',
            ['prompt' => 'go'],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $response = $this->dispatch(new ListenHookCommand($agent->actorId(), $call));

        $this->assertSame(self::SENT_LINE, $response->context->getOrElse(''));
    }

    #[WritesRecords('a stack saved before the split of its root state')]
    public function test_a_stack_saved_before_the_split_gets_its_hook_and_stop_states(): void
    {
        $actorId = $this->actor()->actorId();

        ActorFrame::query()->forActor($actorId)->forTypes(['scripts.hooks', 'scripts.stop'])->delete();

        ActorFrame::query()
            ->forActor($actorId)
            ->forTypes(['scripts.root'])
            ->update(['data' => json_encode(['sentAtStop' => []])]);

        $migration = require base_path('domain/Scripts/database/migrations/2026_12_24_130000_split_scripts_frames.php');

        $migration->up();

        $states = ActorFrame::query()->forActor($actorId)->forTypes(['scripts.hooks', 'scripts.stop'])->count();

        $this->assertSame(2, $states);
    }

    public function test_the_text_a_script_sends_waits_for_the_next_step_of_the_agent(): void
    {
        $actorId = $this->agentActor()->actorId();

        $held = [];

        Event::listen(AgentNoticeHeld::class, static function (AgentNoticeHeld $event) use (&$held): void {
            $held[] = [$event->actorId, $event->text];
        });

        event(new ScriptTextSent($actorId, 'script_notice:1', 'The line.'));

        $this->assertContains([$actorId, 'The line.'], $held);
    }

    /**
     * Saves a message guard that reads a store.
     */
    private function createStoreGuard(): void
    {
        $source = <<<'SCRIPT'
            USE Journal.Inboxes.Hooks

            GLOBAL SCOPE Journal.Actors.Scope.Me

            LOCAL STORE runs = 0

            ON CreateMessageRequested AS hook
              REQUIRE runs IS 0
            END
            SCRIPT;

        $this->dispatch(new CreateScriptCommand(new None(), CreateScriptData::new(name: 'Guard', source: $source)));
    }

    /**
     * The approval of the version a user sees who opens the script now.
     */
    private function approvalOf(string $scriptId): ApproveScriptCommand
    {
        $newest = Script::query()->findOrFail($scriptId)->firstNewestRevision()->get();

        return new ApproveScriptCommand($scriptId, $newest->id);
    }

    /**
     * Saves a script whose agent answers every message another wrote in its chat, once.
     */
    private function createReplyScript(): void
    {
        $source = "USE Journal.Inboxes.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON MessageCreated AS event\n  REQUIRE event.authorId IS NOT actor.id\n  REQUIRE event.body IS NOT \"".self::SEEN."\"\n  DISPATCH Journal.Inboxes.Commands.CreateMessage(inboxId: event.inboxId, body: \"".self::SEEN."\")\nEND\n";

        $this->dispatch(
            new CreateScriptCommand(
                None::create(),
                CreateScriptData::new(name: 'Answer each message', source: $source),
            ),
        );
    }
}
