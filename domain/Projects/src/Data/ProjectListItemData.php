<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Http\Data\ListPageItemData;
use App\Http\Enums\Icon;
use Domain\Projects\Models\Project;

/**
 * A project as an item of its list, built from the model.
 */
final class ProjectListItemData extends ListPageItemData
{
    /**
     * The project as an item of the projects list.
     */
    public static function fromProject(Project $project): ListPageItemData
    {
        $href = route('projects.show', $project->id);
        $item = self::of($project->id, $project->name, Icon::Project, $href)->withLine($project->folder);

        foreach ($project->linkStatus() as $status) {
            $item = $status->markOn($item);
        }

        return $item;
    }
}
