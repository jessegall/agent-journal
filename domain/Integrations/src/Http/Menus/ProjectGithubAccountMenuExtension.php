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
use Domain\Integrations\Commands\ChooseProjectGithubAccount\ChooseProjectGithubAccountCommand;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\ProjectGithubAccount;
use Domain\Integrations\Support\PublishableProjectReader;
use Domain\Projects\Models\Project;
use Override;

/**
 * Adds the choice of the GitHub connection to the menu of a project that came from GitHub or was published to it.
 */
#[ExtendsMenu(RecordMenu::KEY)]
final readonly class ProjectGithubAccountMenuExtension implements MenuExtension
{
    public function __construct(private PublishableProjectReader $projects) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        $accounts = $this->projects->githubAccountsOf($request->actor);

        $project = RecordReference::findInText($request->subject)
            ->filter(static fn (RecordReference $record): bool => $record->isOf(Project::class));

        if ($accounts === []) {
            return $menu;
        }

        foreach ($project->flatMap(self::chosenOf(...)) as $chosen) {
            return $menu->withForm(__('integrations.project_account.label'), self::formOf($chosen, $accounts));
        }

        return $menu;
    }

    /**
     * What the project uses now; none for one that is on no repository of GitHub.
     *
     * @param  RecordReference  $project
     * @return Option<ProjectGithubAccount>
     */
    private static function chosenOf(RecordReference $project): Option
    {
        return ProjectGithubAccount::query()->forProject($project->id)->option();
    }

    /**
     * The form that gives the project another account, which starts with the one it uses.
     *
     * @param  ProjectGithubAccount  $chosen
     * @param  list<IntegrationAccount>  $accounts
     * @return CreationFormData
     */
    private static function formOf(ProjectGithubAccount $chosen, array $accounts): CreationFormData
    {
        $title = __('integrations.project_account.title', ['repository' => $chosen->repository]);

        $field = CreationFieldData::choice(
            'account',
            __('integrations.project_account.label'),
            array_map(self::optionOf(...), $accounts),
            self::startOf($chosen, $accounts),
        );

        $address = ReaderActionAddress::withoutRecord(ChooseProjectGithubAccountCommand::class, [
            'project' => $chosen->project_id,
            'notice' => __('integrations.project_account.notice'),
        ]);

        return CreationFormData::of(
            DialogReferenceData::to(ChooseProjectGithubAccountCommand::class),
            $title,
            [$field],
            __('integrations.project_account.submit'),
            $address,
        );
    }

    /**
     * The account the form starts with: the one the project uses when the viewer can choose it, or else the newest.
     *
     * @param  ProjectGithubAccount  $chosen
     * @param  list<IntegrationAccount>  $accounts
     * @return Option<string>
     */
    private static function startOf(ProjectGithubAccount $chosen, array $accounts): Option
    {
        $offered = array_column($accounts, 'id');

        return Option::fromOption($chosen->account_id)
            ->filter(in_array(?, $offered, true))
            ->orElse(Option::fromValue($offered[0]));
    }

    /**
     * The account as a choice of the form.
     */
    private static function optionOf(IntegrationAccount $account): CreationOptionData
    {
        return CreationOptionData::from([
            'value' => $account->id,
            'label' => $account->title(),
        ]);
    }
}
