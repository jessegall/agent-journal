<?php

declare(strict_types=1);

namespace App\Shell\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A module rule bundle as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ModuleRuleBundleResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $projectId,
        public readonly string $module,
        public readonly string $version,
        public readonly string $approverType,
        #[Ulid]
        public readonly string $approverId,
        public readonly CarbonImmutable $approvedAt,
    ) {}
}
