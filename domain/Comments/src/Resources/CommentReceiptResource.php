<?php

declare(strict_types=1);

namespace Domain\Comments\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Comments\Models\Comment;
use Illuminate\Support\Carbon;

/**
 * What came of a comment at one agent.
 */
#[Generated('resource-shapes')]
final class CommentReceiptResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $commentId
     * @param  string  $actorId
     * @param  Carbon  $toldAt
     * @param  Option<string>  $firstReadAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<CommentResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $commentId,
        public readonly string $actorId,
        public readonly Carbon $toldAt,
        public readonly Option $firstReadAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(Comment::class)]
        public readonly Option $root,
    ) {}
}
