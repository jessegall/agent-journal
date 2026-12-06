<?php

declare(strict_types=1);

namespace Domain\Questions\Resources;

use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Domain\Questions\Enums\QuestionType;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A question as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class QuestionResource extends Resource
{
    use IncludesRecordMetadata;

    public function __construct(
        #[Ulid]
        public readonly string $projectId,
        #[Ulid]
        public readonly string $inboxId,
        public readonly string $senderType,
        #[Ulid]
        public readonly string $senderId,
        public readonly string $targetType,
        #[Ulid]
        public readonly string $targetId,
        public readonly string $text,
        public readonly QuestionType $type,
        public readonly string|null $answer,
        public readonly CarbonImmutable|null $answeredAt,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
    ) {}
}
