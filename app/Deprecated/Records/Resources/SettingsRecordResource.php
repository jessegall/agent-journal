<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A settings record as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class SettingsRecordResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $owner,
        public readonly int $revision,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
    ) {}
}
