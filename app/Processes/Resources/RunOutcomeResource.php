<?php

declare(strict_types=1);

namespace App\Processes\Resources;

use App\Processes\Enums\RunLogicalResult;
use App\Processes\Enums\RunResultSource;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A run outcome as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class RunOutcomeResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly RunLogicalResult $result,
        public readonly RunResultSource $source,
        public readonly int $version,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
    ) {}
}
