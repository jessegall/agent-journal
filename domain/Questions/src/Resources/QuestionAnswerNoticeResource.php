<?php

declare(strict_types=1);

namespace Domain\Questions\Resources;

use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Domain\Questions\Models\Question;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A question answer notice as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class QuestionAnswerNoticeResource extends Resource
{
    use IncludesRecordMetadata;

    /**
     * @param  RelatedResource<QuestionResource>  $question
     */
    public function __construct(
        #[Ulid]
        public readonly string $questionId,
        public readonly string $recipientType,
        #[Ulid]
        public readonly string $recipientId,
        public readonly CarbonImmutable|null $deliveredAt,
        public readonly CarbonImmutable|null $readAt,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
        #[RelatedResourceOf(Question::class)]
        public readonly RelatedResource $question = new RelatedResource(),
    ) {}
}
