<?php

declare(strict_types=1);

namespace Domain\Comments\Repositories;

use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Resolver;
use Carbon\CarbonImmutable;
use Domain\Comments\Contracts\PublicCommentRepository as PublicCommentResolverContract;
use Domain\Comments\Models\Comment;
use Domain\Comments\Resolvers\CommentResolver;
use Domain\Comments\Support\PublicComment;
use Domain\Comments\Support\PublicCommentPage;
use Illuminate\Support\Collection;

/**
 * A parent's comments for a public share, oldest first with the id breaking ties, each read as an excerpt the
 * database cuts, never as its whole body. The position of the last comment of a page is where the next starts.
 */
final readonly class PublicCommentRepository implements PublicCommentResolverContract
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private CommentResolver $comment,

    ) {}

    public function pageOf(RecordIdentity $parent, int $limit, string|null $after): PublicCommentPage
    {
        $size = max(1, min($limit, self::LARGEST_PAGE));
        $records = $this->commentsAfter($parent, $after, $size + 1);
        $shown = $records->take($size);
        $last = $shown->last();

        $publicComments = $shown->map(self::publicCommentOf(...));

        $comments = array_values($publicComments->all());

        $next = $this->next($records, $size, $last);

        return new PublicCommentPage(
            $comments,
            $next,
        );
    }

    /** @return Collection<int, Comment> */
    private function commentsAfter(RecordIdentity $parent, string|null $after, int $limit): Collection
    {
        $characters = self::EXCERPT_CHARACTERS;

        if ($after === null) {
            return $this->comment->publicExcerpts($parent->type, $parent->id, $characters, $limit)->many()->resolve();
        }

        [$writtenAt, $id] = explode('|', $after, 2) + [1 => ''];
        $date = CarbonImmutable::parse($writtenAt);
        $excerpts = $this->comment->publicExcerptsAfter($parent->type, $parent->id, $date, $id, $characters, $limit);

        return $excerpts->many()->resolve();
    }

    private static function publicCommentOf(Comment $comment): PublicComment
    {
        $excerpt = (string) $comment->getAttribute('excerpt');

        return new PublicComment(
            $comment->shareIdentity(),
            $comment->created_at->toIso8601String(),
            $excerpt,
            $comment->anchor?->quote,
        );
    }

    /**
     * @param  Collection<int, Comment>  $records
     */
    private function next(Collection $records, int $size, Comment|null $last): string|null
    {
        if ($records->count() <= $size || $last === null) {
            return null;
        }

        return $last->created_at->format('Y-m-d\\TH:i:s.uP').'|'.$last->id;
    }
}
