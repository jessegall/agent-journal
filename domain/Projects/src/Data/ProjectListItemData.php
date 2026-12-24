<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use Domain\Projects\Dto\ProjectSource;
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

        $source = ProjectSource::from($project);
        $item = $item->withTypedLine($source->type->label(), $source->location);

        foreach ($project->remote as $remote) {
            $isOnGithub = ProjectSource::siteOf($remote)->isDefined();

            return $item->withIcon($isOnGithub ? Icon::Github : Icon::Branch);
        }

        foreach ($project->linkStatus() as $status) {
            return $status->showOn($item);
        }

        return $item;
    }
}
