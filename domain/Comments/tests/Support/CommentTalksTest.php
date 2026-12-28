<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Support;

use App\Engine\Options\Some;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Models\Comment;
use Domain\Comments\Resources\CommentResource;
use Domain\Comments\Support\CommentTalks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(CommentTalks::class)]
final class CommentTalksTest extends EngineTestCase
{
    use CommentsOnBookmark;
    use CountsDatabaseQueries;

    public function test_the_whole_talk_of_any_of_its_comments_is_read_in_one_query_without_the_other_talks(): void
    {
        $user = $this->actor();
        $record = $this->bookmarkOf($user);

        $start = $this->commentOf($user, $record, 'Where does this start?');
        $answer = $this->answerTo($start, 'Here.');
        $last = $this->answerTo($answer, 'Thanks.');
        $beside = $this->answerTo($start, 'Or there.');

        $this->commentOf($user, $record, 'Another talk.');

        $middle = Comment::query()->findOrFail($answer->id);
        $talk = [];

        $queries = $this->queriesOn('comments', static function () use ($middle, &$talk): void {
            $talk = CommentTalks::talkOf($middle);
        });

        $this->assertSame([$start->id, $answer->id, $last->id, $beside->id], array_column($talk, 'id'));
        $this->assertCount(1, $queries);
    }

    /**
     * An answer of the signed-in actor to the comment.
     */
    private function answerTo(CommentResource $comment, string $text): CommentResource
    {
        $data = CreateCommentData::new($text, $comment->record);

        return $this->dispatch(new CreateCommentCommand($data, new Some($comment->id)));
    }
}
