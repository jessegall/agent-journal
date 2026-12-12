<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Http\Data\CreationFormData;
use App\Http\Data\RecordActionsData;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Models\Project;

/**
 * A project's actions, in its list item's menu and on its page, built from the model.
 */
final class ProjectActionsData extends RecordActionsData
{
    private const string LINK = 'Link a folder';

    private const string LINK_DIALOG = 'projects.link';

    private const string LINK_SUBMIT = 'Make the link line';

    private const string DELETE_QUESTION = 'Delete this project? Its folder on your machine stays.';

    private const string DELETED = 'Project deleted.';

    /**
     * Linking a folder of the user's machine to the project, then deleting it.
     */
    public static function fromProject(Project $project): self
    {
        $url = route('projects.link', $project->id);
        $link = CreationFormData::of(self::LINK_DIALOG, self::LINK, [], self::LINK_SUBMIT, $url);

        return self::of([])
            ->withForm(self::LINK, $link)
            ->withDelete(DeleteProjectCommand::class, $project->id, self::DELETE_QUESTION, self::DELETED);
    }
}
