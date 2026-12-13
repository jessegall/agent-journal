<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Menus;

use App\Engine\Drivers\Accounts\Commands\DeleteAccount\DeleteAccountCommand;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use App\Http\Menus\Contracts\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\MenuRequest;
use Override;
use PhpOption\Option;

/**
 * The menu of one account: Remove, last and asking first, the same as its reader's button; none for an account that is
 * gone.
 */
final readonly class AccountMenu implements ContextMenu, LazyMenu
{
    public const string KEY = 'agents.account';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return self::KEY;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(MenuRequest $request): Option
    {
        return Account::query()->whereKey($request->subject)->option()->map(self::ofAccount(...));
    }

    /**
     * The mark of the account's menu.
     */
    public static function markOf(string $accountId): string
    {
        return self::KEY.'/'.$accountId;
    }

    /**
     * The menu of the account.
     */
    public static function ofAccount(Account $account): MenuData
    {
        return MenuData::forSubject(self::KEY, $account->id, [MenuGroupData::ofDelete(self::removalOf($account))]);
    }

    /**
     * The action that removes the account, once it is confirmed.
     */
    private static function removalOf(Account $account): PageActionData
    {
        $href = ReaderActionAddress::of(DeleteAccountCommand::class, $account->id, ['notice' => __('agents.account.removed')]);

        return PageActionData::post(__('agents.account.remove'), $href)->withConfirm(__('agents.account.removal_of.with_confirm', ['label' => $account->label]));
    }
}
