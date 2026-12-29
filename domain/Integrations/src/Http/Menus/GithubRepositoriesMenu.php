<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Menus;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Menus\Attributes\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use Domain\Integrations\Data\AccountRepositoryData;
use Domain\Integrations\Http\Dialogs\GithubProjectDialog;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\AccountRepositoryReader;
use Domain\Integrations\Support\ProviderReadCache;
use Domain\Integrations\Support\UserAccess;
use Override;

/**
 * The repositories of the GitHub account the actor connected, or each account with its own behind it when there are
 * several, read when the menu opens. Choosing one goes on to the choice of its branch, as in the add project dialog.
 */
#[ContextMenu(self::KEY)]
final readonly class GithubRepositoriesMenu implements LazyMenu
{
    public const string KEY = 'integrations.github_repositories';

    /**
     * The subject, as the menu is about the actor who opens it.
     */
    public const string SUBJECT = 'own';

    /**
     * The group of the accounts, when there are several.
     */
    private const string ACCOUNTS = 'accounts';

    public function __construct(
        private AccountRepositoryReader $repositories,
        private UserAccess $access,
        private ProviderReadCache $reads,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(MenuRequest $request): Option
    {
        $accounts = IntegrationAccount::query()
            ->connectedToGithub($request->actor)
            ->newestNumberFirst()
            ->get()
            ->values()
            ->all();

        if ($accounts === []) {
            return new None();
        }

        $waiting = array_values(array_filter($accounts, fn (IntegrationAccount $account): bool => $this->isStillRead(
            $request->actor,
            $account,
        )));

        $menu = MenuData::forSubject(self::KEY, self::SUBJECT, [$this->groupOf($request->actor, $accounts)])
            ->withGroup(self::connectGroup());

        if ($waiting === []) {
            return new Some($menu);
        }

        $events = $this->reads->eventsOf($waiting);

        return new Some($menu->withReadAgainOn($events));
    }

    /**
     * Whether a worker still reads the repositories of the account.
     */
    private function isStillRead(Actor $user, IntegrationAccount $account): bool
    {
        try {
            return $this->repositories->repositoriesOf($this->access->permitFor($user, $account))->isEmpty();
        } catch (DomainRefusal) {
            return false;
        }
    }

    /**
     * The repositories of the one account, or each account with its repositories behind it when there are several.
     *
     * @param  Actor  $user
     * @param  non-empty-list<IntegrationAccount>  $accounts
     * @return MenuGroupData
     */
    private function groupOf(Actor $user, array $accounts): MenuGroupData
    {
        if (count($accounts) === 1) {
            return MenuGroupData::items($accounts[0]->id, $this->itemsOf($user, $accounts[0]));
        }

        return MenuGroupData::items(self::ACCOUNTS, array_map($this->submenuOf($user, ?), $accounts));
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
     * The account by its name, with its repositories behind it.
     */
    private function submenuOf(Actor $user, IntegrationAccount $account): MenuItemData
    {
        $repositories = $this->itemsOf($user, $account);

        return MenuItemData::options($account->id, $account->shortName(), $repositories, Icon::Github);
    }

    /**
     * The repositories the account reads, the last changed first; one item that says why when GitHub did not list them.
     *
     * @param  Actor  $user
     * @param  IntegrationAccount  $account
     * @return list<MenuItemData>
     */
    private function itemsOf(Actor $user, IntegrationAccount $account): array
    {
        try {
            $repositories = $this->repositories->repositoriesOf(
                $this->access->permitFor($user, $account),
            );
        } catch (DomainRefusal $refused) {
            report($refused);

            return [self::refusalItemOf($account, $refused)];
        }

        foreach ($repositories as $listed) {
            $actions = array_map(self::choiceOf($account, ?), $listed);

            return array_values(MenuItemData::collect($actions));
        }

        return [self::pendingItem()];
    }

    /**
     * The item that stands while the repositories are read, which opens the picker that shows them once they are.
     */
    private static function pendingItem(): MenuItemData
    {
        $dialog = DialogReferenceData::to(GithubProjectDialog::class);
        $open = PageActionData::dialog(__('integrations.github_menu.loading'), $dialog);

        return MenuItemData::fromPageActionData($open);
    }

    /**
     * The item that opens the account, where its owner sees what to do about the refusal it names.
     */
    private static function refusalItemOf(IntegrationAccount $account, DomainRefusal $refused): MenuItemData
    {
        $open = PageActionData::visit($refused->getMessage(), route('integrations.show', $account->id));

        return MenuItemData::fromPageActionData($open);
    }

    /**
     * The action that chooses the repository of the account.
     */
    private static function choiceOf(IntegrationAccount $account, AccountRepositoryData $repository): PageActionData
    {
        $href = route('setup.connect.github.account.repository.choose', [
            'integration' => $account->id,
            'repository' => $repository->fullName,
        ]);

        return PageActionData::post($repository->fullName, $href, ['errors'])->withIcon($repository->icon);
    }
}
