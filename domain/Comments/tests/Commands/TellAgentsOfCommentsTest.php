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
use Domain\Comments\Tests\Support\CommentsOnBookmark;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(TellAgentsOfCommentsCommand::class)]
final class TellAgentsOfCommentsTest extends EngineTestCase
{
    use CommentsOnBookmark;
    use SeedsInbox;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([StartWithNotice::class]);
    }

    public function test_an_agent_is_told_once_of_a_comment_on_a_record_it_made(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $chat = $this->openInbox('Talk', $user, $agent);
        $record = $this->bookmarkOf($agent);
        $comment = $this->commentOf($user, $record);

        $this->dispatch(new TellAgentsOfCommentsCommand([$record]));

        $this->assertSame([$agent->actorId()], $this->toldOf($comment));

        Queue::assertPushed(StartWithNotice::class, 1);
        $this->assertSame($chat->id, AgentStart::query()->forActor($agent)->sole()->inbox_id);

        Queue::assertPushed(StartWithNotice::class, fn (StartWithNotice $job): bool => $job->inboxId === $chat->id
            && $job->source === "comment:{$comment->id}");
    }

    public function test_of_several_records_each_comment_reaches_its_agent_and_one_without_is_passed_over(): void
    {
        $user = $this->actor();
        $first = $this->agentActor();
        $second = $this->agentActor();

        $this->openInbox('One', $user, $first);
        $this->openInbox('Two', $user, $second);

        $records = [$this->bookmarkOf($first), $this->bookmarkOf($user), $this->bookmarkOf($second)];
        $one = $this->commentOf($user, $records[0]);
        $other = $this->commentOf($user, $records[2]);

        $this->dispatch(new TellAgentsOfCommentsCommand($records));

        $this->assertSame([$first->actorId()], $this->toldOf($one));
        $this->assertSame([$second->actorId()], $this->toldOf($other));
    }

    public function test_the_agent_of_a_chat_the_record_is_linked_to_is_told(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $record = $this->bookmarkOf($user);

        $this->linkToChatOf($record, $user, $agent);

        $this->assertSame([$agent->actorId()], $this->toldOf($this->commentOf($user, $record)));
    }

    public function test_the_agent_of_a_chat_with_no_user_in_it_but_someone_unknown_is_not_told(): void
    {
        $user = $this->actor();
        $stranger = new Models\Actor();

        $stranger->name = 'Bolt';

        $stranger->save();

        $record = $this->bookmarkOf($user);

        $this->linkToChatOf($record, $stranger, $this->agentActor());

        $this->assertSame([], $this->toldOf($this->commentOf($user, $record)));
    }

    public function test_an_agent_that_made_a_record_in_its_own_chat_is_told_only_once(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $record = $this->bookmarkOf($agent);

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

        $comment = $this->commentOf($user, $this->bookmarkOf($below));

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
        $record = $this->bookmarkOf($holder);

        $this->linkToChatOf($record, $user, $this->agentActor());

        $this->assertSame([$holder->actorId()], $this->toldOf($this->commentOf($user, $record)));
    }

    public function test_nobody_is_told_of_what_another_agent_writes_on_the_work_of_a_child(): void
    {
        $child = $this->agentActor();

        $this->makeChildOf($child, $this->agentActor());

        $comment = $this->commentOf($this->agentActor(), $this->bookmarkOf($child));

        $this->assertSame([], $this->toldOf($comment));
    }

    public function test_an_agent_is_not_told_of_its_own_comment(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $record = $this->bookmarkOf($agent);

        $this->linkToChatOf($record, $user, $agent);

        $this->assertSame([], $this->toldOf($this->commentOf($agent, $record)));

        Queue::assertNotPushed(StartWithNotice::class);
    }

    public function test_the_comment_is_read_once_it_is_put_before_the_agent_at_its_next_tool(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $comment = $this->commentOf($user, $this->bookmarkOf($agent), 'Leave out the old part.');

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
        $record = $this->bookmarkOf($user);
        $start = $this->commentOf($agent, $record);

        $command = new CreateCommentCommand(CreateCommentData::new('Good idea.', $record), new Some($start->id));
        $answer = $this->asActor($user, fn (): CommentResource => $this->dispatch($command));

        $this->assertSame([$agent->actorId()], $this->toldOf($answer));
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
