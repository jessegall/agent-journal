<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\NewChat;

use App\Http\Pages\Resolver;
use App\Projects\Contracts\CurrentProject;
use App\Projects\Enums\ProjectSelectionType;
use App\Projects\Models\ProjectFolder;

/** @extends Resolver<string|null> */
final class SelectedStartProjectResolver extends Resolver
{
    public function __construct(private readonly CurrentProject $project) {}

    public function resolve(): string|null
    {
        $selection = $this->project->selection();

        if ($selection->type !== ProjectSelectionType::Project) {
            return null;
        }

        $projectId = $selection->projectId();
        $folder = ProjectFolder::findReadyOfProject($projectId);

        return $folder?->project_id;
    }
}
