<?php

declare(strict_types=1);

namespace App\Projects\Resources;

use App\Projects\Enums\ProjectExportAttemptStatus;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A project export attempt as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ProjectExportAttemptResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        public readonly ProjectExportAttemptStatus $status,
        public readonly string|null $folderName,
        public readonly string|null $reportedPath,
        public readonly string|null $hostMachineName,
        public readonly CarbonImmutable $expiresAt,
        public readonly CarbonImmutable $createdAt,
        public readonly CarbonImmutable $updatedAt,
    ) {}
}
