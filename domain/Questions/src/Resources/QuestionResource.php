<?php

declare(strict_types=1);

namespace Domain\Questions\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Questions\Enums\QuestionStatus;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A question as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class QuestionResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  int  $number
     * @param  string  $title
     * @param  string  $context
     * @param  QuestionStatus  $status
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $answer
     * @param  Option<string>  $inboxId
     * @param  Option<InboxResource>  $inbox
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $title,
        public readonly string $context,
        public readonly QuestionStatus $status,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $answer = new None(),
        public readonly Option $inboxId = new None(),
        public readonly Option $inbox = new None(),
    ) {}
}
