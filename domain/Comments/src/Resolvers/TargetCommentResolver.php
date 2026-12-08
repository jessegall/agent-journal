<?php

declare(strict_types=1);

namespace Domain\Comments\Resolvers;

use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Comments\Dtos\Support\TargetCommentSelection;
use Domain\Comments\Models\Comment;
use PhpOption\Option;

/**
 * The comment of this id on the record of this type and id, with its anchor; none when the record holds no such comment.
 *
 * @extends AbstractResolver<Option<Comment>>
 */
final class TargetCommentResolver extends AbstractResolver
{
    /**
     * @param  CommentResolver<Option<Comment>>  $comment
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind('commentId'), Scoped(CommentResolver::ON_TARGET), Scoped(CommentResolver::WITH_ANCHOR)]
        private readonly CommentResolver $comment,

    ) {}

    /**
     * The resolver of the comment of this id on this record.
     */
    public static function on(string $type, string $id, string $commentId): self
    {
        $selection = new TargetCommentSelection($type, $id, $commentId);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<Comment>
     */
    protected function resolveValue(): Option
    {
        return $this->comment->resolve();
    }
}
