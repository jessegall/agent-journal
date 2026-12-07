<?php

declare(strict_types=1);

namespace App\Projects\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A folder on another machine linked to the journal: its project, the machine's name and the folder's path there.
 */
#[TypeScript]
final class HostMachineFolderResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $projectId,
        public readonly string $hostMachineName,
        public readonly string $path,
        public readonly CarbonImmutable|null $createdAt = null,
    ) {}
}
