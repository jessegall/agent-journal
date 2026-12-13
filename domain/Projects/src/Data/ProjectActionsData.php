<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Http\Data\CreationFormData;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Commands\StartStorageInspection\StartStorageInspectionCommand;
use Domain\Projects\Models\Project;

/**
 * A project's actions, in its list item's menu and on its page, built from the model.
 */
final class ProjectActionsData extends RecordActionsData
{
    private const string LINK_DIALOG = 'projects.link';

    /**
     * Linking a folder of the user's machine to the project, then deleting it.
     */
    public static function fromProject(Project $project): self
    {
        $url = route('projects.link', $project->id);
        $link = CreationFormData::of(self::LINK_DIALOG, __('projects.actions.link'), [], __('projects.actions.link_submit'), $url);

        $inspection = PageActionData::ofCommand(__('projects.actions.check_files'), StartStorageInspectionCommand::class, $project->id, [
            'notice' => __('projects.actions.checking_files'),
        ]);

        return self::of([$inspection])
            ->withForm(__('projects.actions.link'), $link)
            ->withDelete(DeleteProjectCommand::class, $project->id, __('projects.actions.delete_question'), __('projects.actions.deleted'));
    }
}
