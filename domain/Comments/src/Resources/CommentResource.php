<?php

declare(strict_types=1);

namespace Domain\Comments\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\ActionNotice;
use Domain\Comments\Models\Comment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A comment as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class CommentResource extends JournalResource implements ActionNotice
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  Option<string>  $repliesToCommentId
     * @param  int  $number
     * @param  string  $text
     * @param  string  $record
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Collection<int, CommentResource>  $replies
     * @param  Option<CommentResource>  $repliesToComment
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly Option $repliesToCommentId,
        public readonly int $number,
        public readonly string $text,
        public readonly string $record,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(Comment::class)]
        #[DataCollectionOf(CommentResource::class)]
        public readonly Collection $replies,
        #[RelatedResourceOf(Comment::class)]
        public readonly Option $repliesToComment,
    ) {}

    /**
     * The notice that says the comment is added.
     */
    #[Override]
    public function actionNotice(): string
    {
        return __('comments.resource.action_notice', ['number' => $this->number]);
    }
}
