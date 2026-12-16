<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\States;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Bus\Exceptions\CommandRefusedByState;
use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Drivers\Enums\FileChangeType;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordFileChanges\RecordFileChangesCommand;
use App\Engine\Sessions\Data\RecordFileChangesData;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use App\Engine\Testing\Attributes\StateTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\Models\Actor;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Domain\Notifications\Tests\Support\ResolvesNotifications;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\PlansApi;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\QuestionsApi;
use Domain\Scripts\Broadcasts\ScriptPageOpened;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Runs\ScriptChain;
use Domain\Scripts\ScriptsApi;
use Domain\Scripts\States\ScriptsRootState;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\TasksApi;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use PhpOption\None;
use PhpOption\Some;
use Tests\Support\TimeLimits\TimeLimit;

#[StateTest(ScriptsRootState::class)]
final class ScriptsRootStateTest extends EngineTestCase
{
    use ResolvesMessages;
    use ResolvesNotifications;
    use SeedsAccounts;

    /**
     * The sample read the diff.
     */
    private const string SAMPLE_READ_THE_DIFF = 'Read the diff.';

    /**
     * The sample task.
     */
    private const string SAMPLE_TASK = 'Answer it';

    /**
     * The sample seen.
     */
    private const string SAMPLE_SEEN = 'Seen.';

    /**
     * The run folder.
     */
    private const string RUN_FOLDER = '/workspace/shop';

    /**
     * The urgent script.
     */
    private const string URGENT_SCRIPT = 'Urgent';

    /**
     * The unfinished.
     */
    private const string UNFINISHED = 'There is still a TODO in your message.';

    /**
     * The tidy up.
     */
    private const string TIDY_UP = 'Tidy up your worktree.';

    /**
     * The question title.
     */
    private const string QUESTION_TITLE = 'Which database?';

    /**
     * The question script.
     */
    private const string QUESTION_SCRIPT = "USE Journal.Questions.Events\nUSE Journal.Chat.Pages\n\nGLOBAL SCOPE Journal.Actors.Scope.User\n\nON QuestionCreated AS event\n  REQUIRE event.inboxId IS NOT EMPTY\n  SEND \"{event.title}\"\n  REDIRECT Chat event.inboxId\nEND\n";

    /**
     * The author line.
     */
    private const string AUTHOR_LINE = 'Task {event.number} is yours: {event.title}.';

    /**
     * The open line.
     */
    private const string OPEN_LINE = 'An open task: {event.title}.';

    /**
     * The todo body.
     */
    private const string TODO_BODY = 'Fix the TODO first';

    /**
     * The redirect script.
     */
    private const string REDIRECT_SCRIPT = "USE Journal.Inboxes.Events\nUSE Journal.Chat.Pages\n\nGLOBAL SCOPE Journal.Actors.Scope.Me\n\nON MessageCreated AS event\n  IF actor.type IS \"Journal.Actors.Scope.User\"\n    REDIRECT Chat event.inboxId\n  END\nEND\n";

    /**
     * The urgent body.
     */
    private const string URGENT_BODY = 'This is urgent';

    /**
     * The how it works.
     */
    private const string HOW_IT_WORKS = 'Tasks go in the plan, questions go here.';

    /**
     * The look again.
     */
    private const string LOOK_AGAIN = 'Read {file} once more before you stop.';

    public function test_a_saved_script_returns_an_agent_s_hook(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $source = "GLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON Journal.Agents.Hooks.PromptSubmitted AS hook\n  IF hook.prompt IS \"review\"\n    SEND \"Read the diff.\"\n  END\nEND\n";

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from(['name' => 'Review', 'source' => $source]));

        $call = new HookCall('UserPromptSubmit', '', None::create(), ['prompt' => 'review'], ToolType::Other, None::create());

        $response = $this->dispatch(new ListenHookCommand($agent->getKey(), $call));

