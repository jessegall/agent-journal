<?php

declare(strict_types=1);

namespace App\Connections\Data;

use App\Models\Projects\ProjectImport;
use App\Projects\Enums\ProjectImportStatus;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One of the owner's imports as the Connections window lists it: its label, where it stands, why it failed, and its
 * project once it is published.
 */
#[TypeScript]
final class ProjectImportRowData extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $label,
        public readonly ProjectImportStatus $status,
        public readonly string|null $failure,
        public readonly string|null $projectId,
    ) {}

    public static function fromImport(ProjectImport $import): self
    {
        return new self($import->id, $import->label, $import->status, $import->failure, $import->project_id);
    }
}
