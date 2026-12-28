<?php

declare(strict_types=1);

namespace Tests\Scripts;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Notifications\Tests\Support\ResolvesNotifications;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Scripts\Broadcasts\ScriptPageOpened;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\States\ScriptsRootState;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ScriptsRootState::class)]
final class ScriptsOnOtherDomainsTest extends EngineTestCase
{
    use ResolvesMessages;
    use ResolvesNotifications;
    use SeedsAccounts;
    use SeedsInbox;

    private const string TASK_TITLE = 'Answer it';

    private const string TIDY_UP = 'Tidy up your worktree.';

    private const string QUESTION_TITLE = 'Which database?';

    private const string QUESTION_SCRIPT = "USE Journal.Questions.Events\nUSE Journal.Chat.Pages\n\nGLOBAL SCOPE Journal.Actors.Scope.User\n\nON QuestionCreated AS event\n  REQUIRE event.inboxId IS NOT EMPTY\n  SEND \"{event.title}\"\n  REDIRECT Chat event.inboxId\nEND\n";

    private const string AUTHOR_LINE = 'Task {event.number} is yours: {event.title}.';

    private const string OPEN_LINE = 'An open task: {event.title}.';

    private const string REDIRECT_SCRIPT = "USE Journal.Inboxes.Events\nUSE Journal.Chat.Pages\n\nGLOBAL SCOPE Journal.Actors.Scope.Me\n\nON MessageCreated AS event\n  IF actor.type IS \"Journal.Actors.Scope.User\"\n    REDIRECT Chat event.inboxId\n  END\nEND\n";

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

        $inbox = $this->openInbox('Team', [$user, $colleague]);

        $this->asActor(
            $colleague,
            fn () => $this->domain(InboxesApi::class)->send($inbox->id, self::TASK_TITLE),
        );

        $address = route('chats.show', $inbox->id, absolute: false);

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

        $inbox = $this->openInbox('Other', [$colleague, $outsider]);

        $this->asActor(
            $colleague,
            fn () => $this->domain(InboxesApi::class)->send($inbox->id, self::TASK_TITLE),
        );

        Event::assertNotDispatched(ScriptPageOpened::class);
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

        $inbox = $this->openInbox('Team', [$user, $agent]);

        $this->workInRun($agent, $inbox->id);

        $this->asActor(
            $agent,
            fn () => $this->dispatch(
                new CreateQuestionCommand(CreateQuestionData::new(title: self::QUESTION_TITLE, context: 'Pick one')),
            ),
        );

        $address = route('chats.show', $inbox->id, absolute: false);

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
}
