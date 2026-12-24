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
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Domain\Notifications\Tests\Support\ResolvesNotifications;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Scripts\Broadcasts\ScriptPageOpened;
use Domain\Scripts\Commands\ApproveScript\ApproveScriptCommand;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Commands\UpdateScript\UpdateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Data\UpdateScriptData;
use Domain\Scripts\Exceptions\ScriptRefused;
use Domain\Scripts\Resources\ScriptResource;
use Domain\Scripts\Runs\ScriptChain;
use Domain\Scripts\States\ScriptsRootState;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\StateTest;
use Tests\Support\EngineTestCase;
use Tests\Support\TimeLimits\TimeLimit;

#[StateTest(ScriptsRootState::class)]
final class ScriptsRootStateTest extends EngineTestCase
{
    use ResolvesMessages;
    use ResolvesNotifications;
    use SeedsAccounts;

    private const string SAMPLE_READ_THE_DIFF = 'Read the diff.';

    private const string SAMPLE_TASK = 'Answer it';

    private const string SAMPLE_SEEN = 'Seen.';

    private const string URGENT_SCRIPT = 'Urgent';

    private const string UNFINISHED = 'There is still a TODO in your message.';

    private const string TIDY_UP = 'Tidy up your worktree.';

    private const string QUESTION_TITLE = 'Which database?';

    private const string QUESTION_SCRIPT = "USE Journal.Questions.Events\nUSE Journal.Chat.Pages\n\nGLOBAL SCOPE Journal.Actors.Scope.User\n\nON QuestionCreated AS event\n  REQUIRE event.inboxId IS NOT EMPTY\n  SEND \"{event.title}\"\n  REDIRECT Chat event.inboxId\nEND\n";

    private const string AUTHOR_LINE = 'Task {event.number} is yours: {event.title}.';

    private const string OPEN_LINE = 'An open task: {event.title}.';

    private const string TODO_BODY = 'Fix the TODO first';

    private const string REDIRECT_SCRIPT = "USE Journal.Inboxes.Events\nUSE Journal.Chat.Pages\n\nGLOBAL SCOPE Journal.Actors.Scope.Me\n\nON MessageCreated AS event\n  IF actor.type IS \"Journal.Actors.Scope.User\"\n    REDIRECT Chat event.inboxId\n  END\nEND\n";

    private const string URGENT_BODY = 'This is urgent';

    private const string HOW_IT_WORKS = 'Tasks go in the plan, questions go here.';

    public function test_a_message_in_a_chat_of_the_agent_runs_its_handler_as_the_agent(): void
    {
        Bus::fake([ReplyToMessage::class]);

        $user = $this->actor();
        $writer = $this->agentActor();
        $reader = $this->agentActor();

        $this->createReplyScript();

        $inbox = $this->domain(InboxesApi::class)->create(label: 'Handover', members: [$user, $writer, $reader]);

        $this->asActor(
            $writer,
            fn () => $this->domain(InboxesApi::class)->send($inbox->id, self::SAMPLE_TASK),
        );

        $this->assertSame([self::SAMPLE_SEEN], $this->bodiesWrittenBy($inbox->id, $reader->actorId()));
        $this->assertNotContains(self::SAMPLE_SEEN, $this->bodiesWrittenBy($inbox->id, $writer->actorId()));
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
        $inbox = $inboxes->create(label: 'Handover', members: [$writer, $reader]);
        $message = $inboxes->send($inbox->id, self::SAMPLE_TASK);
        $filters = MessageFilters::inInbox($inbox->id)->only($message->id)->seenBy($reader);

        $this->assertSame([$message->id], $inboxes->findMessages($filters, new MessageHeaders())->keys()->all());
    }

