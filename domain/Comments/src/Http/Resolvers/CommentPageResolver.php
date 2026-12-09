<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Resolvers;

use App\Support\Data\RecordIdentity;
use App\Support\IdListPage;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Comments\Dtos\Support\CommentPageSelection;
use Domain\Comments\Models\Comment;
use Domain\Comments\Resolvers\CommentResolver;
use Illuminate\Database\Eloquent\Collection;

/**
 * The comments on a record after a cursor, with their anchors, and one more to tell whether a page follows.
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

        #[Many, Load('anchor'), Scoped(CommentResolver::ON_TARGET_ID_PAGE)]
        private readonly CommentResolver $comments,

    ) {}

    /**
     * The resolver of this page of the record's comments.
     */
    public static function of(RecordIdentity $target, IdListPage $page): self
    {
        $selection = new CommentPageSelection($target, $page);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Collection<int, Comment>
     */
    protected function resolveValue(): Collection
    {
        return $this->comments->resolve();
    }
}
