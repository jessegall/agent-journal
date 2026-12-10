<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Data;

use App\Deprecated\Data\Attributes\Rules\ExternalId;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Projects\Data\CloneProgressData;

/**
 * The owner's latest repository import, with its folder and current step.
 *
 * @deprecated
 */
#[TypeScript]
final class RepositoryImportData extends Data
{
    /**
     * @param  list<string>  $failureOutput
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[ExternalId('GitHub')]
        public readonly string $repositoryId,
        public readonly string $fullName,
        public readonly string $folder,
        public readonly string $status,
        public readonly bool $hasEnded,
        public readonly string|null $failure,
        public readonly array $failureOutput,
        public readonly CloneProgressData|Optional $progress = new Optional(),
        public readonly string|Optional $stopAddress = new Optional(),
    ) {}
}