    public function test_a_send_on_a_message_reaches_the_agent_once_at_its_next_tool_call(): void
    {
        Bus::fake([ReplyToMessage::class]);

        $user = $this->actor();
        $reader = $this->agentActor();
        $source = "USE Journal.Inboxes.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON MessageCreated AS event\n  REQUIRE event.authorId IS NOT actor.id\n  SEND \"".self::SAMPLE_SEEN."\"\nEND\n";

        $this->dispatch(
            new CreateScriptCommand(
                None::create(),
                CreateScriptData::new(name: 'Tell of each message', source: $source),
            ),
        );

        $inbox = $this->domain(InboxesApi::class)->create(label: 'Handover', members: [$user, $reader]);

        $this->domain(InboxesApi::class)->send($inbox->id, self::SAMPLE_TASK);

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

        $this->assertSame(1, substr_count($firstContext, self::SAMPLE_SEEN));
        $this->assertStringNotContainsString(self::SAMPLE_SEEN, $nextContext);
    }

    public function test_an_urgent_message_gives_the_writer_of_a_me_script_one_notice_and_nobody_else(): void
    {
        $this->recordNotifications();

        $writer = $this->actor();
        $colleague = $this->newActor();
        $outsider = $this->newActor();
        $source = "USE Journal.Inboxes.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.Me\n\nON MessageCreated AS event\n  IF event.body CONTAINS \"urgent\"\n    SEND \"Urgent: {event.body}\"\n  END\nEND\n";

        $this->dispatch(
            new CreateScriptCommand(None::create(), CreateScriptData::new(name: self::URGENT_SCRIPT, source: $source)),
        );

        $shared = $this->domain(InboxesApi::class)->create(label: 'Team', members: [$writer, $colleague]);

        $elsewhere = $this->domain(InboxesApi::class)->create(label: 'Other', members: [$colleague, $outsider]);

        $this->asActor(
            $colleague,
            fn () => $this->domain(InboxesApi::class)->send($shared->id, self::URGENT_BODY),
        );

        $this->asActor(
            $colleague,
            fn () => $this->domain(InboxesApi::class)->send($elsewhere->id, self::URGENT_BODY),
        );

        $notifications = $this->notificationsCreated();

        $this->assertCount(1, $notifications);
        $this->assertSame($writer->actorId(), $notifications[0]->recipient);
        $this->assertSame(self::URGENT_SCRIPT, $notifications[0]->title);
    }

