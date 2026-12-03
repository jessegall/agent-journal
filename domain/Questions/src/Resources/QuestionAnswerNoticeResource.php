<?php

declare(strict_types=1);

namespace Domain\Questions\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A question answer notice as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class QuestionAnswerNoticeResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $questionId,
        public readonly string $recipientType,
        #[Ulid]
        public readonly string $recipientId,
        public readonly CarbonImmutable|null $deliveredAt,
        public readonly CarbonImmutable|null $readAt,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
