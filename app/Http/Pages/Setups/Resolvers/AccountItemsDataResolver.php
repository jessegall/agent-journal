<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\Resolvers;

use App\Accounts\Data\AccountSummaryData;
use App\Accounts\Enums\AccountStatus;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\Accounts\Resolvers\AccountAddFormDataResolver;
use App\Http\Pages\ListPage\Data\ListPageItemData;
use App\Http\Pages\ListPage\Enums\ItemMark;
use App\Http\Pages\PageDataResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The accounts the add-account wizard shows, as plain list items, for the setup's account step, which links to none
 * of them.
 *
 * @extends PageDataResolver<list<ListPageItemData>>
 */
#[Scoped]
final class AccountItemsDataResolver extends PageDataResolver
{
    public function __construct(private readonly AccountAddFormDataResolver $addForm) {}

    /**
     * @return list<ListPageItemData>
     */
    protected function resolveValue(): array
    {
        $addForm = $this->addForm->resolve();

        return array_map(self::itemOf(...), $addForm->records);
    }

    private static function itemOf(AccountSummaryData $account): ListPageItemData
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
