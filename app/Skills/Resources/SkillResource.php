<?php

declare(strict_types=1);

namespace App\Skills\Resources;

use App\Records\Concerns\IncludesNumberFields;
use App\Records\RecordNumber;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A skill as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class SkillResource extends Resource
{
    use IncludesNumberFields;

    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Hidden]
        public readonly RecordNumber $recordNumber,
        public readonly string $key,
        public readonly string $ownerType,
        #[Ulid]
        public readonly string $ownerId,
        public readonly string|null $environment = null,
        public readonly CarbonImmutable|null $retiredAt = null,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
    ) {}
}
