<?php

declare(strict_types=1);

namespace App\Projects\Data;

use App\Models\Projects\ProjectFolder;
use App\Projects\Enums\ProjectFolderStatus;
use App\Projects\Values\ProjectExport;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One folder the installation exports, as the owner sees it on the Projects page: its machine path, and once it is
 * connected, the project it belongs to and how its preparation stands.
 */
#[TypeScript]
final class ProjectExportRowData extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $machinePath,
        public readonly string|null $projectId,
        public readonly ProjectFolderStatus|null $status,
        public readonly string|null $diagnostic,
    ) {}

    public static function fromExport(ProjectExport $export, ProjectFolder|null $folder): self
    {
        return new self(
            $export->id,
            $export->hostPath,
            $folder?->project_id,
            $folder?->status,
            $folder?->diagnostic,
        );
    }
}
