<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Setups\Resolvers;

use App\Deprecated\Accounts\Data\AccountSummaryData;
use App\Deprecated\Accounts\Enums\AccountStatus;
use App\Deprecated\Drivers\DriverService;
use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Http\Pages\ListPage\Data\ListPageItemData;
use App\Deprecated\Http\Pages\ListPage\Enums\ItemMark;
use App\Deprecated\Http\Pages\PageDataResolver;
use Illuminate\Container\Attributes\Scoped;
use App\Deprecated\Http\Pages\Setups\Resolvers\AddRecordsDataResolver;

/**
 * The accounts the add-account wizard shows, as plain list items, for the setup's account step, which links to none
 * of them: each named by who signed in, with its driver and where it stands below.
 *
 * @extends PageDataResolver<list<ListPageItemData>>
 */
#[Scoped]
final class AccountItemsDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly AddRecordsDataResolver $records,
        private readonly DriverService $drivers,
    ) {}

    /**
     * @return list<ListPageItemData>
     */
    protected function resolveValue(): array
    {
        return array_map($this->itemOf(...), $this->records->resolve());
    }

    private function itemOf(AccountSummaryData $account): ListPageItemData
    {
        $mark = self::markOf($account->status);
        $markLabel = self::markLabelOf($account->status);
        $driverLabel = $this->drivers->get($account->record->driver)->label();
        $line = $driverLabel.' · '.lcfirst($markLabel);

        return new ListPageItemData(
            $account->id,
            $account->identity ?? $account->label,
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
