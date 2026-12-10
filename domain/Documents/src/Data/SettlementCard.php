<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use Carbon\CarbonImmutable;
use Domain\Documents\Models\RecordSettlement;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One settlement in a record's history: who settled it, why, when, and for a document the revision it was at.
 *
 * @deprecated
 */
#[TypeScript]
final class SettlementCard extends Data
{
    public function __construct(
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        public readonly string $reason,
        public readonly string|null $revision,
        public readonly CarbonImmutable $settledAt,
    ) {}

    /**
     * A record's settlement as a card: who settled it, why and when.
     */
    public static function ofSettlement(RecordSettlement $settlement): self
    {
        $settlementResource = $settlement->asResource();

        return self::from([
            'actorType' => $settlementResource->actorType,
            'actorId' => $settlementResource->actorId,
            'reason' => $settlementResource->reason,
            'revision' => $settlementResource->revisionNumber === null
                ? null
                : (string) $settlementResource->revisionNumber,
            'settledAt' => $settlementResource->settledAt,
        ]);
    }
}
