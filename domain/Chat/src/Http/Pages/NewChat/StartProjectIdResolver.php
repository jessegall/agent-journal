<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\NewChat;

use App\Http\Pages\PageDataResolver;
use App\Projects\Contracts\CurrentProject;
use App\Projects\Enums\ProjectSelectionType;
use App\Resolvers\Projects\ProjectFolderResolver;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends PageDataResolver<string|null>
 */
#[Scoped]
final class StartProjectIdResolver extends PageDataResolver
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private readonly ProjectFolderResolver $folder,

        // ----------[ Dependencies ]----------

        private readonly CurrentProject $project,

    ) {}

    protected function resolveValue(): string|null
    {
        $selection = $this->project->selection();

        if ($selection->type !== ProjectSelectionType::Project) {
            return null;
        }

        $projectId = $selection->projectId();
        $folder = $this->folder->readyForProject($projectId)->optional()->resolve()->getOrElse(null);

        return $folder?->project_id;
    }
}
