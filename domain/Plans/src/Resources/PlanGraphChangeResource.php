<?php

declare(strict_types=1);

namespace Domain\Plans\Resources;

use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use Carbon\CarbonImmutable;
use Domain\Plans\Data\PlanGraphUndo;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Data\TaskGraphSuggestion;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A plan graph change as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class PlanGraphChangeResource extends Resource
{
    /**
     * @param  RelatedResource<PlanResource>  $plan
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $planId,
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        public readonly TaskGraphSuggestion|null $suggestion,
        public readonly PlanGraphUndo|null $undo,
        public readonly CarbonImmutable $expiresAt,
        #[RelatedResourceOf(Plan::class)]
        public readonly RelatedResource $plan = new RelatedResource(),
    ) {}
}
