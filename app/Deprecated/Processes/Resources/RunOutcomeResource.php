<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Resources;

use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Processes\Enums\RunLogicalResult;
use App\Deprecated\Processes\Enums\RunResultSource;
use App\Deprecated\Processes\Models\ProcessRun;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A run outcome as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class RunOutcomeResource extends Resource
{
    /**
     * @param  RelatedResource<ProcessRunResource>  $run
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly RunLogicalResult $result,
        public readonly RunResultSource $source,
        public readonly int $version,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
        #[RelatedResourceOf(ProcessRun::class)]
        public readonly RelatedResource $run = new RelatedResource(),
    ) {}
}
