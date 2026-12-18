<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Http;

use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Data\RecordReaderData;
use Domain\Comments\CommentsApi;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Events\CommentEvent;
use Domain\Comments\Http\CommentsReaderExtension;
use Domain\Comments\Models\Comment;

#[Tests(CommentsReaderExtension::class)]
final class CommentsReaderExtensionTest extends EngineTestCase
{
    private const string RECORD = 'task:01JAAAAAAAAAAAAAAAAAAAAAAA';

    private const int SHOWN = 20;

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

    public function test_a_long_thread_shows_the_newest_comments_and_counts_the_older_ones(): void
    {
        $this->actor();

        foreach (range(1, self::SHOWN + 3) as $unused) {
            $this->domain(CommentsApi::class)->create(CreateCommentData::from([
                'text' => 'Noted.',
                'record' => self::RECORD,
            ]));
        }

        $reader = $this->app->make(CommentsReaderExtension::class)
            ->addTo(RecordReaderData::titled('A task'), RecordReference::fromText(self::RECORD));

        $section = $reader->factSections[0];

        $this->assertSame(self::SHOWN + 3, $section->count);
        $this->assertCount(self::SHOWN + 1, $section->lines);
        $this->assertSame(trans_choice('comments.reader_extension.older', 3, ['count' => 3]), $section->lines[0]->text);
    }
}
