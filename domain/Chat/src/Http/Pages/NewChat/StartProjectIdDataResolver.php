<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\NewChat;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Projects\Contracts\CurrentProject;
use App\Deprecated\Projects\Enums\ProjectSelectionType;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Projects\Models\ProjectFolder;
use App\Deprecated\Resolvers\Projects\ProjectResolver;
use Illuminate\Container\Attributes\Scoped;
use PhpOption\Option;

/**
 * @extends PageDataResolver<string|null>
 *
 * @deprecated
 */
#[Scoped]
final class StartProjectIdDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly CurrentProject $project,
    ) {}

    protected function resolveValue(): string|null
    {
        $selection = $this->project->selection();

        if ($selection->type !== ProjectSelectionType::Project) {
            return null;
        }

        $projectId = $selection->projectId();
        $folder = ProjectResolver::option($projectId)->resolve()->flatMap(self::readyFolderOf(...))->getOrElse(null);

        return $folder?->project_id;
    }

    /**
     * @return Option<ProjectFolder>
     */
    private static function readyFolderOf(Project $project): Option
    {
        return $project->ready_folder;
    }
}
