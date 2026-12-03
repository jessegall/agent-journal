<?php

declare(strict_types=1);

namespace App\Accounts;

use App\Accounts\Data\AccountListData;
use App\Accounts\Data\AccountRowData;
use App\Accounts\Data\EligibleAccountData;
use App\Accounts\Data\EligibleAccountsData;
use App\Accounts\Data\SignInMethodData;
use App\Accounts\Enums\AccountStatus;
use App\Accounts\Models\Account;
use App\Accounts\Models\SignInAttempt;
use App\Agents\Models\AgentSession;
use App\Drivers\Contracts\ContainerDriver;
use App\Drivers\DriverService;
use App\Sessions\Enums\StartUnavailableReason;
use App\Support\Files\Contracts\Files;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\Place;
use Illuminate\Database\Eloquent\Builder;
use Spatie\LaravelData\Optional;

/**
 * The Accounts page's list: each account with how it signs in, whether its login is there, its start defaults and how
 * many agents run on it; while the owner adds one, the sign-ins under way and each driver's ways to sign in.
 */
final readonly class AccountList
{
    /**
     * The most starts an account's settings list.
     */
    private const int RECENT_START_LIMIT = 5;

    private const int ADD_FORM_ACCOUNTS = 100;

    public function __construct(private DriverService $drivers, private Files $files) {}

    /**
     * Every account by label, for the Accounts page to page.
     *
     * @return Builder<Account>
     */
    public function query(): Builder
    {
        return Account::query()->byLabel();
    }

    /**
     * What the sign-in beside the list shows: the accounts there are, the sign-ins under way and the ways to sign in.
     */
    public function addForm(): AccountListData
    {
        $accounts = $this->query()->limit(self::ADD_FORM_ACCOUNTS)->get()->all();

        return AccountListData::from([
            'rows' => $this->rowsOf(array_values($accounts)),
            'attempts' => SignInAttempt::findShown(),
            'methods' => $this->drivers->containerDrivers(),
        ]);
    }

    /**
     * The account the reader shows; none for an account that is gone.
     */
    public function reader(string $accountId): AccountRowData|null
    {
        $account = Account::query()->whereKey($accountId)->first();

        if ($account === null) {
            return null;
        }

        return $this->rowsOf([$account])[0];
    }

    /**
     * The account new starts of the driver run on: its default, or with none chosen the first signed-in account by
     * label, as a start lists them; none when no account of the driver is signed in.
     */
    public function startAccountOf(string $driver): Account|null
    {
        $signedIn = array_filter(
            Account::findListed(),
            fn (Account $account) => $account->driver === $driver && $this->hasLogin($account),
        );

        $own = array_values($signedIn);

        $defaults = array_values(array_filter($own, fn (Account $account) => $account->is_start_default));

        return $defaults[0] ?? $own[0] ?? null;
    }

    /**
     * Each driver's accounts a new agent may start on, with the model and effort each starts at; an account whose login
     * is gone says it needs signing in again.
     *
     * @return list<EligibleAccountsData>
     */
    public function forStarts(): array
    {
        $accounts = Account::findListed();

        return array_map(fn (ContainerDriver $driver) => $this->eligibleAccountsFor($driver, $accounts), $this->drivers->containerDrivers());
    }

    /**
     * An account as a start offers it, with the model and effort agents of it start at.
     */
    private function eligibleOf(Account $account, ContainerDriver $driver): EligibleAccountData
    {
        $accountResource = $account->asResource();

        $reason = $this->hasLogin($account) ? null : StartUnavailableReason::NeedsSignIn;

        return EligibleAccountData::from([
            'id' => $accountResource->id,
            'label' => $accountResource->label,
            'unavailableReason' => $reason,
            'unavailableSentence' => $reason?->sentence(),
            'expiresAt' => null,
            'signInRevision' => $accountResource->nameRevision,
            'isDefault' => $accountResource->isStartDefault,
            'isStartDefault' => $accountResource->isStartDefault,
            'startModel' => $accountResource->startModel ?? $driver->models()[0],
            'startEffort' => $accountResource->startEffort ?? $driver->defaultEffort(),
        ]);
    }

    /**
     * @param  list<Account>  $accounts
     * @return list<AccountRowData>
     */
    public function rowsOf(array $accounts): array
    {
        $ids = array_column($accounts, 'id');
        $running = AgentSession::resolveRunningCountsOf($ids);
        $recent = AgentSession::findRecentOfAccounts($ids, self::RECENT_START_LIMIT);

        return array_map(fn (Account $account) => $this->rowOf($account, $running, $recent), $accounts);
    }

    private function methodOf(Account $account): SignInMethodData
    {
        $identity = $account->asResource();
        $protocol = $this->drivers->signInProtocolOf($identity->driver, $identity->signInMethod);

        return SignInMethodData::from($protocol);
    }

    private function hasLogin(Account $account): bool
    {
        $file = basename($this->drivers->containerDriver($account->driver)->credentialsFile());

        $folder = FilePath::in(Place::Accounts, $account->asResource()->loginFolder);
        $in = $folder->child($file);

        return $this->files->exists($in);
    }

    /**
     * @param  array<string, int>  $running
     * @param  array<string, list<AgentSession>>  $recent
     */
    private function rowOf(Account $account, array $running, array $recent): AccountRowData
    {
        $accountResource = $account->asResource();

        return AccountRowData::from([
            'id' => $accountResource->id,
            'driver' => $accountResource->driver,
            'label' => $accountResource->label,
            'nameRevision' => $accountResource->nameRevision,
            'signIn' => $this->methodOf($account),
            'status' => $this->hasLogin($account) ? AccountStatus::Authenticated : AccountStatus::Unauthenticated,
            'identity' => null,
            'workspace' => null,
            'isActive' => $accountResource->isStartDefault,
            'isStartDefault' => $accountResource->isStartDefault,
            'startModel' => $accountResource->startModel,
            'startEffort' => $accountResource->startEffort,
            'runningCount' => $running[$accountResource->id] ?? 0,
            'checkedAt' => null,
            'expiresAt' => null,
            'recentStarts' => $recent[$accountResource->id] ?? [],
            'usage' => Optional::create(),
        ]);
    }

    /**
     * @param  list<Account>  $accounts
     */
    private function eligibleAccountsFor(ContainerDriver $driver, array $accounts): EligibleAccountsData
    {
        $own = array_values(array_filter($accounts, fn (Account $account) => $account->driver === $driver->key()));

        return EligibleAccountsData::from([
            'driver' => $driver->key(),
            'accounts' => array_map(fn (Account $account) => $this->eligibleOf($account, $driver), $own),
            'defaultModel' => $driver->models()[0],
        ]);
    }
}
