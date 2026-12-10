<?php

declare(strict_types=1);

namespace App\Projects\Data;

use App\Http\Pages\ListPage\Data\ListPageItemData;
use App\Http\View\Projects\ProjectListItemData;
use App\Projects\Models\ProjectFolder;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class ProjectChoiceData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $label,
        public readonly bool $isReady,
        public readonly bool $allowsWorktrees,
        public readonly ListPageItemData $item,
    ) {}

    /**
     * A project as a choice, drawn as the same list item as everywhere else, with the folder it is linked to.
     */
    public static function forProject(ProjectData $project, ProjectFolder|null $folder = null, string|null $folderPath = null): self
    {
        $item = ProjectListItemData::fromFolder($project->id, $project->label, $folderPath);
        $isReady = $folder !== null;
        $allowsWorktrees = $isReady && $folder->allows_worktrees;

        return new self($project->id, $project->label, $isReady, $allowsWorktrees, $item);
    }
}
