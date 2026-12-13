<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Http\Data\CreationFormData;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Projects\Commands\CancelProjectLink\CancelProjectLinkCommand;
use Domain\Projects\Commands\ConfirmProjectLink\ConfirmProjectLinkCommand;
use Domain\Projects\Commands\CreateProjectStorage\CreateProjectStorageCommand;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Commands\StartStorageInspection\StartStorageInspectionCommand;
use Domain\Projects\Enums\ProjectLinkStatus;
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

        return self::of(self::filesActionsOf($project, $inspection))
            ->withForm(__('projects.actions.link'), $link)
            ->withDelete(DeleteProjectCommand::class, $project->id, __('projects.actions.delete_question'), __('projects.actions.deleted'));
    }

    /**
     * Making a volume for the files of a project that has no folder.
     */
    private static function storageActionOf(Project $project): PageActionData
    {
        return PageActionData::ofCommand(__('projects.actions.make_place'), CreateProjectStorageCommand::class, $project->id, [
            'notice' => __('projects.actions.making_place'),
        ]);
    }

    /**
     * The actions on the project's files: inspecting them, and making a volume for them while the project has no place for them.
     *
     * @return list<PageActionData>
     */
    private static function filesActionsOf(Project $project, PageActionData $inspection): array
    {
        $hasStorage = $project->folderLocation()->isDefined() || $project->hasVolumeStorages();

        $isReported = $project->linkStatus()->filter(static fn (ProjectLinkStatus $status): bool => $status === ProjectLinkStatus::Reported)->isDefined();

        if ($isReported) {
            return [
                PageActionData::ofCommand(__('projects.actions.confirm_folder'), ConfirmProjectLinkCommand::class, $project->id, [
                    'notice' => __('projects.actions.folder_confirmed'),
                ]),
                PageActionData::ofCommand(__('projects.actions.cancel_folder'), CancelProjectLinkCommand::class, $project->id, [
                    'notice' => __('projects.actions.folder_cancelled'),
                ]),
                $inspection,
            ];
        }

        if ($hasStorage) {
            return [
                $inspection,
            ];
        }

        return [
            $inspection,
            self::storageActionOf($project),
        ];
    }
}
