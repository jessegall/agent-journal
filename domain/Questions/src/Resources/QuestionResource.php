<?php

declare(strict_types=1);

namespace Domain\Questions\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Questions\Contracts\QuestionContract;
use Domain\Questions\Enums\AnswererType;
use Domain\Questions\Enums\QuestionAnswerer;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\Enums\QuestionVerdict;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A question as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class QuestionResource extends JournalResource implements QuestionContract
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  Option<string>  $inboxId
     * @param  Option<string>  $shownInboxId
     * @param  int  $number
     * @param  string  $title
     * @param  string  $context
     * @param  Option<string>  $answer
     * @param  QuestionStatus  $status
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  bool  $takesSeveral
     * @param  QuestionAnswerer  $answerer
     * @param  Option<Carbon>  $answeredAt
     * @param  Option<AnswererType>  $answeredByType
     * @param  int  $version
     * @param  Option<QuestionVerdict>  $verdict
     * @param  Option<string>  $reason
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly Option $inboxId,
        public readonly Option $shownInboxId,
        public readonly int $number,
        public readonly string $title,
        public readonly string $context,
        public readonly Option $answer,
        public readonly QuestionStatus $status,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly bool $takesSeveral,
        public readonly QuestionAnswerer $answerer,
        public readonly Option $answeredAt,
        public readonly Option $answeredByType,
        public readonly int $version,
        public readonly Option $verdict,
        public readonly Option $reason,
    ) {}
}
