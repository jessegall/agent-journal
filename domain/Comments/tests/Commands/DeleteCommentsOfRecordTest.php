<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Commands\DeleteCommentsOfRecord\DeleteCommentsOfRecordCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Events\CommentDeleted;
use Domain\Comments\Models\Comment;
use Domain\Comments\Tests\Support\CommentsOnBookmark;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteCommentsOfRecordCommand::class)]
final class DeleteCommentsOfRecordTest extends EngineTestCase
{
    use CommentsOnBookmark;

    public function test_the_comments_on_the_record_and_their_replies_go_and_others_stay(): void
    {
        $first = $this->comment();
        $kept = $this->comment();
        $reply = CreateCommentData::new('Agreed.', $first->record);

        $this->dispatch(new CreateCommentCommand($reply, new Some($first->id)));
        $this->recordEvents();

        $this->dispatch(new DeleteCommentsOfRecordCommand($first->record));

        $this->assertSame([$kept->id], Comment::query()->textsOf('id'));
        $this->assertRaised(CommentDeleted::class);
    }

    #[WritesRecords('more comments on one record than commands make in one test')]
    public function test_more_comments_in_one_talk_than_a_query_gives_back_all_go(): void
    {
        $first = $this->comment();
        $row = (array) DB::table('comments')->where('id', $first->id)->first();
        $replies = [];

        foreach (range(1, 500) as $offset) {
            $replies[] = array_replace($row, [
                'id' => strtolower((string) Str::ulid()),
                'number' => $row['number'] + $offset,
                'parent_comment_id' => $first->id,
            ]);
        }

        DB::table('comments')->insert($replies);
        $this->recordEvents();

        $this->dispatch(new DeleteCommentsOfRecordCommand($first->record));

        $this->assertSame([], Comment::query()->textsOf('id'));
        $this->assertRaised(CommentDeleted::class);
    }
}
