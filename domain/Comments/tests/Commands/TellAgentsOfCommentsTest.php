<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Models;
use App\Engine\Options\Some;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Commands\TellAgentsOfComments\TellAgentsOfCommentsCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Resources\CommentResource;
use Domain\Comments\Tests\Support\CommentsOnTask;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Resources\DocumentResource;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Tests\Support\StartsPlans;
use Domain\Tasks\Commands\AssignTask\AssignTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\AssignTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[CommandTest(TellAgentsOfCommentsCommand::class)]
final class TellAgentsOfCommentsTest extends EngineTestCase
{
    use CommentsOnTask;
    use SeedsInbox;
    use StartsPlans;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([StartWithNotice::class]);
    }

    public function test_an_agent_is_told_once_of_a_comment_on_a_task_it_made_and_started_in_its_chat(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $chat = $this->openInbox('Talk', $user, $agent);
        $record = $this->taskOf($agent);
        $comment = $this->commentOf($user, $record);

        $this->dispatch(new TellAgentsOfCommentsCommand($record));

        $this->assertSame([$agent->actorId()], $this->toldOf($comment));

        Queue::assertPushed(StartWithNotice::class, 1);

        Queue::assertPushed(StartWithNotice::class, fn (StartWithNotice $job): bool => $job->inboxId === $chat->id
            && $job->source === "comment:{$comment->id}");
    }

    public function test_the_agent_a_task_was_assigned_to_is_told(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $record = $this->taskOf($user);

        $this->dispatch(new AssignTaskCommand(Task::query()->sole()->id, AssignTaskData::new($agent->actorId())));

        $this->assertSame([$agent->actorId()], $this->toldOf($this->commentOf($user, $record)));
    }

    public function test_the_agent_who_owns_a_document_is_told(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $data = CreateDocumentData::new(title: 'Notes', abstract: 'Short.', body: 'Notes.');
        $command = new CreateDocumentCommand($data);
        $document = $this->asActor($agent, fn (): DocumentResource => $this->dispatch($command));

        $comment = $this->commentOf($user, "document:{$document->id}");

        $this->assertSame([$agent->actorId()], $this->toldOf($comment));
    }

    public function test_the_agent_of_a_chat_the_task_is_linked_to_is_told(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $record = $this->taskOf($user);

        $this->linkToChatOf($record, $user, $agent);

        $this->assertSame([$agent->actorId()], $this->toldOf($this->commentOf($user, $record)));
    }

    public function test_the_agent_of_a_chat_with_no_user_in_it_but_someone_unknown_is_not_told(): void
    {
        $user = $this->actor();
        $stranger = new Models\Actor();

        $stranger->name = 'Bolt';

        $stranger->save();

        $record = $this->taskOf($user);

        $this->linkToChatOf($record, $stranger, $this->agentActor());

        $this->assertSame([], $this->toldOf($this->commentOf($user, $record)));
    }

    public function test_an_agent_that_made_a_task_in_its_own_chat_is_told_only_once(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $record = $this->taskOf($agent);

        $this->linkToChatOf($record, $user, $agent);

        $this->assertSame([$agent->actorId()], $this->toldOf($this->commentOf($user, $record)));

        Queue::assertPushed(StartWithNotice::class, 1);
    }

    public function test_the_agent_a_user_talks_with_is_told_of_what_a_user_writes_on_the_work_of_an_agent_below(): void
    {
        $user = $this->actor();
        $main = $this->agentActor();
        $child = $this->agentActor();
        $below = $this->agentActor();

        $this->makeChildOf($child, $main);
        $this->makeChildOf($below, $child);
        $this->openInbox('Talk', $user, $main);

        $comment = $this->commentOf($user, $this->taskOf($below));

        $this->assertSame([$main->actorId()], $this->toldOf($comment));
        $this->assertStringContainsString('your subagent', $this->toolRequestOf($main)->context->getOrElse(''));
        $this->assertStringNotContainsString(
            "comment:{$comment->id}",
            $this->toolRequestOf($below)->context->getOrElse(''),
        );
    }

    public function test_one_agent_is_told_when_the_record_is_also_linked_to_the_chat_of_another(): void
    {
        $user = $this->actor();
        $holder = $this->agentActor();
        $record = $this->taskOf($holder);

        $this->linkToChatOf($record, $user, $this->agentActor());

        $this->assertSame([$holder->actorId()], $this->toldOf($this->commentOf($user, $record)));
    }

    public function test_nobody_is_told_of_what_another_agent_writes_on_the_work_of_a_child(): void
    {
        $child = $this->agentActor();

        $this->makeChildOf($child, $this->agentActor());

        $comment = $this->commentOf($this->agentActor(), $this->taskOf($child));

        $this->assertSame([], $this->toldOf($comment));
    }

    public function test_an_agent_is_not_told_of_its_own_comment(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $record = $this->taskOf($agent);

        $this->linkToChatOf($record, $user, $agent);

        $this->assertSame([], $this->toldOf($this->commentOf($agent, $record)));

        Queue::assertNotPushed(StartWithNotice::class);
    }

    public function test_the_comment_is_read_once_it_is_put_before_the_agent_at_its_next_tool(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $comment = $this->commentOf($user, $this->taskOf($agent), 'Leave out the old part.');

        $context = $this->toolRequestOf($agent)->context->getOrElse('');

        $this->assertStringContainsString("comment:{$comment->id}", $context);
        $this->assertStringContainsString('Leave out the old part.', $context);
        $this->assertTrue($this->receiptsOf($comment)->sole()->isRead());

        $this->assertStringNotContainsString(
            "comment:{$comment->id}",
            $this->toolRequestOf($agent)->context->getOrElse(''),
        );
    }

    public function test_an_agent_that_answered_is_told_of_what_a_user_writes_back(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $record = $this->taskOf($user);
        $start = $this->commentOf($agent, $record);

        $command = new CreateCommentCommand(CreateCommentData::new('Good idea.', $record), new Some($start->id));
        $answer = $this->asActor($user, fn (): CommentResource => $this->dispatch($command));

        $this->assertSame([$agent->actorId()], $this->toldOf($answer));
    }

    public function test_the_agent_that_gets_a_task_of_a_user_is_told_of_the_comments_on_it(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $record = $this->taskOf($user);
        $comment = $this->commentOf($user, $record);

        $this->assertSame([], $this->toldOf($comment));

        $this->dispatch(new AssignTaskCommand(Task::query()->sole()->id, AssignTaskData::new($agent->actorId())));

        $this->assertSame([$agent->actorId()], $this->toldOf($comment));
    }

    public function test_the_agent_that_works_on_a_task_of_a_plan_is_told_of_a_comment_on_the_plan(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();

        $this->taskOf($agent);

        $task = Task::query()->sole();
        $plan = $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Ship it', brief: 'Release it.')));

        $phase = $this->dispatch(
            new CreatePhaseCommand($plan->id, CreatePhaseData::new(title: 'Build', goal: 'It runs.')),
        );

        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $task->id));
        $this->approvePlan($plan->id);
        $this->dispatch(new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Started)));

        $this->assertSame([$agent->actorId()], $this->toldOf($this->commentOf($user, "plan:{$plan->id}")));
    }

    /**
     * Has the agent work for the other, as one it started does.
     */
    #[WritesRecords('an agent with a parent, which only a start with a driver makes')]
    private function makeChildOf(Actor $agent, Actor $main): void
    {
        $parentId = Agent::query()->forActor($main)->sole()->id;

        Agent::query()->forActor($agent)->sole()->forceFill(['parent_id' => $parentId])->saveQuietly();
    }

    /**
     * Links the record to a chat of the user with the agent, as naming it there does.
     */
    private function linkToChatOf(string $record, Actor $user, Actor $agent): void
    {
        $chat = $this->openInbox('Talk', $user, $agent);

        $this->dispatch(new CreateLinkCommand($record, "inbox:{$chat->id}"));
    }

    public function test_only_the_agent_that_wrote_a_message_is_told_of_a_comment_on_it(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', $user, $agent, $this->agentActor());
        $message = $this->asActor($agent, fn (): mixed => $inboxes->send($chat->id, 'I copy the files first.'));

        $comment = $this->commentOnMessage($user, $chat->id, $message->id);

        $this->assertSame([$agent->actorId()], $this->toldOf($comment));

        $context = $this->toolRequestOf($agent)->context->getOrElse('');

        $this->assertStringContainsString("comment:{$comment->id}", $context);
        $this->assertStringContainsString($message->id, $context);
    }

    public function test_the_agent_of_the_chat_is_told_of_a_comment_on_a_message_of_a_user(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', $user, $agent);
        $message = $inboxes->send($chat->id, 'Copy the files first.');

        $this->assertSame(
            [$agent->actorId()],
            $this->toldOf($this->commentOnMessage($user, $chat->id, $message->id)),
        );
    }
}
