<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Data;

use App\Deprecated\Data\Attributes\Rules\ExternalId;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One repository the owner's connected account can read, as a repository list shows it.
 *
 * @deprecated
 */
#[TypeScript]
final class RepositoryData extends Data
{
    public function __construct(
        #[ExternalId('GitHub')]
        public readonly string $id,
        public readonly string $fullName,
        public readonly bool $isPrivate,
        public readonly string|null $description = null,
        public readonly string|null $updatedAt = null,
    ) {}
}
