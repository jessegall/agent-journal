<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Dialogs;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Actors\CurrentActor;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\CreationOptionData;
use App\Http\Data\DialogReferenceData;
use App\Http\Dialogs\FormDialog;
use App\Http\Requests\DialogRequest;
use Domain\Projects\Commands\CloneProjectRepository\CloneProjectRepositoryCommand;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\RemoteRepositoryReader;
use Domain\Projects\Support\RemoteSettingsReader;
use Domain\Projects\Support\RepositoryHostReader;
use Override;

/**
 * Clones the repository of a project whose files are only on the user's machine, on the branch chosen from those the
 * repository has now.
 */
#[Policy(Project::class, Authorize::Update)]
final readonly class CloneRepositoryDialog extends FormDialog
{
    public function __construct(
        private DialogRequest $request,
        private RemoteRepositoryReader $repositories,
        private RemoteSettingsReader $remotes,
        private CurrentActor $current,
        private RepositoryHostReader $hosts,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): CreationFormData
    {
        $project = Project::query()->findOrFail($this->request->recordId());
        $address = $this->addressOf($project)->getOrThrow(ProjectRefused::noRepository());

        $dialog = DialogReferenceData::forRecord(self::class, $project->id);
        $branch = $this->branchFieldOf($project, $address);
        $cloning = self::cloningOf($project);
        $notice = new Some($this->noticeOf($address));

        return CreationFormData::of(
            $dialog,
            __('projects.actions.clone'),
            [$branch],
            __('projects.clone_repository_dialog.submit'),
            $cloning,
            $notice,
        );
    }

    /**
     * Where the repository of the project is cloned from; none without one.
     *
     * @param  Project  $project
     * @return Option<string>
     */
    private function addressOf(Project $project): Option
    {
        $userId = $this->current->actor()->actorId();

        return $project->remoteAddress()
            ->flatMap($this->remotes->connectedAddressOf(?, $userId))
            ->orElse($project->cloneAddress());
    }

    /**
     * Which repository is cloned, with whose account, and who can open its files.
     */
    private function noticeOf(string $address): string
    {
        $accounts = $this->remotes->accountNamesFor($address, $this->current->actor()->actorId());

        return trans_choice('projects.clone_repository_dialog.notice', $accounts, [
            'repository' => $this->hosts->nameOf($address),
            'accounts' => implode(', ', $accounts),
        ]);
    }

    /**
     * The address the form is sent to, with what the page says once the clone goes on.
     */
    private static function cloningOf(Project $project): string
    {
        return ReaderActionAddress::of(CloneProjectRepositoryCommand::class, $project->id, [
            'notice' => __('projects.clone_repository_dialog.cloning'),
        ]);
    }

    /**
     * The branches of the repository at the address, starting with the one the project was cloned on before, else its
     * default branch; a repository that could not be read says so under the field.
     */
    private function branchFieldOf(Project $project, string $address): CreationFieldData
    {
        $branches = $this->repositories->branchesOf($address, $this->current->actor()->actorId())->getOrElse([]);
        $first = Option::fromValue(array_first($branches));
        $chosen = $project->branch->filter(in_array(?, $branches, true));
        $label = __('projects.pages.setups.new.branch_label');
        $options = array_values(CreationOptionData::collect($branches));
        $hint = Option::when($branches === [], __('projects.clone_repository_dialog.unreadable'));

        return CreationFieldData::choice('branch', $label, $options, $chosen->orElse($first), hint: $hint);
    }
}
