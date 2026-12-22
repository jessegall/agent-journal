<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Menus;

use App\Engine\Drivers\Accounts\Commands\DeleteAccount\DeleteAccountCommand;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Attributes\Dialog;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Menus\Attributes\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use Domain\Core\Agents\Data\AddAccountDialogData;
use Domain\Core\Agents\Http\Dialogs\AccountSettingsDialog;
use Domain\Core\Agents\Http\Menus\Actions\RenameAccountMenuActionData;
use Override;

/**
 * The menu of one account for its manager: Sign in again, Rename, and Delete, last and asking first; none for an account
 * that is gone or that somebody else manages.
 */
#[ContextMenu(self::KEY)]
#[Dialog(AccountSettingsDialog::class)]
final readonly class AccountMenu implements LazyMenu
{
    /**
     * The key.
     */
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
     * Its settings, giving the account another name in its card, and signing in to it again for a login the journal holds.
     *
     * @param  Account  $account
     * @return list<MenuItemData>
     */
    private static function itemsOf(Account $account): array
    {
        $rename = MenuItemData::action('rename', __('agents.account.rename'), RenameAccountMenuActionData::from([]));

        $settings = MenuItemData::from(self::settingsOf($account));

        if ($account->isLocal()) {
            return [$settings, $rename];
        }

        return [$settings, $rename, MenuItemData::from(AddAccountDialogData::signInAgainAction($account->id))];
    }

    /**
     * The action that opens the settings of the account, which its card does too.
     */
    public static function settingsOf(Account $account): PageActionData
    {
        return PageActionData::dialog(
            __('agents.account.settings'),
            DialogReferenceData::forRecord(AccountSettingsDialog::class, $account->id),
        );
    }

    /**
     * The action that removes the account, once it is confirmed.
     */
    public static function removalOf(Account $account): PageActionData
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

        return PageActionData::post(__('agents.account.remove'), $href)->withConfirm($confirm);
    }

    /**
     * What the agents on the account do once it is deleted: they go on with the newest other account of the provider.
     */
    private static function consequenceOf(Account $account): string
    {
        $accounts = Account::query()->heldFor($account->provider)->allowedFor(
            $account->owner_actor_id,
        )->newestFirst()->get();

        return Option::fromValue($accounts->reject($account->is(...))->first())
            ->map(static fn (Account $next): string => __('agents.account.consequence_of', ['label' => $next->label]))
            ->getOrElse(__('agents.account.consequence_of.get_or_else', ['label' => $account->provider->label()]));
    }
}
