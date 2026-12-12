<?php

declare(strict_types=1);

namespace Domain\Questions\Resources;

use App\Casts\OptionCast;
use App\Engine\Data\JournalResource;
use Domain\Questions\Enums\QuestionStatus;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A question as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class QuestionResource extends JournalResource
{
    /**
     * @param  Option<string>  $answer
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $title,
        public readonly string $context,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $answer,
        public readonly QuestionStatus $status,
    ) {}
}
