<?php

declare(strict_types=1);

namespace Domain\Comments\Mcp;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Records\RecordReference;
use App\Mcp\Contracts\OverviewExtension;
use Domain\Comments\Attributes\CommentableRecord;
use Domain\Comments\Data\CommentReplyData;
use Domain\Comments\Data\CommentThreadData;
use Domain\Comments\Models\Comment;
use Illuminate\Database\Eloquent\Collection;
use Override;

/**
 * Adds every comment on a record to its overview, whole, each with its answers.
 */
final readonly class CommentsOverviewExtension implements OverviewExtension
{
    public function __construct(private ActorNameReader $names) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fieldsOf(RecordReference $record): array
    {
        if (! CommentableRecord::allows($record)) {
            return [];
        }

        $comments = Comment::query()->onRecord($record->toText())->oldestNumberFirst()->get();
        $names = $this->names->namesOfOwners($comments);
        $threads = $comments->filter(static fn (Comment $comment): bool => $comment->parent_comment_id->isEmpty());

        return [
            'comments' => $threads->map(
                static fn (Comment $comment): CommentThreadData => self::threadOf($comment, $comments, $names),
            )->values()->all(),
        ];
    }

    /**
     * The comment with its answers.
     *
     * @param  Comment  $comment
     * @param  Collection<int, Comment>  $comments
     * @param  array<string, string>  $names
     * @return CommentThreadData
     */
    private static function threadOf(Comment $comment, Collection $comments, array $names): CommentThreadData
    {
        $said = self::linesOf($comment, $names);

        return new CommentThreadData(
            $said->comment,
            $said->from,
            $said->at,
            $said->quote,
            $said->text,
            $comment->is_resolved,
            self::repliesTo($comment, $comments, $names),
        );
    }

    /**
     * The answers to the comment, the oldest first.
     *
     * @param  Comment  $comment
     * @param  Collection<int, Comment>  $comments
     * @param  array<string, string>  $names
     * @return list<CommentReplyData>
     */
    private static function repliesTo(Comment $comment, Collection $comments, array $names): array
    {
        return $comments
            ->filter(static fn (Comment $reply): bool => $reply->parent_comment_id
                ->select($comment->id)
                ->isDefined())
            ->map(self::linesOf(?, $names))
            ->values()
            ->all();
    }

    /**
     * What the comment says and about which words, who wrote it and when.
     *
     * @param  Comment  $comment
     * @param  array<string, string>  $names
     * @return CommentReplyData
     */
    private static function linesOf(Comment $comment, array $names): CommentReplyData
    {
        return new CommentReplyData(
            "comment:{$comment->id}",
            $names[$comment->actor_id],
            $comment->created_at->toJSON(),
            $comment->quote,
            $comment->text,
        );
    }
}
