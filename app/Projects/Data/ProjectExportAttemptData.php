<?php

declare(strict_types=1);

namespace App\Projects\Data;

use App\Projects\Enums\ProjectExportAttemptStatus;
use App\Projects\Models\ProjectExportAttempt;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The owner's open request to add a folder by its script, as the Add project dialog shows it: never its code, and
 * the reported path only while it awaits the owner's yes.
 */
#[TypeScript]
final class ProjectExportAttemptData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly ProjectExportAttemptStatus $status,
        public readonly string|null $folderName,
        public readonly string|null $reportedPath,
        public readonly string|null $hostMachineName,
        public readonly CarbonImmutable $expiresAt,
    ) {}

    /**
     * The attempt as its Resource gives it.
     */
    public static function fromProjectExportAttempt(ProjectExportAttempt $attempt): self
    {
        return self::from($attempt->asResource());
    }
}
