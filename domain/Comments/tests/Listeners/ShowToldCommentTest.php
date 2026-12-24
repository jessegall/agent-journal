<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Listeners;

use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\RecordReference;
use App\Http\Live\RecordsChanged;
use Domain\Chat\Models\ChatMark;
use Domain\Comments\Commands\TellAgentsOfComments\TellAgentsOfCommentsCommand;
use Domain\Comments\Listeners\ShowToldComment;
use Domain\Comments\Tests\Support\CommentsOnTask;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(ShowToldComment::class)]
final class ShowToldCommentTest extends EngineTestCase
{
    use CommentsOnTask;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([StartWithNotice::class]);
    }

    public function test_a_comment_told_to_two_agents_is_shown_once_in_the_chat_of_its_writer(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $second = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Talk', members: [$user, $agent, $second]);
        $other = $inboxes->create(label: 'Other', members: [$this->newActor(), $agent]);
        $record = $this->taskOf($agent);

        $this->dispatch(new CreateLinkCommand($record, "inbox:{$chat->id}"));

        Event::fake([RecordsChanged::class]);

        $comment = $this->commentOf($user, $record);

        $this->dispatch(new TellAgentsOfCommentsCommand($record));

        $mark = ChatMark::query()->inInbox($chat->id)->sole();

        $this->assertEqualsCanonicalizing([$agent->actorId(), $second->actorId()], $this->toldOf($comment));
        $this->assertSame("comment:{$comment->id}", $mark->subject->get());
        $this->assertSame($user->actorId(), $mark->actor_id);
        $this->assertDatabaseMissing('chat_marks', ['inbox_id' => $other->id]);

        Event::assertDispatched(RecordsChanged::class, fn (
            RecordsChanged $change,
        ): bool => $change->group === 'ChatEvent'
            && in_array($user->actorId(), $change->userIds, true));
    }

    public function test_the_open_chat_of_the_writer_reads_the_comment_once_it_is_told(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$user, $agent]);
        $record = $this->taskOf($agent);
        $task = RecordReference::fromText($record);

        $this->dispatch(new CreateLinkCommand($record, "inbox:{$chat->id}"));

        $page = $this->get(route('chats.show', $chat->id));
        $comment = $this->commentOf($user, $record);

        $this->assertStringContainsString(
            '.ChatEvent',
            json_encode($page->viewData('page')['liveProps']['newestEntries']),
        );

        $page->assertInertia(fn (AssertableInertia $props) => $props
            ->has('entries.items', 0)
            ->reloadOnly('newestEntries', fn (AssertableInertia $reload) => $reload
                ->has('newestEntries.items', 1)
                ->where('newestEntries.items.0.moment.comment.id', $comment->id)
                ->where('newestEntries.items.0.href', route('chats.tasks.show', [$chat->id, $task->id]))
                ->where('newestEntries.items.0.moment.isUserComment', true)
                ->where('newestEntries.items.0.moment.answer', null)));
    }

    public function test_a_comment_told_to_an_agent_without_a_shared_chat_does_not_show_in_another_users_chat(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Other', members: [$this->newActor(), $agent]);
        $record = $this->taskOf($agent);

        $this->commentOf($user, $record);

        $this->assertDatabaseMissing('chat_marks', ['inbox_id' => $chat->id]);
    }
}
