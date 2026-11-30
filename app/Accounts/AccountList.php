<?php

declare(strict_types=1);

namespace App\Accounts;

use App\Accounts\Contracts\AccountStarts;
use App\Accounts\Data\AccountListData;
use App\Accounts\Data\AccountListPageData;
use App\Accounts\Data\AccountRowData;
use App\Accounts\Data\AccountUsageData;
use App\Accounts\Data\DriverMethodsData;
use App\Accounts\Data\PendingAttemptCleanupData;
use App\Accounts\Data\SelectedAccount;
use App\Accounts\Data\SignInAttemptData;
use App\Accounts\Values\MonthCost;
use App\Agents\Drivers\DefaultDrivers;
use App\Models\Accounts\Account;
use App\Models\Accounts\AccountUsageCost;
use App\Models\Accounts\AccountUsageTokens;
use App\Models\Accounts\AccountUsageWindow;
use App\Models\Accounts\ActiveAccount;
use App\Models\Accounts\SignInAttempt;
use App\Support\RecordIdentity;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Optional;

final readonly class AccountList
{
    private const int RECENT_START_LIMIT = 5;

    public function __construct(private AccountStarts $starts, private SignInProtocols $protocols) {}

    public function page(int $page, int $size, bool $isAdding): AccountListPageData
    {
        $listed = Account::findListedPage($page, $size);
        $accounts = array_values($listed->items());
        $now = CarbonImmutable::now();
        $rows = $this->rowsOf($accounts, AccountUsageWindow::findCurrentOf($accounts), $now);

        $fields = AccountListPageData::build()
            ->rows($rows)
            ->total($listed->total())
            ->page($listed->currentPage())
            ->lastPage($listed->lastPage());

        if ($isAdding) {
            $fields->addForm($this->addForm($rows, $now));
        }

        return $fields->finish();
    }

    public function reader(string $account, int $page): SelectedAccount|null
    {
        $selected = Account::findKept($account);

        if ($selected === null) {
            return null;
        }

        $usage = AccountUsageWindow::findPageOf($selected, $page);
        $rows = $this->rowsOf([$selected], [$selected->id => array_values($usage->items())], CarbonImmutable::now());

        return new SelectedAccount($rows[0], $usage->currentPage(), $usage->lastPage());
    }

    /**
     * @param  list<Account>  $accounts
     * @param  array<string, list<AccountUsageWindow>>  $windows
     * @return list<AccountRowData>
     */
    private function rowsOf(array $accounts, array $windows, CarbonImmutable $now): array
    {
        $families = array_values(array_unique(array_column($accounts, 'account_protocol')));
        $selections = ActiveAccount::findForListedFamilies($families);
        $identities = array_map(static fn (Account $account): RecordIdentity => $account->record_identity, $accounts);
        $counts = $this->starts->counts($identities);
        $histories = $this->starts->histories($identities, self::RECENT_START_LIMIT);
        $costs = AccountUsageCost::resolveMonthTotals(array_column($accounts, 'id'), $now);
        $threads = AccountUsageTokens::findNewestOf($accounts);

        return array_map(function (Account $account) use ($selections, $counts, $histories, $windows, $costs, $threads) {
            $identity = $account->record_identity;
            $active = $selections[$account->account_protocol] ?? null;

            return AccountRowData::build()
                ->account($account, $this->protocols)
                ->isActive($active?->account_id === $account->id)
                ->runningCount($counts->runningFor($identity))
                ->recentStarts(array_map(Data\AccountStartData::fromUse(...), $histories->forAccount($identity)))
                ->usage($this->usageOf($account, $windows[$account->id] ?? [], $costs, $threads))
                ->finish();
        }, $accounts);
    }

    /**
     * @param  list<AccountUsageWindow>  $windows
     * @param  array<string, MonthCost>  $costs
     * @param  array<string, AccountUsageTokens>  $threads
     */
    private function usageOf(Account $account, array $windows, array $costs, array $threads): AccountUsageData|Optional
    {
        return AccountUsageData::build()->readings(
            $windows,
            $costs[$account->id] ?? null,
            $threads[$account->id] ?? null,
        )->finish();
    }

    /**
     * @param  list<AccountRowData>  $rows
     */
    private function addForm(array $rows, CarbonImmutable $now): AccountListData
    {
        return AccountListData::build()
            ->rows($rows)
            ->attempts(array_map(SignInAttemptData::fromAttempt(...), SignInAttempt::findRecentFor($now)))
            ->pendingCleanups(array_map(PendingAttemptCleanupData::fromAttempt(...), SignInAttempt::findPendingCleanups()))
            ->methods(array_map(
                fn (string $driver) => DriverMethodsData::build()->driver($driver)->protocols($this->protocols)->finish(),
                DefaultDrivers::familyKeys(),
            ))
            ->finish();
    }
}
