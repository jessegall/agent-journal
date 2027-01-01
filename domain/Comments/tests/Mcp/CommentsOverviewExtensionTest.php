<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Mcp;

use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Mcp\CommentsOverviewExtension;
use Domain\Comments\Models\Comment;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CopiesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsBookmarks;

#[TestSubject(CommentsOverviewExtension::class)]
final class CommentsOverviewExtensionTest extends EngineTestCase
{
    use CopiesRecords;
    use CountsDatabaseQueries;
    use SeedsBookmarks;

    #[WritesRecords('more comments than a test has time to create')]
    public function test_a_large_overview_reads_only_the_comments_it_shows_and_their_parents(): void
    {
        $this->actor();
        $record = RecordReference::fromText('bookmark:'.$this->bookmark()->id);
        $data = CreateCommentData::new('First', $record->toText());
        $first = $this->dispatch(new CreateCommentCommand($data));
        $reply = CreateCommentData::new('Last answer', $record->toText());
        $answer = $this->dispatch(new CreateCommentCommand($reply, new Some($first->id)));
        $ids = $this->copyRecord('comments', $first->id, 1000);
        $number = DB::table('comments')->max('number') + 1;
        DB::table('comments')->where('id', $answer->id)->update(['number' => $number, 'parent_comment_id' => $ids[500]]);
        $fields = [];

        $countRead = $this->recordsReadFrom('comments', function () use ($record): void {
            Comment::query()->onRecord($record->toText())->count();
        });

        $read = $this->recordsReadFrom('comments', function () use ($record, &$fields): void {
            $fields = $this->app->make(CommentsOverviewExtension::class)->fieldsOf($record);
        });

        $this->assertLessThan(150, $read - $countRead);
        $this->assertStringContainsString($ids[500], json_encode($fields, JSON_THROW_ON_ERROR));
        $this->assertStringContainsString('Last answer', json_encode($fields, JSON_THROW_ON_ERROR));
    }

    public function test_the_overview_shows_the_first_and_last_twenty_comments(): void
    {
        $this->actor();
        $record = RecordReference::fromText('bookmark:'.$this->bookmark()->id);

        $data = CreateCommentData::new('First', $record->toText());
        $first = $this->dispatch(new CreateCommentCommand($data));
        $this->copyRecord('comments', $first->id, 40);

        $fields = $this->app->make(CommentsOverviewExtension::class)->fieldsOf($record);

        $this->assertCount(40, $fields['comments']);
        $this->assertStringContainsString('comments_index', json_encode($fields, JSON_THROW_ON_ERROR));
    }
}
