<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Data;

use App\Deprecated\Projects\Enums\ProjectExportAttemptStatus;
use App\Deprecated\Projects\Models\ProjectExportAttempt;
use App\Deprecated\Projects\Resources\ProjectExportAttemptResource;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The owner's open request to add a folder by its script, as the Add project dialog shows it: never its code, and
 * the reported path only while it awaits the owner's yes.
 *
 * @deprecated
 */
#[TypeScript]
final class ProjectExportAttemptData extends Data
{
    #[Computed, Ulid]
    public string $id {
        get => $this->attempt->id;
    }

    #[Computed]
    public ProjectExportAttemptStatus $status {
        get => $this->attempt->status;
    }

    #[Computed]
    public string|null $folderName {
        get => $this->attempt->folderName;
    }

    #[Computed]
    public string|null $reportedPath {
        get => $this->attempt->reportedPath;
    }

    #[Computed]
    public string|null $hostMachineName {
        get => $this->attempt->hostMachineName;
    }

    #[Computed]
    public CarbonImmutable $expiresAt {
        get => $this->attempt->expiresAt;
    }

    public function __construct(
        #[Hidden]
        public readonly ProjectExportAttemptResource $attempt,
    ) {}

    /**
     * The attempt as its Resource gives it.
     */
    public static function fromProjectExportAttempt(ProjectExportAttempt $attempt): self
    {
        return new self($attempt->asResource());
    }
}
