<?php

declare(strict_types=1);

namespace Domain\Documents\Resources;

use App\Records\Concerns\IncludesNumberFields;
use App\Records\RecordNumber;
use Carbon\CarbonImmutable;
use Domain\Documents\Enums\AttentionStatus;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A report as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ReportResource extends Resource
{
    use IncludesNumberFields;

    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $projectId,
        #[Hidden]
        public readonly RecordNumber $recordNumber,
        public readonly string $title,
        public readonly string $abstract,
        public readonly string $body,
        public readonly string $creatorType,
        #[Ulid]
        public readonly string $creatorId,
        public readonly CarbonImmutable $filedAt,
        public readonly AttentionStatus $attention,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
