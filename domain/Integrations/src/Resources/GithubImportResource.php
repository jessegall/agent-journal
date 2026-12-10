<?php

declare(strict_types=1);

namespace Domain\Integrations\Resources;

use App\Deprecated\Data\Attributes\Rules\ExternalId;
use Carbon\CarbonImmutable;
use Domain\Integrations\Data\GithubCloneOutputData;
use Domain\Integrations\Enums\GithubImportStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A clone of a picked repository as it leaves its model: the repository, its project folder's export, where it stands
 * and why it failed, never its credential.
 *
 * @deprecated
 */
#[TypeScript]
final class GithubImportResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[ExternalId('GitHub')]
        public readonly string $repositoryId,
        public readonly string $fullName,
        #[ExternalId('Host')]
        public readonly string $exportId,
        public readonly GithubImportStatus $status,
        public readonly string|null $failure = null,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
        public readonly int|null $progressPercent = null,
        public readonly string|null $progressReceived = null,
        public readonly GithubCloneOutputData|null $failureOutput = null,
    ) {}
}
