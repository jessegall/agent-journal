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
use App\Http\Menus\Attributes\ExtendsMenu;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Integrations\Commands\CreateRepositoryPublication\CreateRepositoryPublicationCommand;
use Domain\Integrations\Enums\RepositoryVisibility;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\PublishableProjectReader;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Models\Project;
use Illuminate\Support\Str;
use Override;

/**
 * Adds Publish to the menu of a project the journal keeps that has no repository elsewhere yet.
 */
#[ExtendsMenu(RecordMenu::KEY)]
final readonly class PublishProjectMenuExtension implements MenuExtension
{
    public function __construct(
        private PublishableProjectReader $projects,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        $reference = RecordReference::findInText($request->subject)->filter(self::isProject(...));
        $project = $reference->flatMap($this->projectOf(...));
        $accounts = $this->projects->accountsOf($request->actor);

        foreach ($project as $publishable) {
            if ($accounts !== []) {
                $label = $this->projects->publishLabelFor($accounts);
                $form = $this->formOf($publishable, $accounts);

                return $menu->withForm($label, $form);
            }
        }

        return $menu;
    }

    /**
     * The form that publishes the project: the account, the group at a service that has them, the repository's name and
     * who can see it.
     *
     * @param  ProjectContract  $project
     * @param  list<IntegrationAccount>  $accounts
     * @return CreationFormData
     */
    private function formOf(ProjectContract $project, array $accounts): CreationFormData
    {
        $label = $this->projects->publishLabelFor($accounts);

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
            ...$this->groupFieldsOf($accounts),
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
     * The field for the group the project goes to; none when no account is at a service with groups.
     *
     * @param  list<IntegrationAccount>  $accounts
     * @return list<CreationFieldData>
     */
    private function groupFieldsOf(array $accounts): array
    {
        if (! $this->projects->hasGroups($accounts)) {
            return [];
        }

        $label = __('integrations.publish_form.group_label');
        $placeholder = __('integrations.publish_form.group_placeholder');

        return [CreationFieldData::text('group', $label, $placeholder)];
    }

    /**
     * The project the reference names; none when it cannot be published now.
     *
     * @param  RecordReference  $record
     * @return Option<ProjectContract>
     */
    private function projectOf(RecordReference $record): Option
    {
        return $this->projects->find($record->id);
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
}