    public function test_the_first_message_of_a_new_chat_is_followed_by_its_line_from_the_journal(): void
    {
        $starter = $this->actor();
        $member = $this->newActor();
        $source = "USE Journal.Inboxes.Commands\nUSE Journal.Inboxes.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.User\n\nON MessageCreated AS event\n  REQUIRE event.number IS 1\n  REQUIRE event.authorId IS actor.id\n  DISPATCH CreateMessage(inboxId: event.inboxId, body: \"".self::HOW_IT_WORKS."\")\nEND\n";

        $this->dispatch(
            new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'How it works', source: $source)),
        );

        $inbox = $this->domain(InboxesApi::class)->create(label: 'New', members: [$starter, $member]);

        $this->domain(InboxesApi::class)->send($inbox->id, self::SAMPLE_TASK);

        $this->assertSame([self::HOW_IT_WORKS], $this->bodiesWrittenBy($inbox->id, JournalActor::ID));
        $this->assertNotContains(self::HOW_IT_WORKS, $this->bodiesWrittenBy($inbox->id, $starter->actorId()));
        $this->assertNotContains(self::HOW_IT_WORKS, $this->bodiesWrittenBy($inbox->id, $member->actorId()));
    }

    public function test_a_script_of_an_agent_does_nothing_for_others_until_a_user_approves_that_very_version(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $inbox = $this->domain(InboxesApi::class)->create(label: 'New', members: [$user, $agent]);
        $source = "USE Journal.Inboxes.Commands\nUSE Journal.Inboxes.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.User\n\nON MessageCreated AS event\n  REQUIRE event.authorId IS actor.id\n  DISPATCH CreateMessage(inboxId: event.inboxId, body: \"".self::HOW_IT_WORKS."\")\nEND\n";

        $script = $this->asActor($agent, fn (): ScriptResource => $this->dispatch(
            new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'In your name', source: $source)),
        ));

        $this->domain(InboxesApi::class)->send($inbox->id, self::SAMPLE_TASK);

        $this->assertSame([], $this->bodiesWrittenBy($inbox->id, JournalActor::ID));

        $approval = new ApproveScriptCommand($script->id);

        $this->asActor($agent, fn () => $this->assertThrows(fn () => $this->dispatch($approval), ScriptRefused::class));

        $this->dispatch($approval);
        $this->domain(InboxesApi::class)->send($inbox->id, self::SAMPLE_TASK);

        $this->assertSame([self::HOW_IT_WORKS], $this->bodiesWrittenBy($inbox->id, JournalActor::ID));

        $changed = UpdateScriptData::new(source: str_replace('Tasks go', 'All tasks go', $source));

        $this->asActor($agent, fn () => $this->dispatch(
            new UpdateScriptCommand($script->id, None::create(), $changed),
        ));

        $this->domain(InboxesApi::class)->send($inbox->id, self::SAMPLE_TASK);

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

        $inbox = $this->domain(InboxesApi::class)->create(label: 'Team', members: [$user, $colleague]);

        $this->asActor(
            $colleague,
            fn () => $this->domain(InboxesApi::class)->send($inbox->id, self::SAMPLE_TASK),
        );

        $this->assertSame([], $this->notificationsCreated());
    }

    public function test_a_redirect_moves_the_page_the_user_has_open_to_the_chat_of_the_message(): void
    {
        Event::fake([ScriptPageOpened::class]);

        $user = $this->actor();
        $colleague = $this->newActor();

        $this->dispatch(
            new CreateScriptCommand(
                None::create(),
                CreateScriptData::new(name: 'Go there', source: self::REDIRECT_SCRIPT),
            ),
        );

        $inbox = $this->domain(InboxesApi::class)->create(label: 'Team', members: [$user, $colleague]);

        $this->asActor(
            $colleague,
            fn () => $this->domain(InboxesApi::class)->send($inbox->id, self::SAMPLE_TASK),
        );

        $address = route('chats.show', $inbox->id);

        Event::assertDispatched(ScriptPageOpened::class, fn (
            ScriptPageOpened $opened,
        ): bool => $opened->userId === $user->actorId()
            && $opened->address === $address);
    }

    public function test_a_redirect_to_a_chat_the_user_is_not_in_opens_nothing(): void
    {
        Event::fake([ScriptPageOpened::class]);

        $this->actor();

        $colleague = $this->newActor();
        $outsider = $this->newActor();

        $this->dispatch(
            new CreateScriptCommand(
                None::create(),
                CreateScriptData::new(name: 'Go there', source: self::REDIRECT_SCRIPT),
            ),
        );

        $inbox = $this->domain(InboxesApi::class)->create(label: 'Other', members: [$colleague, $outsider]);

        $this->asActor(
            $colleague,
            fn () => $this->domain(InboxesApi::class)->send($inbox->id, self::SAMPLE_TASK),
        );

        Event::assertNotDispatched(ScriptPageOpened::class);
    }

    public function test_a_message_of_the_writer_with_todo_is_refused_and_the_rest_are_sent(): void
    {
        $writer = $this->actor();
        $colleague = $this->newActor();
        $source = "USE Journal.Inboxes.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Me\n\nON CreateMessageRequested AS hook\n  IF hook.body CONTAINS \"TODO\"\n    DENY \"".self::UNFINISHED."\"\n  END\nEND\n";

        $this->dispatch(
            new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Finished messages', source: $source)),
        );

        $inbox = $this->domain(InboxesApi::class)->create(label: 'Team', members: [$writer, $colleague]);

        $unfinished = self::TODO_BODY;
        $finished = self::SAMPLE_TASK;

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
        $this->assertContains(self::SAMPLE_TASK, $this->bodiesWrittenBy($inbox->id, $writer->actorId()));
        $this->assertContains(self::TODO_BODY, $this->bodiesWrittenBy($inbox->id, $colleague->actorId()));
    }

    public function test_a_finished_plan_gives_everybody_its_line_and_only_agents_the_second(): void
    {
        $this->recordNotifications();

        $user = $this->actor();
        $agent = $this->agentActor();
        $source = "USE Journal.Plans.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.Any\n\nON PlanCompleted AS event\n  SEND \"Plan {event.number} is done.\"\n  IF actor.type IS Journal.Actors.Scope.Agent\n    SEND \"".self::TIDY_UP."\"\n  END\nEND\n";

        $this->dispatch(
            new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Plan done', source: $source)),
        );

        $plan = $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Release', brief: 'Ship it')));

        $this->dispatch(new UpdatePlanCommand($plan->id, UpdatePlanData::new(status: PlanStatus::Completed)));

        $done = "Plan {$plan->number} is done.";

        $call = new HookCall(
            'PreToolUse',
            [],
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $agentContext = $this->dispatch(new ListenHookCommand($agent->actorId(), $call))->context->getOrElse('');

        $this->assertContains($done, $this->notificationTextsFor($user->actorId()));
        $this->assertNotContains(self::TIDY_UP, $this->notificationTextsFor($user->actorId()));
        $this->assertStringContainsString($done, $agentContext);
        $this->assertStringContainsString(self::TIDY_UP, $agentContext);
    }

    public function test_agents_and_users_each_get_their_words_for_a_new_task(): void
    {
        $this->recordNotifications();

        $user = $this->actor();
        $agent = $this->agentActor();
        $source = "USE Journal.Tasks.Events\n\nLOCAL SCOPE Journal.Actors.Scope.Agent\nON TaskCreated AS event\n  REQUIRE event.authorId IS actor.id\n  SEND \"".self::AUTHOR_LINE."\"\nEND\n\nLOCAL SCOPE Journal.Actors.Scope.User\nON TaskCreated AS event\n  IF event.status IS Journal.Tasks.Enums.Status.Open\n    SEND \"".self::OPEN_LINE."\"\n  END\nEND\n";

        $this->dispatch(
            new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Task words', source: $source)),
        );

        $task = $this->asActor(
            $agent,
            fn () => $this->dispatch(
                new CreateTaskCommand(CreateTaskData::new(title: 'Write docs', brief: 'All of them')),
            ),
        );

        $call = new HookCall(
            'PreToolUse',
            [],
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $agentContext = $this->dispatch(new ListenHookCommand($agent->actorId(), $call))->context->getOrElse('');

        $authorLine = str_replace(['{event.number}', '{event.title}'], [
            (string) $task->number,
            $task->title,
        ], self::AUTHOR_LINE);

        $open = str_replace('{event.title}', $task->title, self::OPEN_LINE);

        $this->assertStringContainsString($authorLine, $agentContext);
        $this->assertContains($open, $this->notificationTextsFor($user->actorId()));
    }

    public function test_a_question_in_a_chat_gives_its_title_and_moves_the_page_to_that_chat(): void
    {
        $this->recordNotifications([ScriptPageOpened::class]);

        $user = $this->actor();
        $agent = $this->agentActor();

        $this->dispatch(
            new CreateScriptCommand(
                None::create(),
                CreateScriptData::new(name: 'Questions', source: self::QUESTION_SCRIPT),
            ),
        );

        $inbox = $this->domain(InboxesApi::class)->create(label: 'Team', members: [$user, $agent]);

        $this->workInRun($agent, $inbox->id);

        $this->asActor(
            $agent,
            fn () => $this->dispatch(
                new CreateQuestionCommand(CreateQuestionData::new(title: self::QUESTION_TITLE, context: 'Pick one')),
            ),
        );

        $address = route('chats.show', $inbox->id);

        $this->assertContains(self::QUESTION_TITLE, $this->notificationTextsFor($user->actorId()));

        Event::assertDispatched(
            ScriptPageOpened::class,
            fn (ScriptPageOpened $opened): bool => $opened->address === $address,
        );
    }

    public function test_a_question_outside_a_chat_starts_nothing(): void
    {
        $this->recordNotifications();

        $user = $this->actor();
        $agent = $this->agentActor();

        $this->dispatch(
            new CreateScriptCommand(
                None::create(),
                CreateScriptData::new(name: 'Questions', source: self::QUESTION_SCRIPT),
            ),
        );

        $this->asActor(
            $agent,
            fn () => $this->dispatch(
                new CreateQuestionCommand(CreateQuestionData::new(title: self::QUESTION_TITLE, context: 'Pick one')),
            ),
        );

        $this->assertNotContains(self::QUESTION_TITLE, $this->notificationTextsFor($user->actorId()));
    }

    #[TimeLimit(seconds: 10, reason: 'Two agents and their scripts write twenty messages before the chain stops.')]
    public function test_two_scripts_in_a_loop_stop_after_ten_and_the_writer_is_notified_once(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $this->recordNotifications();

        $writer = $this->actor();
        $first = $this->agentActor();
        $second = $this->agentActor();
        $source = "USE Journal.Inboxes.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON MessageCreated AS event\n  REQUIRE event.authorId IS NOT actor.id\n  DISPATCH Journal.Inboxes.Commands.CreateMessage(inboxId: event.inboxId, body: \"ping\")\nEND\n";

        $this->dispatch(new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Ping', source: $source)));

        $inbox = $this->domain(InboxesApi::class)->create(label: 'Echo', members: [$writer, $first, $second]);

        $this->domain(InboxesApi::class)->send($inbox->id, 'start');

        $this->assertCount(1 + ScriptChain::LIMIT * 2, $this->messagesIn($inbox->id));
        $this->assertCount(1, $this->notificationTextsFor($writer->actorId()));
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
        $source = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nLOCAL STORE runs AS counted = 0\n\nON ToolRequested AS hook\n  SET counted = counted + 1\n  SEND \"counted={counted}\"\nEND\n";

        $this->dispatch(new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Count', source: $source)));

        $call = new HookCall(
            'PreToolUse',
            [],
            ToolType::Shell,
            toolName: new Some('Bash'),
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
        $block = "ON ToolRequested AS hook\n  SET counted = counted + 1\n  SEND \"counted={counted}\"\nEND\n";
        $source = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nLOCAL STORE runs AS counted = 0\n\n{$block}\n{$block}";

        $this->dispatch(new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Count', source: $source)));

        $call = new HookCall(
            'PreToolUse',
            [],
            ToolType::Shell,
            toolName: new Some('Bash'),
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

        $haystack = $this->dispatch(new ListenHookCommand($agent->actorId(), $startCall))->context->getOrElse('');

        $this->assertStringContainsString(
            'reviews=2',
            $haystack,
        );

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

        $inbox = $this->domain(InboxesApi::class)->create(label: 'Private', members: [$user, $writer]);

        $this->asActor(
            $writer,
            fn () => $this->domain(InboxesApi::class)->send($inbox->id, self::SAMPLE_TASK),
        );

        $haystack = array_map(
            static fn (MessageContract $message): string => $message->body,
            $this->messagesIn($inbox->id),
        );

        $this->assertNotContains(
            self::SAMPLE_SEEN,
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

        $this->assertSame(self::SAMPLE_READ_THE_DIFF, $response->context->getOrElse(''));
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

        $this->assertNotSame(self::SAMPLE_READ_THE_DIFF, $response->context->getOrElse(''));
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

        $this->assertSame(self::SAMPLE_READ_THE_DIFF, $response->context->getOrElse(''));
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

        $this->assertSame(self::SAMPLE_READ_THE_DIFF, $response->context->getOrElse(''));
    }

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

        $this->assertSame(self::SAMPLE_READ_THE_DIFF, $response->context->getOrElse(''));
    }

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

    /**
     * Saves a script whose agent answers every message another wrote in its chat, once.
     */
    private function createReplyScript(): void
    {
        $source = "USE Journal.Inboxes.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON MessageCreated AS event\n  REQUIRE event.authorId IS NOT actor.id\n  REQUIRE event.body IS NOT \"".self::SAMPLE_SEEN."\"\n  DISPATCH Journal.Inboxes.Commands.CreateMessage(inboxId: event.inboxId, body: \"".self::SAMPLE_SEEN."\")\nEND\n";

        $this->dispatch(
            new CreateScriptCommand(
                None::create(),
                CreateScriptData::new(name: 'Answer each message', source: $source),
            ),
        );
    }
}
