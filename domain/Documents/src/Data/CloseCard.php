<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use Carbon\CarbonImmutable;
use Domain\Documents\Models\DocumentClose;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How one draft of a document ended: why, who closed it, from which revision to which, and whether it published.
 *
 * @deprecated
 */
#[TypeScript]
final class CloseCard extends Data
{
    public function __construct(
        public readonly string $cause,
        #[Ulid]
        public readonly string|null $closerId,
        public readonly string|null $reason,
        public readonly string $baseRevision,
        public readonly string $resultRevision,
        public readonly bool $isPublished,
        public readonly CarbonImmutable $closedAt,
    ) {}

    /**
     * A document's close as a card: why, by whom and what it published.
     */
    public static function ofClose(DocumentClose $close): self
    {
        $closeResource = $close->asResource();

        return self::from([
            'cause' => $closeResource->cause->value,
            'closerId' => $closeResource->closerId,
            'reason' => $closeResource->reason,
            'baseRevision' => (string) $closeResource->baseRevisionNumber,
            'resultRevision' => (string) $closeResource->resultRevisionNumber,
            'isPublished' => $closeResource->isPublished,
            'closedAt' => $closeResource->closedAt,
        ]);
    }
}
