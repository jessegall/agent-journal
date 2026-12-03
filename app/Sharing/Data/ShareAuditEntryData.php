<?php

declare(strict_types=1);

namespace App\Sharing\Data;

use App\Sharing\Enums\ShareAuditActor;
use App\Sharing\Enums\ShareAuditType;
use App\Sharing\Support\ShareAuditEntry;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One audit row on the share's page: what happened, when, why, who it shows as having acted, and whether it was a
 * public read.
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

    public static function fromEntry(ShareAuditEntry $entry): self
    {
        return self::from([
            'id' => $entry->id,
            'type' => $entry->type,
            'occurredAt' => $entry->occurredAt,
            'reasonCode' => $entry->reasonCode,
            'actor' => $entry->actor,
        ]);
    }
}
