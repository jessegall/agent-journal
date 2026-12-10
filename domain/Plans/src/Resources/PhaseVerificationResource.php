<?php

declare(strict_types=1);

namespace Domain\Plans\Resources;

use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use Carbon\CarbonImmutable;
use Domain\Plans\Models\Phase;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A phase check as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class PhaseVerificationResource extends Resource
{
    /**
     * @param  RelatedResource<PhaseResource>  $phase
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $phaseId,
        public readonly string $operation,
        public readonly string $outcome,
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        public readonly CarbonImmutable $recordedAt,
        #[RelatedResourceOf(Phase::class)]
        public readonly RelatedResource $phase = new RelatedResource(),
    ) {}
}
