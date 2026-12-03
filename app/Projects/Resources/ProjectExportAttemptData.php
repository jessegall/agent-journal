<?php

declare(strict_types=1);

namespace App\Projects\Resources;

use App\Projects\Enums\ProjectExportAttemptStatus;
use App\Projects\Models\ProjectExportAttempt;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The owner's open request to add a folder by its script, as the Add project dialog shows it: never its code, and
 * the reported path only while it awaits the owner's yes.
 */
#[TypeScript]
final class ProjectExportAttemptData extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly ProjectExportAttemptStatus $status,
        public readonly string|null $folderName,
        public readonly string|null $reportedPath,
        public readonly CarbonImmutable $expiresAt,
    ) {}

    public static function fromAttempt(ProjectExportAttempt $attempt): self
    {
        return new self(
            $attempt->id,
            $attempt->status,
            $attempt->folder_name,
            $attempt->reported_path,
            $attempt->expires_at,
        );
    }
}
