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
 * Adds the first and last comments on a record to its overview, with their answers.
 */
final readonly class CommentsOverviewExtension implements OverviewExtension
{
    private const int EDGE_LIMIT = 20;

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

        $reference = $record->toText();
        $count = Comment::query()->onRecord($reference)->count();
        $shown = $this->edgeComments($reference);

        $parentIds = $shown->flatMap(
            static fn (Comment $comment): array => $comment->parent_comment_id->map(
                static fn (string $id): array => [$id],
            )->getOrElse([]),
        );
        $missingIds = $parentIds->diff($shown->modelKeys())->values()->all();
        $parents = Comment::query()->onRecord($reference)->whereKey($missingIds)->get();
        $shown = new Collection($shown->concat($parents)->sortBy('number')->values());
        $names = $this->names->namesOfOwners($shown);
        $threads = $shown->filter(static fn (Comment $comment): bool => $comment->parent_comment_id->isEmpty());

        return [
            'comments' => $threads->map(self::threadOf(?, $shown, $names))->values()->all(),
            ...($count > $shown->count()
                ? ['moreComments' => __('comments.prompts.more', ['count' => $count - $shown->count()])]
                : []),
        ];
    }

    /**
     * The first and last comments on a record in their original order.
     *
     * @param  string  $record
     * @return Collection<int, Comment>
     */
    private function edgeComments(string $record): Collection
    {
        $first = Comment::query()->onRecord($record)->oldestNumberFirst()->limit(self::EDGE_LIMIT)->get();
        $last = Comment::query()->onRecord($record)->newestNumberFirst()->limit(self::EDGE_LIMIT)->get();

        return new Collection($first->concat($last)->unique('id')->sortBy('number')->values());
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
