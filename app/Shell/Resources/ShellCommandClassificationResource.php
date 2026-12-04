<?php

declare(strict_types=1);

namespace App\Shell\Resources;

use App\Shell\Data\ReaderDefinition;
use App\Shell\Enums\ShellCommandGroup;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A program's classification as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ShellCommandClassificationResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $projectId,
        public readonly string $program,
        public readonly ShellCommandGroup $group,
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        public readonly ReaderDefinition|null $reader,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
