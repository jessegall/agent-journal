<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\UserActorType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Actions\PageActionAccess;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageActionData;
use Domain\Projects\Commands\ChangeProjectCopy\ChangeProjectCopyCommand;
use Domain\Projects\Data\ProjectActionsData;
use Domain\Projects\Data\ProjectCopySettingsData;
use Domain\Projects\Enums\ProjectLinkStatus;
use Domain\Projects\Events\ProjectCopyChanged;
use Domain\Projects\Events\ProjectLinkCreated;
use Domain\Projects\Events\ProjectLinkFolderUnlinked;
use Domain\Projects\Events\ProjectLinkUpdated;
use Domain\Projects\Http\Requests\ProjectRequest;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLink;

/**
 * Reads a project's copy settings only for a user who may change them.
 */
final readonly class ProjectCopySettingsReader
{
    public function __construct(
        private ProjectRequest $request,
        private CurrentActor $current,
        private UserActorType $users,
        private PageActionAccess $access,
    ) {}

    /**
     * The persisted settings and their page action when the viewer may edit them.
     *
     * @return Option<ProjectCopySettingsData>
     */
    public function read(): Option
    {
        $actor = $this->current->actor();

        if (! $this->users->includes($actor)) {
            return new None();
        }

        $project = $this->request->project();
        $label = __('projects.copy.save');
        $save = PageActionData::ofCommand($label, ChangeProjectCopyCommand::class, $project->id);

        if (! $this->access->allows($save, $actor)) {
            return new None();
        }

        $link = ProjectActionsData::linkActionOf($project);

        $folders = $project->links()->where('status', ProjectLinkStatus::Linked)
            ->limit(100)->get()->map(self::folderOf(...))->values()->all();

        return new Some(new ProjectCopySettingsData(
            $project->also_send,
            $save,
            $link,
            $folders,
            $project->linkCommand(),
            $project->prepare_command,
        ));
    }

    /**
     * The events that refresh the copy settings of this project alone.
     *
     * @return list<string>
     */
    public function reloadEvents(): array
    {
        $project = $this->request->project();
        $record = RecordReference::to(Project::class, $project->id);

        return DataResolver::broadcastNamesAt([
            ProjectCopyChanged::class,
            ProjectLinkCreated::class,
            ProjectLinkUpdated::class,
            ProjectLinkFolderUnlinked::class,
        ], [$record]);
    }

    /**
     * The machine name and its recorded folder.
     *
     * @param  ProjectLink  $link
     * @return array{machine: string, folder: string}
     */
    private static function folderOf(ProjectLink $link): array
    {
        return [
            'machine' => $link->machine->get(),
            'folder' => $link->folder->get(),
        ];
    }
}
