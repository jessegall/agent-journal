<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Menus;

use App\Engine\Drivers\Accounts\Commands\DeleteAccount\DeleteAccountCommand;
use App\Engine\Drivers\Accounts\Commands\UpdateAccount\UpdateAccountCommand;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\PageActionData;
use App\Http\Menus\Contracts\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\MenuRequest;
use Domain\Core\Agents\Data\AddAccountDialogData;
use Override;

/**
 * The menu of one account: Sign in again, Show agents, Rename, and Remove, last and asking first; none for an
 * account that is gone.
 */
final readonly class AccountMenu implements ContextMenu, LazyMenu
{
    /**
     * The key.
     */
    public const string KEY = 'agents.account';

    /**
     * The dialog of the rename form.
     */
    private const string RENAME_DIALOG = 'agents.account.rename';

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
        $removal = new Some(self::removalOf($account));

        return MenuData::forSubject(self::KEY, $account->id, [MenuGroupData::ofDelete($removal)])
            ->withGroup(MenuGroupData::ofActions('account', self::actionsOf($account)))
            ->withForm(__('agents.account.rename'), self::renameFormOf($account));
    }

    /**
     * Signing in to the account again, for a login the journal holds, and showing the agents on it.
     *
     * @param  Account  $account
     * @return list<PageActionData>
     */
    private static function actionsOf(Account $account): array
    {
        $agents = PageActionData::visit(__('agents.account.show_agents'), route('agents.account', $account->id));

        if ($account->isLocal()) {
            return [
                $agents,
            ];
        }

        return [
            AddAccountDialogData::signInAgainAction(),
            $agents,
        ];
    }

    /**
     * The form that gives the account another name, filled with the one it has.
     */
    private static function renameFormOf(Account $account): CreationFormData
    {
        $url = ReaderActionAddress::of(
            UpdateAccountCommand::class,
            $account->id,
            [
                'notice' => __('agents.account.renamed'),
            ],
        );

        $label = __('agents.account.rename');
        $nameLabel = __('agents.account.name_label');
        $placeholder = __('agents.account.name_placeholder');
        $fields = [CreationFieldData::text('label', $nameLabel, $placeholder, Option::fromValue($account->label))];

        return CreationFormData::of(self::RENAME_DIALOG, $label, $fields, $label, $url);
    }

    /**
     * The action that removes the account, once it is confirmed.
     */
    private static function removalOf(Account $account): PageActionData
    {
        $href = ReaderActionAddress::of(
            DeleteAccountCommand::class,
            $account->id,
            [
                'notice' => __('agents.account.removed'),
            ],
        );

        return PageActionData::post(__('agents.account.remove'), $href)->withConfirm(
            __('agents.account.removal_of.with_confirm', ['label' => $account->label]),
        );
    }
}
