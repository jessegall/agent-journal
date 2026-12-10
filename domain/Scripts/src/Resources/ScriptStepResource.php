<?php

declare(strict_types=1);

namespace Domain\Scripts\Resources;

use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\States\Engine\Enums\StepStatus;
use Carbon\CarbonImmutable;
use Domain\Scripts\Models\ScriptRun;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A profile step result as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ScriptStepResource extends Resource
{
    /**
     * @param  RelatedResource<ScriptRunResource>  $scriptRun
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $scriptRunId,
        public readonly string $stepReference,
        public readonly StepStatus $status,
        public readonly string|null $port = null,
        public readonly string|null $evidence = null,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
        #[RelatedResourceOf(ScriptRun::class)]
        public readonly RelatedResource $scriptRun = new RelatedResource(),
    ) {}
}
