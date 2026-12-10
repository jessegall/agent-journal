<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Resolvers;

use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\IdListPage;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Domain\Comments\Dtos\Support\CommentPageSelection;
use Domain\Comments\Models\Comment;
use Domain\Comments\Resolvers\CommentResolver;
use Illuminate\Support\Collection;

/**
 * The comments on a record after a cursor, with their anchors, and one more to show whether a page follows.
 *
 * @extends AbstractResolver<Collection<int, Comment>>
 */
final class CommentPageResolver extends AbstractResolver
{
    /**
     * @param  CommentResolver<Collection<int, Comment>>  $comments
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Load('anchor')]
        private readonly CommentResolver $comments,

        // ----------[ Dependencies ]----------

        private readonly CommentPageSelection $page,

    ) {}

    /**
     * The resolver of this page of the record's comments.
     */
    public static function of(RecordIdentity $target, IdListPage $page): self
    {
        $selection = new CommentPageSelection($target, $page);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Collection<int, Comment>
     */
    protected function resolveValue(): Collection
    {
        return $this->comments->onTargetIdPage($this->page->target, $this->page->page)->resolve();
    }
}
