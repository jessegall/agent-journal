<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Enums\IconMark;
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
        $item = self::of($project->id, $project->name, Icon::Project, route('projects.show', $project->id));

        foreach ($project->folderLocation() as $location) {
            $item = $item->withLine($location);
        }

        if ($project->remote->isDefined()) {
            return $item->withMark(IconMark::Github, __('projects.list.cloned_label'));
        }

        foreach ($project->linkStatus() as $status) {
            return $status->markOn($item);
        }

        return $item;
    }
}
