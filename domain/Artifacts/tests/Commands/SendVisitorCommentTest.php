<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use App\Engine\Actors\Contracts\ActorOriginReader;
use App\Engine\Actors\Contracts\ActorResolver;
use Domain\Artifacts\Commands\SendVisitorComment\SendVisitorCommentCommand;
use Domain\Artifacts\Exceptions\LinkRefused;
use Domain\Artifacts\Models\ArtifactVisitor;
use Domain\Artifacts\Models\ArtifactVisitorComment;
use Domain\Artifacts\Tests\Support\SeedsVisitorComments;
use Domain\Core\Agents\Messages\MessageWriterReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Journal\AssertableJournal;

#[TestSubject(SendVisitorCommentCommand::class)]
final class SendVisitorCommentTest extends EngineTestCase
{
    use SeedsInbox;
    use SeedsVisitorComments;

    private string $artifactId;

    private string $agentActorId;

    private ArtifactVisitorComment $comment;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
        Storage::fake('artifact-releases');

        $owner = $this->actor();

        [$agent, $this->artifactId] = $this->publishedScreen();

        $this->agentActorId = $agent->actorId();

        $this->signIn($owner);

        $this->comment = $this->visitorComment($this->artifactId);
    }

    public function test_it_reaches_the_agent_once_however_often_it_is_pressed(): void
    {
        $command = new SendVisitorCommentCommand($this->artifactId, $this->comment->id);

        $this->journal->dispatched([$command, $command], function (AssertableJournal $journal): void {
            $journal->assertRaised(MessageCreated::class, times: 1);
        });

        $this->assertNotNull($this->comment->refresh()->handled_at);
    }

    public function test_the_words_arrive_as_those_of_the_visitor_from_outside_this_journal(): void
    {
        $this->dispatch(new SendVisitorCommentCommand($this->artifactId, $this->comment->id));

        $visitor = ArtifactVisitor::query()->forArtifact($this->artifactId)->sole();
        $messages = $this->app->make(InboxesApi::class)->findMessages(MessageFilters::inInbox($visitor->inbox_id));
        $message = $messages->where('actorId', $visitor->actorId())->sole();
        $writer = $this->app->make(MessageWriterReader::class)->writersOf([$message->actorId])[$message->actorId];
        $origins = $this->app->make(ActorOriginReader::class)->originsOf([$message->actorId]);

        $this->assertSame('Noa', $visitor->name());
        $this->assertTrue($writer->isOutside());
        $this->assertStringContainsString('> Nice', $writer->wordsOf($message->body));
        $this->assertArrayHasKey($message->actorId, $origins);
    }

    public function test_a_second_person_who_sends_gets_a_chat_of_their_own(): void
    {
        $command = new SendVisitorCommentCommand($this->artifactId, $this->comment->id);

        $this->dispatch($command);

        $first = ArtifactVisitor::query()->forArtifact($this->artifactId)->sole()->inbox_id;
        $second = $this->actor();
        $agent = $this->app->make(ActorResolver::class)->actorOf($this->agentActorId);

        $this->openInbox('Other', [$second, $agent]);
        $this->signIn($second);
        $this->dispatch($command);

        $chats = ArtifactVisitor::query()->forArtifact($this->artifactId)->textsOf('inbox_id');
        $inboxes = $this->app->make(InboxesApi::class);

        $this->assertCount(2, array_unique($chats));
        $this->assertFalse($inboxes->exists(InboxFilters::forActor($second)->only($first)));
    }

    public function test_it_is_refused_by_the_name_of_the_agent_to_who_may_not_write_to_it(): void
    {
        $this->actor();

        $name = $this->app->make(ActorResolver::class)->actorOf($this->agentActorId)->name();

        $this->expectException(LinkRefused::class);
        $this->expectExceptionMessage($name);

        $this->dispatch(new SendVisitorCommentCommand($this->artifactId, $this->comment->id));
    }
}
