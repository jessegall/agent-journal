<?php

declare(strict_types=1);

namespace App\Processes\Resources;

use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Processes\Enums\RunLogicalResult;
use App\Processes\Models\ProcessRun;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A run result conflict as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class RunResultConflictResource extends Resource
{
    /**
     * @param  RelatedResource<ProcessRunResource>  $run
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly RunLogicalResult $keptResult,
        public readonly RunLogicalResult $offeredResult,
        public readonly CarbonImmutable|null $createdAt = null,
        #[RelatedResourceOf(ProcessRun::class)]
        public readonly RelatedResource $run = new RelatedResource(),
    ) {}
}
