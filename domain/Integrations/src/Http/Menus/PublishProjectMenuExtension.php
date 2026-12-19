<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Menus;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\CreationOptionData;
use App\Http\Data\DialogReferenceData;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Integrations\Commands\CreateRepositoryPublication\CreateRepositoryPublicationCommand;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Enums\RepositoryVisibility;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\RepositoryPublication;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectFilters;
use Illuminate\Support\Str;
use Override;

/**
 * Adds Publish to GitHub to the menu of a project the journal keeps that has no repository elsewhere yet.
 */
final readonly class PublishProjectMenuExtension implements MenuExtension
{
    public function __construct(
        private ProjectsApi $projects,
        private IntegrationRegistry $services,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function menuKey(): string
    {
        return RecordMenu::KEY;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        $reference = RecordReference::findInText($request->subject)->filter(self::isProject(...));
        $project = $reference->flatMap($this->projectOf(...))->filter(self::isPublishable(...));
        $accounts = $this->githubAccounts();

        foreach ($project as $publishable) {
            if ($accounts !== []) {
                return $menu->withForm(__('integrations.publish_form.label'), self::formOf($publishable, $accounts));
            }
        }

        return $menu;
    }

    /**
     * The form that publishes the project: the account, the repository's name and who can see it.
     *
     * @param  ProjectContract  $project
     * @param  list<IntegrationAccount>  $accounts
     * @return CreationFormData
     */
    private static function formOf(ProjectContract $project, array $accounts): CreationFormData
    {
        $label = __('integrations.publish_form.label');

        $url = ReaderActionAddress::withoutRecord(
            CreateRepositoryPublicationCommand::class,
            ['project' => $project->id],
        );

        $accountOptions = array_map(self::accountOptionOf(...), $accounts);
        $visibilityOptions = array_map(self::visibilityOptionOf(...), RepositoryVisibility::cases());
        $name = Str::slug($project->name);
        $firstAccount = Option::fromValue($accounts[0]->id);

        return CreationFormData::of(DialogReferenceData::to(CreateRepositoryPublicationCommand::class), $label, [
            CreationFieldData::choice(
                'account',
                __('integrations.publish_form.account_label'),
                $accountOptions,
                $firstAccount,
            ),
            CreationFieldData::text(
                'name',
                __('integrations.publish_form.name_label'),
                $name,
                Option::fromValue($name),
            ),
            CreationFieldData::choice(
                'visibility',
                __('integrations.publish_form.visibility_label'),
                $visibilityOptions,
                Option::fromValue(RepositoryVisibility::Private->value),
            ),
        ], __('integrations.publish_form.submit_label'), $url);
    }

    /**
     * The connected GitHub accounts that give Git access, newest first.
     *
     * @return list<IntegrationAccount>
     */
    private function githubAccounts(): array
    {
        return $this->services->find(IntegrationManifestData::GITHUB)->map(self::accountsOf(...))->getOrElse([]);
    }

    /**
     * The connected accounts the service's file grants, newest first.
     *
     * @param  IntegrationManifestData  $service
     * @return list<IntegrationAccount>
     */
    private static function accountsOf(IntegrationManifestData $service): array
    {
        return IntegrationAccount::query()->approvedFor($service)->latest()->get()->values()->all();
    }

    /**
     * The project the reference names; none when it is gone.
     *
     * @param  RecordReference  $record
     * @return Option<ProjectContract>
     */
    private function projectOf(RecordReference $record): Option
    {
        return $this->projects->find($record->id, ProjectFilters::all()->withRepository());
    }

    /**
     * The account as a choice of the form.
     */
    private static function accountOptionOf(IntegrationAccount $account): CreationOptionData
    {
        return CreationOptionData::from([
            'value' => $account->id,
            'label' => $account->title(),
        ]);
    }

    /**
     * Who can see the repository, as a choice of the form.
     */
    private static function visibilityOptionOf(RepositoryVisibility $visibility): CreationOptionData
    {
        return CreationOptionData::from([
            'value' => $visibility->value,
            'label' => $visibility->label(),
        ]);
    }

    /**
     * Whether the reference names a project.
     */
    private static function isProject(RecordReference $record): bool
    {
        return $record->isOf(Project::class);
    }

    /**
     * Whether the project can be published and is not being published now.
     */
    private static function isPublishable(ProjectContract $project): bool
    {
        return $project->isPublishable() && RepositoryPublication::query()->runningFor($project->id)->doesntExist();
    }
}
