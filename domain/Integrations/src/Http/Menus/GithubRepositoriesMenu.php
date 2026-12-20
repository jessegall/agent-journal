<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Menus;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Secrets\Exceptions\SecretUnreadable;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Menus\Attributes\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\MenuRequest;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Data\GithubRepositoryData;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Enums\IntegrationAccountStatus;
use Domain\Integrations\Exceptions\RepositoryImportRefused;
use Domain\Integrations\Http\Dialogs\GithubProjectDialog;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\GithubClient;
use Domain\Integrations\Support\IntegrationSecretReader;
use Illuminate\Support\Collection;
use Override;

/**
 * The repositories of every GitHub account the actor connected, read when the menu opens. Choosing one clones it into a
 * project of its own.
 */
#[ContextMenu(self::KEY)]
final readonly class GithubRepositoriesMenu implements LazyMenu
{
    /**
     * The key.
     */
    public const string KEY = 'integrations.github_repositories';

    /**
     * The subject, as the menu is about the actor who opens it.
     */
    public const string SUBJECT = 'own';

    public function __construct(private IntegrationSecretReader $credentials, private GithubClient $github) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(MenuRequest $request): Option
    {
        $groups = [];

        foreach (self::accountsOf($request->actor->actorId()) as $account) {
            array_push($groups, ...$this->groupOf($account));
        }

        if ($groups === []) {
            return new None();
        }

        $menu = MenuData::forSubject(self::KEY, self::SUBJECT, $groups);

        return new Some($menu->withGroup(self::connectGroup()));
    }

    /**
     * The last group, which connects another account.
     */
    private static function connectGroup(): MenuGroupData
    {
        $dialog = DialogReferenceData::to(GithubProjectDialog::class);
        $connect = PageActionData::dialog(__('integrations.github_menu.connect'), $dialog)->withIcon(Icon::Add);

        return MenuGroupData::ofActions('connect', [$connect]);
    }

    /**
     * The connected GitHub accounts of the actor.
     *
     * @param  string  $actorId
     * @return Collection<int, IntegrationAccount>
     */
    private static function accountsOf(string $actorId): Collection
    {
        return IntegrationAccount::query()
            ->forActor($actorId)
            ->forProvider(IntegrationManifestData::GITHUB)
            ->withStatus(IntegrationAccountStatus::Connected)
            ->get();
    }

    /**
     * The repositories the account reads, the last changed first; none when GitHub did not list them.
     *
     * @param  IntegrationAccount  $account
     * @return Option<MenuGroupData>
     */
    private function groupOf(IntegrationAccount $account): Option
    {
        try {
            $token = $this->credentials->open($account->githubReference(), $account->secretOwner());
            $repositories = $this->github->repositoriesOf($token);
        } catch (RepositoryImportRefused|SecretUnreadable $refused) {
            report($refused);

            return new None();
        }

        $actions = array_map(self::cloneOf($account, ?), $repositories);

        return new Some(MenuGroupData::ofActions($account->id, $actions));
    }

    /**
     * The action that clones the repository with the account.
     */
    private static function cloneOf(IntegrationAccount $account, GithubRepositoryData $repository): PageActionData
    {
        $values = [
            'repository' => $repository->fullName,
            ...ReaderActionAddress::QUIET,
        ];

        $clone = PageActionData::ofCommand(
            $repository->fullName,
            CreateRepositoryImportCommand::class,
            $account->id,
            $values,
        );

        return $clone->withIcon($repository->icon);
    }
}
