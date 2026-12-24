<?php

declare(strict_types=1);

namespace Domain\Comments\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\ActionNotice;
use Domain\Comments\Models\Comment;
use Domain\Comments\Models\CommentReceipt;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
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
     * @param  Option<string>  $parentCommentId
     * @param  int  $number
     * @param  string  $text
     * @param  string  $record
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $quote
     * @param  Option<string>  $quoteBefore
     * @param  Option<string>  $quoteAfter
     * @param  Option<int>  $quoteStart
     * @param  Option<string>  $messageId
     * @param  bool  $isResolved
     * @param  Option<CommentResource>  $parentComment
     * @param  Collection<int, CommentResource>  $replies
     * @param  Collection<int, CommentReceiptResource>  $receipts
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly Option $parentCommentId,
        public readonly int $number,
        public readonly string $text,
        public readonly string $record,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $quote,
        public readonly Option $quoteBefore,
        public readonly Option $quoteAfter,
        public readonly Option $quoteStart,
        public readonly Option $messageId,
        public readonly bool $isResolved,
        #[RelatedResourceOf(Comment::class)]
        public readonly Option $parentComment,
        #[RelatedResourceOf(Comment::class)]
        #[DataCollectionOf(CommentResource::class)]
        public readonly Collection $replies,
        #[RelatedResourceOf(CommentReceipt::class)]
        #[DataCollectionOf(CommentReceiptResource::class)]
        public readonly Collection $receipts,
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