        $this->assertSame(self::SAMPLE_READ_THE_DIFF, $response->context);
    }

    public function test_every_hook_of_an_agent_runs_the_handlers_that_wait_for_it(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $programHooks = array_filter(HookType::cases(), static fn (HookType $hookType): bool => $hookType->isNot(HookType::WakeRequested));

        foreach ($programHooks as $hookType) {
            $source = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON {$hookType->name} AS hook\n  SEND \"{$hookType->name}\"\nEND\n";
            $data = CreateScriptData::from(['name' => $hookType->name, 'source' => $source]);

            $this->domain(ScriptsApi::class)->create($data);
        }

        $given = '';

        foreach ($programHooks as $hookType) {
            $callCall = new HookCall($hookType->value, 'Bash', None::create(), [], ToolType::Other, None::create());
            $response = $this->dispatch(new ListenHookCommand($agent->getKey(), $callCall));
            $given .= $response->context.$response->reason->getOrElse('');
        }

        $nextCall = new HookCall(HookType::ToolRequested->value, 'Bash', None::create(), [], ToolType::Other, None::create());
        $given .= $this->dispatch(new ListenHookCommand($agent->getKey(), $nextCall))->context;

        foreach ($programHooks as $hookType) {
            $this->assertStringContainsString($hookType->name, $given, $hookType->name);
        }
    }

    public function test_a_message_in_a_chat_of_the_agent_runs_its_handler_as_the_agent(): void
    {
        $user = $this->actor();
        $writer = $this->agentActor();
        $reader = $this->agentActor();

        $this->createReplyScript();

        $inbox = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Handover']), [
            $user,
            $writer,
            $reader,
        ]);

        $data = CreateMessageData::from(['body' => self::SAMPLE_TASK]);

        $this->asActor($writer, fn () => $this->domain(InboxesApi::class)->createMessage($inbox->id, $data));

        $this->assertSame([self::SAMPLE_SEEN], $this->bodiesWrittenBy($inbox->id, $reader->getKey()));
        $this->assertNotContains(self::SAMPLE_SEEN, $this->bodiesWrittenBy($inbox->id, $writer->getKey()));
    }

    public function test_a_send_on_a_message_reaches_the_agent_once_at_its_next_tool_call(): void
    {
        Bus::fake([ReplyToMessage::class]);

        $user = $this->actor();
        $reader = $this->agentActor();
        $source = "USE Journal.Inboxes.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON MessageCreated AS event\n  REQUIRE event.authorId IS NOT actor.id\n  SEND \"".self::SAMPLE_SEEN."\"\nEND\n";

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from([
            'name' => 'Tell of each message',
            'source' => $source,
        ]));

        $inbox = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Handover']), [
            $user,
            $reader,
        ]);

        $this->domain(InboxesApi::class)->createMessage($inbox->id, CreateMessageData::from(['body' => self::SAMPLE_TASK]));

        $call = new HookCall('PreToolUse', 'Bash', None::create(), [], ToolType::Shell, None::create());
        $firstContext = $this->dispatch(new ListenHookCommand($reader->getKey(), $call))->context;
        $nextContext = $this->dispatch(new ListenHookCommand($reader->getKey(), $call))->context;

        $this->assertSame(1, substr_count($firstContext, self::SAMPLE_SEEN));
        $this->assertStringNotContainsString(self::SAMPLE_SEEN, $nextContext);
    }

    public function test_the_third_stop_of_an_agent_requests_a_handover_while_another_agent_counts_apart(): void
    {
        $this->actor();

        $first = $this->agentActor();
        $second = $this->agentActor();
        $source = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nACTOR STORE stops = 0\n\nON StopRequested AS hook\n  SET stops = stops + 1\n  IF stops IS 3\n    SEND \"".self::SAMPLE_SEEN."\"\n  END\nEND\n";

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from(['name' => 'Third stop', 'source' => $source]));

        $call = new HookCall('Stop', '', None::create(), [], ToolType::Other, None::create());

        $firstStops = [
            $this->dispatch(new ListenHookCommand($first->getKey(), $call)),
            $this->dispatch(new ListenHookCommand($first->getKey(), $call)),
            $this->dispatch(new ListenHookCommand($first->getKey(), $call)),
        ];

        $this->dispatch(new ListenHookCommand($second->getKey(), $call));

        $this->assertNotSame(HookDecision::Deny, $firstStops[1]->decision);
        $this->assertSame(HookDecision::Deny, $firstStops[2]->decision);

        $this->assertDatabaseHas('script_store_values', [
            'actor_id' => $first->getKey(),
            'name' => 'stops',
            'value' => '{"value":3}',
        ]);

        $this->assertDatabaseHas('script_store_values', [
            'actor_id' => $second->getKey(),
            'name' => 'stops',
            'value' => '{"value":1}',
        ]);
    }

    public function test_an_urgent_message_gives_the_writer_of_a_me_script_one_notice_and_nobody_else(): void
    {
        $this->recordNotifications();

        $writer = $this->actor();
        $colleague = $this->newActor();
        $outsider = $this->newActor();
        $source = "USE Journal.Inboxes.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.Me\n\nON MessageCreated AS event\n  IF event.body CONTAINS \"urgent\"\n    SEND \"Urgent: {event.body}\"\n  END\nEND\n";

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from([
            'name' => self::URGENT_SCRIPT,
            'source' => $source,
        ]));

        $shared = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Team']), [
            $writer,
            $colleague,
        ]);

        $elsewhere = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Other']), [
            $colleague,
            $outsider,
        ]);

        $urgent = CreateMessageData::from(['body' => self::URGENT_BODY]);

        $this->asActor($colleague, fn () => $this->domain(InboxesApi::class)->createMessage($shared->id, $urgent));
        $this->asActor($colleague, fn () => $this->domain(InboxesApi::class)->createMessage($elsewhere->id, $urgent));

        $notifications = $this->notificationsCreated();

        $this->assertCount(1, $notifications);
        $this->assertSame($writer->getKey(), $notifications[0]->recipient);
        $this->assertSame(self::URGENT_SCRIPT, $notifications[0]->title);
    }

    public function test_the_first_message_of_a_new_chat_is_followed_by_its_line_from_the_user_who_wrote_it(): void
    {
        $starter = $this->actor();
        $member = $this->newActor();
        $source = "USE Journal.Inboxes.Commands\nUSE Journal.Inboxes.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.User\n\nON MessageCreated AS event\n  REQUIRE event.number IS 1\n  REQUIRE event.authorId IS actor.id\n  DISPATCH CreateMessage(inboxId: event.inboxId, body: \"".self::HOW_IT_WORKS."\")\nEND\n";

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from([
            'name' => 'How it works',
            'source' => $source,
        ]));

        $inbox = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'New']), [
            $starter,
            $member,
        ]);

        $first = CreateMessageData::from(['body' => self::SAMPLE_TASK]);

        $this->domain(InboxesApi::class)->createMessage($inbox->id, $first);

        $this->assertContains(self::HOW_IT_WORKS, $this->bodiesWrittenBy($inbox->id, $starter->getKey()));
        $this->assertNotContains(self::HOW_IT_WORKS, $this->bodiesWrittenBy($inbox->id, $member->getKey()));
    }

    public function test_a_script_for_agents_never_sends_a_user_a_notice(): void
    {
        $this->recordNotifications();

        $user = $this->actor();
        $colleague = $this->newActor();
        $source = "USE Journal.Inboxes.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON MessageCreated AS event\n  SEND \"Seen\"\nEND\n";

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from([
            'name' => 'Agents only',
            'source' => $source,
        ]));

        $inbox = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Team']), [
            $user,
            $colleague,
        ]);

        $message = CreateMessageData::from(['body' => self::SAMPLE_TASK]);

        $this->asActor($colleague, fn () => $this->domain(InboxesApi::class)->createMessage($inbox->id, $message));

        $this->assertSame([], $this->notificationsCreated());
    }

    public function test_a_redirect_moves_the_page_the_user_has_open_to_the_chat_of_the_message(): void
    {
        Event::fake([ScriptPageOpened::class]);

        $user = $this->actor();
        $colleague = $this->newActor();

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from([
            'name' => 'Go there',
            'source' => self::REDIRECT_SCRIPT,
        ]));

        $inbox = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Team']), [
            $user,
            $colleague,
        ]);

        $message = CreateMessageData::from(['body' => self::SAMPLE_TASK]);

        $this->asActor($colleague, fn () => $this->domain(InboxesApi::class)->createMessage($inbox->id, $message));

        $address = route('chats.show', $inbox->id);

        Event::assertDispatched(ScriptPageOpened::class, fn (ScriptPageOpened $opened): bool => $opened->userId === $user->getKey()
            && $opened->address === $address);
    }

    public function test_a_redirect_to_a_chat_the_user_is_not_in_opens_nothing(): void
    {
        Event::fake([ScriptPageOpened::class]);

        $this->actor();

        $colleague = $this->newActor();
        $outsider = $this->newActor();

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from([
            'name' => 'Go there',
            'source' => self::REDIRECT_SCRIPT,
        ]));

        $inbox = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Other']), [
            $colleague,
            $outsider,
        ]);

        $message = CreateMessageData::from(['body' => self::SAMPLE_TASK]);

        $this->asActor($colleague, fn () => $this->domain(InboxesApi::class)->createMessage($inbox->id, $message));

        Event::assertNotDispatched(ScriptPageOpened::class);
    }

    public function test_a_message_of_the_writer_with_todo_is_refused_and_the_rest_are_sent(): void
    {
        $writer = $this->actor();
        $colleague = $this->newActor();
        $source = "USE Journal.Inboxes.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Me\n\nON CreateMessageRequested AS hook\n  IF hook.body CONTAINS \"TODO\"\n    DENY \"".self::UNFINISHED."\"\n  END\nEND\n";

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from([
            'name' => 'Finished messages',
            'source' => $source,
        ]));

        $inbox = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Team']), [
            $writer,
            $colleague,
        ]);

        $unfinished = CreateMessageData::from(['body' => self::TODO_BODY]);
        $finished = CreateMessageData::from(['body' => self::SAMPLE_TASK]);

        $refusal = null;

        try {
            $this->domain(InboxesApi::class)->createMessage($inbox->id, $unfinished);
        } catch (CommandRefusedByState $refused) {
            $refusal = $refused;
        }

        $this->domain(InboxesApi::class)->createMessage($inbox->id, $finished);
        $this->asActor($colleague, fn () => $this->domain(InboxesApi::class)->createMessage($inbox->id, $unfinished));

        $this->assertSame(self::UNFINISHED, $refusal?->getMessage());
        $this->assertNotContains(self::TODO_BODY, $this->bodiesWrittenBy($inbox->id, $writer->getKey()));
        $this->assertContains(self::SAMPLE_TASK, $this->bodiesWrittenBy($inbox->id, $writer->getKey()));
        $this->assertContains(self::TODO_BODY, $this->bodiesWrittenBy($inbox->id, $colleague->getKey()));
    }

    public function test_a_finished_plan_gives_everybody_its_line_and_only_agents_the_second(): void
    {
        $this->recordNotifications();

        $user = $this->actor();
        $agent = $this->agentActor();
        $source = "USE Journal.Plans.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.Any\n\nON PlanCompleted AS event\n  SEND \"Plan {event.number} is done.\"\n  IF actor.type IS Journal.Actors.Scope.Agent\n    SEND \"".self::TIDY_UP."\"\n  END\nEND\n";

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from(['name' => 'Plan done', 'source' => $source]));

        $plan = $this->domain(PlansApi::class)->create(CreatePlanData::from([
            'title' => 'Release',
            'brief' => 'Ship it',
        ]));

        $this->domain(PlansApi::class)->update($plan->id, UpdatePlanData::from(['status' => PlanStatus::Started]));
        $this->domain(PlansApi::class)->update($plan->id, UpdatePlanData::from(['status' => PlanStatus::Completed]));

        $done = "Plan {$plan->number} is done.";
        $call = new HookCall('PreToolUse', 'Bash', None::create(), [], ToolType::Shell, None::create());
        $agentContext = $this->dispatch(new ListenHookCommand($agent->getKey(), $call))->context;

        $this->assertContains($done, $this->notificationTextsFor($user->getKey()));
        $this->assertNotContains(self::TIDY_UP, $this->notificationTextsFor($user->getKey()));
        $this->assertStringContainsString($done, $agentContext);
        $this->assertStringContainsString(self::TIDY_UP, $agentContext);
    }

    public function test_agents_and_users_each_get_their_words_for_a_new_task(): void
    {
        $this->recordNotifications();

        $user = $this->actor();
        $agent = $this->agentActor();
        $source = "USE Journal.Tasks.Events\n\nLOCAL SCOPE Journal.Actors.Scope.Agent\nON TaskCreated AS event\n  REQUIRE event.authorId IS actor.id\n  SEND \"".self::AUTHOR_LINE."\"\nEND\n\nLOCAL SCOPE Journal.Actors.Scope.User\nON TaskCreated AS event\n  IF event.status IS Journal.Tasks.Enums.Status.Open\n    SEND \"".self::OPEN_LINE."\"\n  END\nEND\n";

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from(['name' => 'Task words', 'source' => $source]));

        $task = $this->asActor($agent, fn () => $this->domain(TasksApi::class)->create(CreateTaskData::from([
            'title' => 'Write docs',
            'brief' => 'All of them',
        ])));

        $call = new HookCall('PreToolUse', 'Bash', None::create(), [], ToolType::Shell, None::create());
        $agentContext = $this->dispatch(new ListenHookCommand($agent->getKey(), $call))->context;

        $authorLine = str_replace([
            '{event.number}',
            '{event.title}',
        ], [
            (string) $task->number,
            $task->title,
        ], self::AUTHOR_LINE);

        $open = str_replace('{event.title}', $task->title, self::OPEN_LINE);

        $this->assertStringContainsString($authorLine, $agentContext);
        $this->assertContains($open, $this->notificationTextsFor($user->getKey()));
    }

    public function test_a_question_in_a_chat_gives_its_title_and_moves_the_page_to_that_chat(): void
    {
        $this->recordNotifications([ScriptPageOpened::class]);

        $user = $this->actor();
        $agent = $this->agentActor();

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from([
            'name' => 'Questions',
            'source' => self::QUESTION_SCRIPT,
        ]));

        $inbox = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Team']), [$user, $agent]);

        $this->workInRun($agent, InboxSubject::of($inbox->id));

        $this->asActor($agent, fn () => $this->domain(QuestionsApi::class)->create(CreateQuestionData::from([
            'title' => self::QUESTION_TITLE,
            'context' => 'Pick one',
        ])));

        $address = route('chats.show', $inbox->id);

        $this->assertContains(self::QUESTION_TITLE, $this->notificationTextsFor($user->getKey()));
        Event::assertDispatched(ScriptPageOpened::class, fn (ScriptPageOpened $opened): bool => $opened->address === $address);
    }

    public function test_a_question_outside_a_chat_starts_nothing(): void
    {
        $this->recordNotifications();

        $user = $this->actor();
        $agent = $this->agentActor();

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from([
            'name' => 'Questions',
            'source' => self::QUESTION_SCRIPT,
        ]));

        $this->asActor($agent, fn () => $this->domain(QuestionsApi::class)->create(CreateQuestionData::from([
            'title' => self::QUESTION_TITLE,
            'context' => 'Pick one',
        ])));

        $this->assertNotContains(self::QUESTION_TITLE, $this->notificationTextsFor($user->getKey()));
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

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from(['name' => 'Ping', 'source' => $source]));

        $inbox = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Echo']), [
            $writer,
            $first,
            $second,
        ]);

        $this->domain(InboxesApi::class)->createMessage($inbox->id, CreateMessageData::from(['body' => 'start']));

        $this->assertCount(1 + ScriptChain::LIMIT * 2, $this->messagesIn($inbox->id));
        $this->assertCount(1, $this->notificationTextsFor($writer->getKey()));
    }

    public function test_a_user_gets_the_scripts_root_alone_while_an_agent_keeps_its_roots(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();

        $this->assertDatabaseHas('actor_frames', ['actor_id' => $user->getKey(), 'type' => 'scripts.root']);
        $this->assertDatabaseMissing('actor_frames', ['actor_id' => $user->getKey(), 'type' => 'agents.messages']);
        $this->assertDatabaseMissing('actor_frames', ['actor_id' => $user->getKey(), 'type' => 'tasks.root']);
        $this->assertDatabaseHas('actor_frames', ['actor_id' => $agent->getKey(), 'type' => 'scripts.root']);
        $this->assertDatabaseHas('actor_frames', ['actor_id' => $agent->getKey(), 'type' => 'agents.messages']);
    }

    public function test_a_stop_names_each_php_file_the_agent_changed_outside_vendor(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $source = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON StopRequested AS hook\n  FOR EACH file IN hook.changedFiles\n    IF file ENDS WITH \".php\" AND NOT (file STARTS WITH \"vendor/\")\n      SEND \"".self::LOOK_AGAIN."\"\n    END\n  END\nEND\n";

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from(['name' => 'Look again', 'source' => $source]));

        $runId = $this->openRunOf($agent);

        $changes = [
            $this->changedFile(self::RUN_FOLDER.'/app/Order.php'),
            $this->changedFile(self::RUN_FOLDER.'/vendor/acme/Lib.php'),
            $this->changedFile(self::RUN_FOLDER.'/app/Invoice.php'),
            $this->changedFile(self::RUN_FOLDER.'/notes.md'),
        ];

        $this->dispatch(new RecordFileChangesCommand($runId, RecordFileChangesData::from(['changes' => $changes])));

        $response = $this->dispatch(new ListenHookCommand($agent->getKey(), $this->stopCall()));
        $given = $response->context.$response->reason->getOrElse('');

        $orderLine = str_replace('{file}', 'app/Order.php', self::LOOK_AGAIN);
        $invoiceLine = str_replace('{file}', 'app/Invoice.php', self::LOOK_AGAIN);

        $this->assertStringContainsString($orderLine, $given);
        $this->assertStringContainsString($invoiceLine, $given);
        $this->assertStringNotContainsString('vendor/', $given);
        $this->assertStringNotContainsString('notes.md', $given);
    }

    public function test_a_stop_without_changed_files_sends_nothing(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $source = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON StopRequested AS hook\n  FOR EACH file IN hook.changedFiles\n    SEND \"".self::LOOK_AGAIN."\"\n  END\nEND\n";

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from(['name' => 'Look again', 'source' => $source]));

        $this->openRunOf($agent);

        $response = $this->dispatch(new ListenHookCommand($agent->getKey(), $this->stopCall()));

        $this->assertNotSame(HookDecision::Deny, $response->decision);
        $this->assertSame('', $response->context);
    }

    public function test_new_review_clears_the_count_of_that_agent_while_another_agent_keeps_its_count(): void
    {
        $this->actor();

        $first = $this->agentActor();
        $second = $this->agentActor();
        $source = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nACTOR STORE stops = 0\n\nON StopRequested AS hook\n  SET stops = stops + 1\nEND\n\nON PromptSubmitted AS hook\n  REQUIRE hook.prompt IS \"new review\"\n  CLEAR ACTOR STORE stops\n  SEND \"stops={stops}\"\nEND\n";

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from(['name' => 'Third stop', 'source' => $source]));

        $stopCall = new HookCall('Stop', '', None::create(), [], ToolType::Other, None::create());
        $newCall = new HookCall('UserPromptSubmit', '', None::create(), ['prompt' => 'new review'], ToolType::Other, None::create());

        $this->dispatch(new ListenHookCommand($first->getKey(), $stopCall));
        $this->dispatch(new ListenHookCommand($second->getKey(), $stopCall));

        $cleared = $this->dispatch(new ListenHookCommand($first->getKey(), $newCall));

        $this->assertStringContainsString('stops=0', $cleared->context);
        $this->assertDatabaseMissing('script_store_values', ['actor_id' => $first->getKey(), 'name' => 'stops']);

        $this->assertDatabaseHas('script_store_values', [
            'actor_id' => $second->getKey(),
            'name' => 'stops',
            'value' => '{"value":1}',
        ]);
    }

    public function test_a_clear_then_a_set_in_one_block_ends_with_the_set(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $source = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nGLOBAL STORE reviews = 0\n\nON ToolRequested AS hook\n  SET reviews = reviews + 5\n  CLEAR GLOBAL STORE reviews\n  SET reviews = reviews + 1\nEND\n";

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from(['name' => 'Reviews', 'source' => $source]));

        $call = new HookCall('PreToolUse', 'Bash', None::create(), [], ToolType::Shell, None::create());

        $this->dispatch(new ListenHookCommand($agent->getKey(), $call));

        $this->assertDatabaseHas('script_store_values', [
            'script_id' => '',
            'name' => 'reviews',
            'value' => '{"value":1}',
        ]);
    }

    public function test_a_local_store_counts_every_run_of_the_script_and_a_later_line_reads_what_set_wrote(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $source = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nLOCAL STORE runs AS counted = 0\n\nON ToolRequested AS hook\n  SET counted = counted + 1\n  SEND \"counted={counted}\"\nEND\n";

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from(['name' => 'Count', 'source' => $source]));

        $call = new HookCall('PreToolUse', 'Bash', None::create(), [], ToolType::Shell, None::create());

        $this->dispatch(new ListenHookCommand($agent->getKey(), $call));

        $second = $this->dispatch(new ListenHookCommand($agent->getKey(), $call));

        $this->assertStringContainsString('counted=2', $second->context);
        $this->assertDatabaseHas('script_store_values', ['actor_id' => '', 'name' => 'runs', 'value' => '{"value":2}']);
    }

    public function test_two_blocks_on_one_event_both_count(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $block = "ON ToolRequested AS hook\n  SET counted = counted + 1\n  SEND \"counted={counted}\"\nEND\n";
        $source = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nLOCAL STORE runs AS counted = 0\n\n{$block}\n{$block}";

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from(['name' => 'Count', 'source' => $source]));

        $call = new HookCall('PreToolUse', 'Bash', None::create(), [], ToolType::Shell, None::create());

        $response = $this->dispatch(new ListenHookCommand($agent->getKey(), $call));

        $this->assertStringContainsString('counted=2', $response->context);
        $this->assertDatabaseHas('script_store_values', ['actor_id' => '', 'name' => 'runs', 'value' => '{"value":2}']);
    }

    public function test_a_second_script_reads_the_count_of_a_shared_store_the_first_one_made(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $counting = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nGLOBAL STORE reviews = 0\n\nON PromptSubmitted AS hook\n  REQUIRE hook.prompt IS NOT EMPTY\n  IF hook.prompt CONTAINS \"review\"\n    SET reviews = reviews + 1\n  END\nEND\n";
        $reading = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nGLOBAL STORE reviews = 0\n\nON SessionStarted AS hook\n  IF reviews > 1\n    SEND \"reviews={reviews}\"\n  END\nEND\n";

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from(['name' => 'Counting', 'source' => $counting]));
        $this->domain(ScriptsApi::class)->create(CreateScriptData::from(['name' => 'Reading', 'source' => $reading]));

        $promptCall = new HookCall('UserPromptSubmit', '', None::create(), ['prompt' => 'a review please'], ToolType::Other, None::create());

        $this->dispatch(new ListenHookCommand($agent->getKey(), $promptCall));
        $this->dispatch(new ListenHookCommand($agent->getKey(), $promptCall));

        $startCall = new HookCall('SessionStart', '', None::create(), [], ToolType::Other, None::create());

        $this->assertStringContainsString('reviews=2', $this->dispatch(new ListenHookCommand($agent->getKey(), $startCall))->context);
        $this->assertDatabaseHas('script_store_values', ['script_id' => '', 'actor_id' => '', 'name' => 'reviews']);
    }

    public function test_a_message_in_a_chat_the_agent_is_not_in_runs_nothing(): void
    {
        $user = $this->actor();
        $writer = $this->agentActor();

        $this->agentActor();

        $this->createReplyScript();

        $inbox = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Private']), [
            $user,
            $writer,
        ]);

        $data = CreateMessageData::from(['body' => self::SAMPLE_TASK]);

        $this->asActor($writer, fn () => $this->domain(InboxesApi::class)->createMessage($inbox->id, $data));

        $this->assertNotContains(self::SAMPLE_SEEN, array_map(static fn (Message $message): string => $message->body, $this->messagesIn($inbox->id)));
    }

    public function test_a_command_the_journal_refuses_never_breaks_the_hook(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $source = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON PromptSubmitted AS hook\n  DISPATCH Journal.Inboxes.Commands.CreateMessage(inboxId: \"01ARZ3NDEKTSV4RRFFQ69G5FAV\", body: \"x\")\n  SEND \"Read the diff.\"\nEND\n";

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from(['name' => 'Refused', 'source' => $source]));

        $call = new HookCall('UserPromptSubmit', '', None::create(), ['prompt' => 'go'], ToolType::Other, None::create());
        $response = $this->dispatch(new ListenHookCommand($agent->getKey(), $call));

        $this->assertSame(self::SAMPLE_READ_THE_DIFF, $response->context);
    }

    public function test_a_script_without_a_scope_runs_for_nobody(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $source = "ON Journal.Agents.Hooks.PromptSubmitted AS hook\n  SEND \"Read the diff.\"\nEND\n";

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from(['name' => 'Nobody', 'source' => $source]));

        $call = new HookCall('UserPromptSubmit', '', None::create(), ['prompt' => 'review'], ToolType::Other, None::create());
        $response = $this->dispatch(new ListenHookCommand($agent->getKey(), $call));

        $this->assertNotSame(self::SAMPLE_READ_THE_DIFF, $response->context);
    }

    public function test_a_local_scope_lets_one_handler_run_where_the_script_names_none(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $source = "USE Journal.Agents.Hooks\nUSE Journal.Actors.Scope\n\nLOCAL SCOPE Agent\nON PromptSubmitted AS hook\n  SEND \"Read the diff.\"\nEND\n";

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from(['name' => 'Local', 'source' => $source]));

        $call = new HookCall('UserPromptSubmit', '', None::create(), ['prompt' => 'review'], ToolType::Other, None::create());
        $response = $this->dispatch(new ListenHookCommand($agent->getKey(), $call));

        $this->assertSame(self::SAMPLE_READ_THE_DIFF, $response->context);
    }

    public function test_a_handler_reads_the_actor_it_runs_for(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $source = "GLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON Journal.Agents.Hooks.PromptSubmitted AS hook\n  IF actor.type IS \"Journal.Actors.Scope.Agent\" AND actor.id IS \"{$agent->getKey()}\"\n    SEND \"Read the diff.\"\n  END\nEND\n";

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from(['name' => 'Actor', 'source' => $source]));

        $call = new HookCall('UserPromptSubmit', '', None::create(), ['prompt' => 'review'], ToolType::Other, None::create());
        $response = $this->dispatch(new ListenHookCommand($agent->getKey(), $call));

        $this->assertSame(self::SAMPLE_READ_THE_DIFF, $response->context);
    }

    public function test_a_line_sent_at_a_stop_refuses_the_stop_once_a_turn(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $source = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON StopRequested AS hook\n  SEND \"Name the tests you ran.\"\nEND\n";

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from(['name' => 'Tests', 'source' => $source]));

        $call = new HookCall('Stop', '', None::create(), [], ToolType::Other, None::create());
        $first = $this->dispatch(new ListenHookCommand($agent->getKey(), $call));
        $second = $this->dispatch(new ListenHookCommand($agent->getKey(), $call));

        $this->assertSame(HookDecision::Deny, $first->decision);
        $this->assertNotSame(HookDecision::Deny, $second->decision);
    }

    public function test_a_saved_script_without_its_compiled_version_does_not_run_and_others_still_do(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $good = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON PromptSubmitted AS hook\n  SEND \"Read the diff.\"\nEND\n";
        $old = $this->domain(ScriptsApi::class)->create(CreateScriptData::from(['name' => 'Old', 'source' => $good]));

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from(['name' => 'Good', 'source' => $good]));

        DB::table('script_revisions')->where('script_id', $old->id)->update(['compiled' => null]);

        $call = new HookCall('UserPromptSubmit', '', None::create(), ['prompt' => 'go'], ToolType::Other, None::create());
        $response = $this->dispatch(new ListenHookCommand($agent->getKey(), $call));

        $this->assertSame(self::SAMPLE_READ_THE_DIFF, $response->context);
    }

    /**
     * Saves a script whose agent answers every message another wrote in its chat, once.
     */
    private function createReplyScript(): void
    {
        $source = "USE Journal.Inboxes.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON MessageCreated AS event\n  REQUIRE event.authorId IS NOT actor.id\n  REQUIRE event.body IS NOT \"".self::SAMPLE_SEEN."\"\n  DISPATCH Journal.Inboxes.Commands.CreateMessage(inboxId: event.inboxId, body: \"".self::SAMPLE_SEEN."\")\nEND\n";

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from([
            'name' => 'Answer each message',
            'source' => $source,
        ]));
    }

    /**
     * Opens a run of the agent in the run folder, and gives its id.
     */
    private function openRunOf(Actor $agent): string
    {
        $workingFolder = new Some(self::RUN_FOLDER);
        $command = new CreateDriverRunCommand($agent->getKey(), 'stop', DriverRun::hashOf('token'), StreamJsonDriver::class, $workingFolder);

        return $this->dispatch($command)->id;
    }

    /**
     * A one-line change of the file at the path.
     */
    private function changedFile(string $path): FileChangeData
    {
        return new FileChangeData($path, FileChangeType::Update, 1, 1, []);
    }

    /**
     * The hook call of an agent that wants to stop.
     */
    private function stopCall(): HookCall
    {
        return new HookCall(
            'Stop',
            '',
            None::create(),
            [],
            ToolType::Other,
            None::create(),
        );
    }
}
