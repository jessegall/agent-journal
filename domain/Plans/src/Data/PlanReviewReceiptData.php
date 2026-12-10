<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use Carbon\CarbonImmutable;
use Domain\Plans\Models\PlanReviewEdition;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A decided edition as its reader names it: the edition, who decided and when, the reason of a request for changes,
 * and whether an approval is historical because the plan changed since.
 *
 * @deprecated
 */
#[TypeScript]
final class PlanReviewReceiptData extends Data
{
    public function __construct(
        public readonly int $editionNumber,
        public readonly string $decidedByType,
        #[Ulid]
        public readonly string $decidedById,
        public readonly CarbonImmutable $decidedAt,
        public readonly bool $isHistorical,
        public readonly string|Optional $reason = new Optional(),
    ) {}

    public static function receiptOf(PlanReviewEdition $edition): self
    {
        $editionResource = $edition->asResource();

        $payloads = array_filter([
            'editionNumber' => $editionResource->number,
            'decidedByType' => $editionResource->decidedByType,
            'decidedById' => $editionResource->decidedById,
            'decidedAt' => $editionResource->decidedAt,
            'isHistorical' => $editionResource->isHistorical,
            'reason' => $editionResource->decisionReason,
        ], fn (mixed $receiptValue) => $receiptValue !== null);

        return self::from($payloads);
    }
}
