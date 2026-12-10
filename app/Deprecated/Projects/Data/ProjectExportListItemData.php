<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Data;

use App\Deprecated\Projects\Dtos\ProjectExport;
use App\Deprecated\Projects\Enums\ProjectFolderDiagnostic;
use App\Deprecated\Projects\Enums\ProjectFolderStatus;
use App\Deprecated\Projects\Models\ProjectFolder;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One folder of the machine, as the owner sees it on the Projects page: its machine path, whether the agent daemon
 * holds it yet, and once it is connected, the project it belongs to and how its preparation stands.
 *
 * @deprecated
 */
#[TypeScript]
final class ProjectExportListItemData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly string $machinePath,
        #[Ulid]
        public readonly string|null $projectId,
        public readonly ProjectFolderStatus|null $status,
        public readonly string|null $diagnostic,
        public readonly bool $isBound,
    ) {}

    public static function fromExport(ProjectExport $export, ProjectFolder|null $folder = null): self
    {
        $diagnostic = ProjectFolderDiagnostic::sentenceFor($folder?->diagnostic);

        $name = self::nameOf($export, $folder);

        return new self(
            $export->id,
            $name,
            $export->hostPath,
            $folder?->project_id,
            $folder?->status,
            $diagnostic,
            true,
        );
    }

    /**
     * A folder the owner asked for, which the updater has not bound into the agent daemon yet.
     */
    public static function fromWaiting(ProjectExport $export): self
    {
        $name = basename($export->hostPath);

        return new self($export->id, $name, $export->hostPath, null, null, null, false);
    }

    /**
     * A folder's project names it; a folder that is no project yet is named for the last part of its path.
     */
    private static function nameOf(ProjectExport $export, ProjectFolder|null $folder = null): string
    {
        if ($folder === null) {
            return basename($export->hostPath);
        }

        return $folder->project->label;
    }
}
