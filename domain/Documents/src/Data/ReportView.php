<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use Carbon\CarbonImmutable;
use Domain\Documents\Enums\AttentionStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One report with its text.
 */
#[TypeScript]
final class ReportView extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $number,
        public readonly string $title,
        public readonly string $abstract,
        public readonly string $body,
        public readonly string $creatorType,
        #[Ulid]
        public readonly string $creatorId,
        public readonly AttentionStatus $attention,
        public readonly CarbonImmutable $filedAt,
    ) {}
}
