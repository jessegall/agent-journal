<?php

declare(strict_types=1);

namespace App\Projects\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A project as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ProjectResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $key,
        public readonly string $label,
        public readonly string $folderName,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
    ) {}
}
