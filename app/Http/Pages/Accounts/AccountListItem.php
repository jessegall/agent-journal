<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts;

use App\Accounts\Data\AccountSummaryData;
use App\Accounts\Enums\AccountStatus;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\ListPage\Data\ListPageItemData;
use App\Http\Pages\ListPage\Enums\ItemMark;

/**
 * How an account shows in a plain list: its name, who it signs in as, and whether it is signed in.
 */
final class AccountListItem
{
    public static function of(AccountSummaryData $account): ListPageItemData
    {
        $mark = self::markOf($account->status);
        $markLabel = self::markLabelOf($account->status);
        $line = $account->identity === null ? $markLabel : "{$markLabel} · {$account->identity}";

        return new ListPageItemData(
            $account->id,
            $account->label,
            $line,
            null,
            Icon::Accounts,
            $mark,
            $markLabel,
        );
    }

    private static function markOf(AccountStatus $status): ItemMark
    {
        return match ($status) {
            AccountStatus::Authenticated => ItemMark::Done,
            AccountStatus::Removing => ItemMark::Busy,
            AccountStatus::Unauthenticated, AccountStatus::Removed => ItemMark::Failed,
        };
    }

    private static function markLabelOf(AccountStatus $status): string
    {
        return match ($status) {
            AccountStatus::Authenticated => 'Signed in',
            AccountStatus::Removing => 'Removing',
            AccountStatus::Unauthenticated => 'Needs sign-in',
            AccountStatus::Removed => 'Removed',
        };
    }
}
