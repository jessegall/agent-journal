<?php

declare(strict_types=1);

namespace App\Projects\Data;

use App\Projects\Models\ProjectFolder;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class ProjectChoiceData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $label,
        public readonly bool $isReady,
        public readonly bool $allowsWorktrees,
    ) {}

    public static function forProject(ProjectData $project, ProjectFolder|null $folder): self
    {
        return self::from([
            'id' => $project->id,
            'label' => $project->label,
            'isReady' => $folder !== null,
            'allowsWorktrees' => $folder !== null && $folder->allows_worktrees,
        ]);
    }
}
