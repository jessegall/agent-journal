<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Models\Project;

/**
 * A project's actions, in its list item's menu and on its page, built from the model.
 */
final class ProjectActionsData extends RecordActionsData
{
    private const string DELETE_LABEL = 'Delete';

    private const string DELETE_QUESTION = 'Delete this project? Its folder on your machine stays.';

    private const string DELETED = 'Project deleted.';

    /**
     * Deleting the project, once it is confirmed.
     */
    public static function fromProject(Project $project): self
    {
        $after = route('projects.index', absolute: false);

        $values = [
            'after' => $after,
        ];

        $delete = PageActionData::deleteThrough(
            self::DELETE_LABEL,
            DeleteProjectCommand::class,
            $project->id,
            self::DELETE_QUESTION,
            self::DELETED,
            $values,
        );

        return self::of([$delete]);
    }
}
