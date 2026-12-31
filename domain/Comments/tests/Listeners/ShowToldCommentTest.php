<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Listeners;

use App\Engine\Options\Some;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Http\Live\RecordsChanged;
use Domain\Chat\Models\ChatMark;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Commands\TellAgentsOfComments\TellAgentsOfCommentsCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Listeners\ShowToldComment;
use Domain\Comments\Tests\Support\CommentsOnBookmark;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowToldComment::class)]
final class ShowToldCommentTest extends EngineTestCase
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

    public function test_a_comment_an_agent_is_told_of_is_shown_once_in_the_chat_of_its_writer(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $second = $this->agentActor();
        $chat = $this->openInbox('Talk', [$user, $agent, $second]);
        $other = $this->openInbox('Other', [$this->newActor(), $agent]);
        $source = $this->bookmarkOf($agent);

        $this->dispatch(new CreateLinkCommand($source, "inbox:{$chat->id}"));

        Event::fake([RecordsChanged::class]);

        $comment = $this->commentOf($user, $source);

        $this->dispatch(new TellAgentsOfCommentsCommand([$source]));

        $mark = ChatMark::query()->inInbox($chat->id)->sole();

        $this->assertSame([$agent->actorId()], $this->toldOf($comment));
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
        $chat = $this->openInbox('Talk', [$user, $agent]);
        $source = $this->bookmarkOf($agent);

        $this->dispatch(new CreateLinkCommand($source, "inbox:{$chat->id}"));

        $page = $this->get(route('chats.show', $chat->id));
        $comment = $this->commentOf($user, $source);

        $this->assertStringContainsString(
            '.ChatEvent',
            json_encode($page->viewData('page')['liveProps']['newestEntries']),
        );

        $page->assertInertia(fn (AssertableInertia $props) => $props
            ->has('entries.items', 0)
            ->reloadOnly('newestEntries', fn (AssertableInertia $reload) => $reload
                ->has('newestEntries.items', 1)
                ->where('newestEntries.items.0.moment.comment.key', $comment->id)
                ->where('newestEntries.items.0.moment.isUserComment', true)
                ->where('newestEntries.items.0.moment.replies', [])));
    }

    public function test_a_reply_an_agent_is_told_of_stays_on_the_card_of_its_talk(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $chat = $this->openInbox('Talk', [$user, $agent]);
        $source = $this->bookmarkOf($agent);

        $this->dispatch(new CreateLinkCommand($source, "inbox:{$chat->id}"));

        $comment = $this->commentOf($user, $source);
        $reply = new CreateCommentCommand(CreateCommentData::new('And the logs?', $source), new Some($comment->id));

        $this->dispatch($reply);
        $this->dispatch(new TellAgentsOfCommentsCommand([$source]));

        $this->assertSame(
            "comment:{$comment->id}",
            ChatMark::query()->inInbox($chat->id)->sole()->subject->get(),
        );
    }

    public function test_a_comment_told_to_an_agent_without_a_shared_chat_does_not_show_in_another_users_chat(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $chat = $this->openInbox('Other', [$this->newActor(), $agent]);
        $record = $this->bookmarkOf($agent);

        $this->commentOf($user, $record);

        $this->assertDatabaseMissing('chat_marks', ['inbox_id' => $chat->id]);
    }
}
