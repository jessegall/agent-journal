<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Data;

use App\Deprecated\Sharing\Enums\ShareAuditActor;
use App\Deprecated\Sharing\Enums\ShareAuditType;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One audit row on the share's page: what happened, when, why, who it shows as having acted, and whether it was a
 * public read.
 *
 * @deprecated
 */
#[TypeScript]
final class ShareAuditEntryData extends Data
{
    #[Computed]
    public bool $isRead;

    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly ShareAuditType $type,
        public readonly CarbonImmutable $occurredAt,
        public readonly string|null $reasonCode,
        public readonly ShareAuditActor $actor,
    ) {
        $this->isRead = $this->type->isRead();
    }
}
