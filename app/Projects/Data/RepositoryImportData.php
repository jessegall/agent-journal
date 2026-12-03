<?php

declare(strict_types=1);

namespace App\Projects\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The owner's latest repository import, with its folder and current step.
 */
#[TypeScript]
final class RepositoryImportData extends Data
{
    /** @param list<string> $failureOutput */
    public function __construct(
        public readonly string $id,
        public readonly string $repositoryId,
        public readonly string $fullName,
        public readonly string $folder,
        public readonly string $status,
        public readonly string|null $failure,
        public readonly array $failureOutput,
        public readonly CloneProgressData|Optional $progress = new Optional(),
        public readonly string|Optional $stopAddress = new Optional(),
    ) {}
}
