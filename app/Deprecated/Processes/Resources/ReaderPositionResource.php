<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Resources;

use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Processes\Enums\InterpretationStatus;
use App\Deprecated\Processes\Enums\PositionPurpose;
use App\Deprecated\Processes\Models\ReaderRevision;
use App\Deprecated\Processes\Models\SegmentRun;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A reader position as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ReaderPositionResource extends Resource
{
    /**
     * @param  RelatedResource<ReaderRevisionResource>  $readerRevision
     * @param  RelatedResource<SegmentRunResource>  $segmentRun
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $segmentRunId,
        #[Ulid]
        public readonly string $readerRevisionId,
        public readonly PositionPurpose $purpose,
        public readonly InterpretationStatus $interpretation,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
        #[RelatedResourceOf(ReaderRevision::class)]
        public readonly RelatedResource $readerRevision = new RelatedResource(),
        #[RelatedResourceOf(SegmentRun::class)]
        public readonly RelatedResource $segmentRun = new RelatedResource(),
    ) {}
}
