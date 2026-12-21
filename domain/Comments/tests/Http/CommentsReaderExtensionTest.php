<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Http;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Records\RecordReference;
use App\Http\Data\RecordReaderData;
use Domain\Comments\Commands\ResolveComment\ResolveCommentCommand;
use Domain\Comments\Data\RecordCommentsData;
use Domain\Comments\Enums\CommentDelivery;
use Domain\Comments\Events\CommentEvent;
use Domain\Comments\Http\CommentsReaderExtension;
use Domain\Comments\Models\Comment;
use Domain\Comments\Tests\Support\CommentsOnTask;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(CommentsReaderExtension::class)]
final class CommentsReaderExtensionTest extends EngineTestCase
{
    use CommentsOnTask;

    /**
     * The record.
     */
    private const string RECORD = 'task:01JAAAAAAAAAAAAAAAAAAAAAAA';

    public function test_a_record_that_can_be_commented_on_follows_the_comment_events_even_without_comments(): void
    {
        $extension = $this->app->make(CommentsReaderExtension::class);

        $this->assertSame([CommentEvent::class], $extension->reloadSignals(RecordReference::fromText(self::RECORD)));
    }

    public function test_a_comment_follows_no_comment_events(): void
    {
        $extension = $this->app->make(CommentsReaderExtension::class);
        $comment = RecordReference::to(Comment::class, '01JAAAAAAAAAAAAAAAAAAAAAAA');

        $this->assertSame([], $extension->reloadSignals($comment));
    }

    public function test_the_section_says_which_agent_reads_it_and_how_far_the_newest_comment_came(): void
    {
        Queue::fake([StartWithNotice::class]);

        $user = $this->actor();
        $agent = $this->agentActor();
        $record = $this->taskOf($agent);
        $name = $this->app->make(ActorNameReader::class)->nameOf($agent->actorId());

        $this->assertSame(__('tasks.comments.read_by', ['name' => $name]), $this->sectionOf($record)->readerNote);

        $this->commentOf($user, $record);

        $section = $this->sectionOf($record);
        $delivery = $section->comments->comments[0]->delivery->get();

        $this->assertTrue($section->link->isDefined());
        $this->assertSame([CommentDelivery::Delivered, $name], [$delivery->state, $delivery->agentName]);

        $this->toolRequestOf($agent);

        $read = $this->sectionOf($record)->comments->comments[0]->delivery->get();

        $this->assertSame(CommentDelivery::Read, $read->state);
        $this->assertTrue($read->readAt->isDefined());
    }

    public function test_a_talk_that_is_dealt_with_stays_in_the_section_but_is_not_counted(): void
    {
        $user = $this->actor();
        $record = $this->taskOf($user);
        $comment = $this->commentOf($user, $record);

        $this->dispatch(new ResolveCommentCommand($comment->id));

        $section = $this->sectionOf($record);

        $this->assertTrue($section->link->isEmpty());
        $this->assertTrue($section->comments->comments[0]->isResolved);
    }

    public function test_a_record_that_takes_no_comments_shows_only_those_written_on_it(): void
    {
        $user = $this->actor();
        $record = "agent:{$this->agentActor()->actorId()}";
        $extension = $this->app->make(CommentsReaderExtension::class);
        $reader = RecordReaderData::titled('An agent');

        $this->assertSame($reader, $extension->addTo($reader, RecordReference::fromText($record)));

        $this->commentOf($user, $record);

        $this->assertCount(1, $this->sectionOf($record)->comments->comments);
    }

    /**
     * The section of the comments the record's reader gets.
     */
    private function sectionOf(string $record): RecordCommentsData
    {
        $reader = $this->app->make(CommentsReaderExtension::class)
            ->addTo(RecordReaderData::titled('A record'), RecordReference::fromText($record));

        $this->assertInstanceOf(RecordCommentsData::class, $reader->sectionPart);

        return $reader->sectionPart;
    }
}
