<?php

declare(strict_types=1);

namespace Domain\Comments\Support;

use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Comments\Dtos\Support\CommentCursor;
use Domain\Comments\Dtos\Support\PublicCommentSelection;
use Domain\Comments\Models\Comment;
use Domain\Comments\Resolvers\CommentResolver;
use Illuminate\Support\Collection;

/**
 * A parent's comments for a public share whose disclosure the caller has established, oldest first with the id
 * breaking ties, each read as an excerpt the database cuts. It asks no actor and never reads another parent.
 *
 * @extends AbstractResolver<PublicCommentPage>
 */
// ----------[ Scopes ]----------

#[Scoped(Comment::class, new PredicateScope(
    'publicExcerpts',
    new Bind('parent'),
    new Bind('cursor'),
    PublicCommentPageResolver::EXCERPT_CHARACTERS,
    new Bind('fetched'),
))]
final class PublicCommentPageResolver extends AbstractResolver
{
    public const int EXCERPT_CHARACTERS = 280;

    /**
     * @param  CommentResolver<Collection<int, Comment>>  $comments
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::COLLECTION)]
        private readonly CommentResolver $comments,

        // ----------[ Dependencies ]----------

        private readonly PublicCommentSelection $selection,

    ) {}

    /**
     * The resolver of this page of the parent's public comments.
     */
    public static function of(PublicCommentSelection $selection): self
    {
        $context = ResolverContext::of(['page' => $selection]);
        $readers = ResolverFactory::readersFor(self::class, $context);

        /** @var CommentResolver<Collection<int, Comment>> $comments */
        $comments = $readers['comments'];

        return new self($comments, $selection);
    }

    protected function resolveValue(): PublicCommentPage
    {
        $records = $this->comments->resolve();
        $shown = $records->take($this->selection->size());
        $comments = array_values($shown->map(self::publicCommentOf(...))->all());
        $next = self::nextAfter($records, $shown);

        return new PublicCommentPage($comments, $next);
    }

    private static function publicCommentOf(Comment $comment): PublicComment
    {
        $excerpt = (string) $comment->getAttribute('excerpt');
        $writtenAt = $comment->created_at->toIso8601String();

        return new PublicComment($comment->shareIdentity(), $writtenAt, $excerpt, $comment->anchor?->quote);
    }

    /**
     * Where the next page starts: after the last comment shown, none when nothing more was read.
     *
     * @param  Collection<int, Comment>  $records
     * @param  Collection<int, Comment>  $shown
     */
    private static function nextAfter(Collection $records, Collection $shown): string|null
    {
        $last = $shown->last();

        if (! self::hasMoreComments($records, $shown)) {
            return null;
        }

        if ($last === null) {
            return null;
        }

        return CommentCursor::textAfter($last);
    }

    /**
     * @param  Collection<int, Comment>  $records
     * @param  Collection<int, Comment>  $shown
     */
    private static function hasMoreComments(Collection $records, Collection $shown): bool
    {
        return $records->count() > $shown->count();
    }
}
