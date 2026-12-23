<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Resolvers;

use App\Engine\Drivers\Accounts\Commands\ShareAccount\ShareAccountCommand;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderChoiceData;
use App\Http\Data\ReaderSettingData;
use Domain\Core\Agents\Data\AccountSharingData;

/**
 * The choices for sharing an account from its owner's card.
 */
final readonly class AccountSharingReader
{
    /**
     * The choices for everyone and for each user other than the account's owner.
     *
     * @param  Account  $account
     * @param  array<string, string>  $userNames
     * @return AccountSharingData
     */
    public static function forAccount(Account $account, array $userNames): AccountSharingData
    {
        unset($userNames[$account->owner_actor_id]);

        $users = [];

        foreach ($userNames as $actorId => $name) {
            $users[] = self::settingOf(
                $account,
                $name,
                __('agents.account.users.allowed'),
                __('agents.account.users.not_allowed'),
                $account->isAllowedFor($actorId),
                ['user' => $actorId],
            );
        }

        return new AccountSharingData(self::everyoneOf($account), $account->is_for_everyone, $users);
    }

    /**
     * The choice between everyone and the users the account's owner chooses.
     */
    private static function everyoneOf(Account $account): ReaderSettingData
    {
        return self::settingOf(
            $account,
            __('agents.account.users.available_to'),
            __('agents.account.users.everyone'),
            __('agents.account.users.chosen'),
            $account->is_for_everyone,
        );
    }

    /**
     * A choice between sharing the account and withholding access.
     *
     * @param  Account  $account
     * @param  string  $title
     * @param  string  $allowed
     * @param  string  $refused
     * @param  bool  $isAllowed
     * @param  array<string, string>  $values
     * @return ReaderSettingData
     */
    private static function settingOf(
        Account $account,
        string $title,
        string $allowed,
        string $refused,
        bool $isAllowed,
        array $values = [],
    ): ReaderSettingData {
        $allowedAction = self::shareAction($account, $allowed, 1, $values);
        $refusedAction = self::shareAction($account, $refused, 0, $values);

        return ReaderSettingData::from([
            'title' => $title,
            'choices' => [
                ReaderChoiceData::ofAction($allowedAction, $isAllowed),
                ReaderChoiceData::ofAction($refusedAction, ! $isAllowed),
            ],
        ]);
    }

    /**
     * A sharing action that refreshes the account cards after saving.
     *
     * @param  Account  $account
     * @param  string  $label
     * @param  int  $isAllowed
     * @param  array<string, string>  $values
     * @return PageActionData
     */
    private static function shareAction(Account $account, string $label, int $isAllowed, array $values): PageActionData
    {
        $href = ReaderActionAddress::of(ShareAccountCommand::class, $account->id, [
            ...$values,
            'isAllowed' => $isAllowed,
        ]);

        return PageActionData::post($label, $href, ['accounts']);
    }
}
