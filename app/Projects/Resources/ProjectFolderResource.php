<?php

declare(strict_types=1);

namespace App\Projects\Resources;

use App\Projects\Enums\ProjectFolderStatus;
use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\RecordMetadata;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A project folder as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ProjectFolderResource extends Resource
{
    use IncludesRecordMetadata;

    public function __construct(
        #[Ulid]
        public readonly string $projectId,
        public readonly string|null $sourceIdentity,
        public readonly int $generation,
        public readonly ProjectFolderStatus $status,
        public readonly string|null $diagnostic,
        public readonly bool $allowsDirectWrite,
        public readonly string|null $writeDiagnostic,
        public readonly bool $allowsWorktrees,
        public readonly string|null $worktreeDiagnostic,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
    ) {}
}
