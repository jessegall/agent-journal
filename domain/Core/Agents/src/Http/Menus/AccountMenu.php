<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Menus;

use App\Engine\Drivers\Accounts\Commands\DeleteAccount\DeleteAccountCommand;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use App\Http\Menus\Attributes\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use Domain\Core\Agents\Data\AddAccountDialogData;
use Domain\Core\Agents\Http\Menus\Actions\RenameAccountMenuActionData;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Support\Collection;
use Override;

/**
 * The menu of one account for its manager: Sign in again, Rename, and Delete, last and asking first; none for an account
 * that is gone or that somebody else manages.
 */
#[ContextMenu(self::KEY)]
final readonly class AccountMenu implements LazyMenu
{
    public const string KEY = 'agents.account';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(MenuRequest $request): Option
    {
        return Account::findById($request->subject)
            ->filter(static fn (Account $account): bool => $account->isOwnedBy($request->actor))
            ->map(self::ofAccount(...));
    }

    /**
     * The menu of the account.
     */
    public static function ofAccount(Account $account): MenuData
    {
        $removal = new Some(self::removalOf($account));

        return MenuData::forSubject(self::KEY, $account->id, [MenuGroupData::ofDelete($removal)])
            ->withGroup(MenuGroupData::items('account', self::itemsOf($account)));
    }

    /**
     * Renaming the account in its card and signing in again for an account the journal holds.
     *
     * @param  Account  $account
     * @return list<MenuItemData>
     */
    private static function itemsOf(Account $account): array
    {
        $rename = MenuItemData::action('rename', __('core.frontend.words.rename'), RenameAccountMenuActionData::from());

        if ($account->isLocal()) {
            return [$rename];
        }

        $signIn = AddAccountDialogData::signInAgainAction($account->id);

        return [$rename, MenuItemData::from($signIn)];
    }

    /**
     * The action that removes the account, once it is confirmed.
     */
    private static function removalOf(Account $account): PageActionData
    {
        $href = ReaderActionAddress::of(
            DeleteAccountCommand::class,
            $account->id,
            ['notice' => __('agents.account.removed')],
        );

        $confirm = __('agents.account.removal_of.with_confirm', [
            'label' => $account->label,
            'consequence' => self::consequenceOf($account),
        ]);

        return PageActionData::post(__('core.frontend.words.delete'), $href)
            ->withConfirm($confirm)
            ->removing($account->id);
    }

    /**
     * What the agents on the account do once it is deleted: those of each owner go on with the newest other account the
     * owner may use, or wait for one.
     */
    private static function consequenceOf(Account $account): string
    {
        $ownerIds = Agent::query()->onAccount($account->id)->whereNotNull('owner_actor_id')->distinct()
            ->toBase()
            ->pluck('owner_actor_id')
            ->whenEmpty(static fn (Collection $none): Collection => $none->push($account->owner_actor_id));

        return $ownerIds
            ->map(static fn (string $ownerId): string => self::consequenceFor($ownerId, $account))
            ->unique()
            ->implode('. ');
    }

    /**
     * What the owner's agents on the account do once it is deleted.
     */
    private static function consequenceFor(string $ownerId, Account $account): string
    {
        return Account::query()->offeredTo($account->provider, [$ownerId])->whereKeyNot($account->id)->option()
            ->map(static fn (Account $next): string => __('agents.account.consequence_of', ['label' => $next->label]))
            ->getOrElse(__('agents.account.consequence_of.get_or_else', ['label' => $account->provider->label()]));
    }
}
