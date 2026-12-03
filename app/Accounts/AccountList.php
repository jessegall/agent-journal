<?php

declare(strict_types=1);

namespace App\Accounts;

use App\Accounts\Data\AccountListData;
use App\Accounts\Data\AccountListPageData;
use App\Accounts\Data\AccountRowData;
use App\Accounts\Data\AccountStartData;
use App\Accounts\Data\DriverMethodsData;
use App\Accounts\Data\EligibleAccountData;
use App\Accounts\Data\EligibleAccountsData;
use App\Accounts\Data\SignInMethodData;
use App\Accounts\Enums\AccountStatus;
use App\Accounts\Models\Account;
use App\Accounts\Models\SignInAttempt;
use App\Agents\Models\AgentSession;
use App\Drivers\Contracts\AgentDriver;
use App\Drivers\DriverService;
use App\Sessions\Enums\StartUnavailableReason;
use App\Support\Files\Contracts\Files;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\Place;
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

    public function __construct(private DriverService $drivers, private Files $files) {}

    public function page(int $page, int $size, bool $isAdding): AccountListPageData
    {
        $listed = Account::findListedPage($page, $size);
        $rows = $this->rowsOf(array_values($listed->items()));

        return AccountListPageData::from([
            'rows' => $rows,
            'total' => $listed->total(),
            'page' => $listed->currentPage(),
            'lastPage' => $listed->lastPage(),
            'addForm' => $this->shownAddForm($isAdding, $rows),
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

        return array_map(fn (AgentDriver $driver) => $this->eligibleAccountsFor($driver, $accounts), $this->drivers->all());
    }

    /**
     * An account as a start offers it, with the model and effort agents of it start at.
     */
    private function eligibleOf(Account $account, AgentDriver $driver): EligibleAccountData
    {
        $reason = $this->hasLogin($account) ? null : StartUnavailableReason::NeedsSignIn;

        return EligibleAccountData::from([
            'id' => $account->id,
            'label' => $account->label,
            'unavailableReason' => $reason,
            'unavailableSentence' => $reason?->sentence(),
            'expiresAt' => null,
            'signInRevision' => $account->name_revision,
            'isDefault' => $account->is_start_default,
            'isStartDefault' => $account->is_start_default,
            'startModel' => $account->start_model ?? $driver->models()[0],
            'startEffort' => $account->start_effort ?? $driver->defaultEffort(),
        ]);
    }

    /**
     * @param  list<Account>  $accounts
     * @return list<AccountRowData>
     */
    private function rowsOf(array $accounts): array
    {
        $ids = array_column($accounts, 'id');
        $running = AgentSession::resolveRunningCountsOf($ids);
        $recent = AgentSession::findRecentOfAccounts($ids, self::RECENT_START_LIMIT);

        return array_map(fn (Account $account) => $this->rowOf($account, $running, $recent), $accounts);
    }

    /**
     * @param  list<AccountRowData>  $rows
     */
    private function addForm(array $rows): AccountListData
    {
        return AccountListData::from([
            'rows' => $rows,
            'attempts' => SignInAttempt::findShown(),
            'methods' => array_map(fn (AgentDriver $driver) => DriverMethodsData::from([
                'driver' => $driver->key(),
                'methods' => $driver->signInProtocols(),
            ]), $this->drivers->all()),
        ]);
    }

    private function methodOf(Account $account): SignInMethodData
    {
        return SignInMethodData::from($this->drivers->signInProtocolOf($account->driver, $account->sign_in_method));
    }

    private function hasLogin(Account $account): bool
    {
        $file = basename($this->drivers->get($account->driver)->credentialsFile());

        $in = FilePath::in(Place::Accounts, "{$account->id}/{$file}");

        return $this->files->exists($in);
    }

    /**
     * @param  list<AccountRowData>  $rows
     */
    private function shownAddForm(bool $isAdding, array $rows): AccountListData|Optional
    {
        if (! $isAdding) {
            return Optional::create();
        }

        return $this->addForm($rows);
    }

    /**
     * @param  array<string, int>  $running
     * @param  array<string, list<AgentSession>>  $recent
     */
    private function rowOf(Account $account, array $running, array $recent): AccountRowData
    {
        return AccountRowData::from([
            'id' => $account->id,
            'driver' => $account->driver,
            'label' => $account->label,
            'nameRevision' => $account->name_revision,
            'signIn' => $this->methodOf($account),
            'status' => $this->hasLogin($account) ? AccountStatus::Authenticated : AccountStatus::Unauthenticated,
            'identity' => null,
            'workspace' => null,
            'isActive' => $account->is_start_default,
            'isStartDefault' => $account->is_start_default,
            'startModel' => $account->start_model,
            'startEffort' => $account->start_effort,
            'runningCount' => $running[$account->id] ?? 0,
            'checkedAt' => null,
            'expiresAt' => null,
            'recentStarts' => array_map(fn (AgentSession $session) => AccountStartData::from([
                'sessionId' => $session->id,
                'startedAt' => $session->created_at->toIso8601String(),
                'isRunning' => $session->isActive(),
            ]), $recent[$account->id] ?? []),
            'usage' => Optional::create(),
        ]);
    }

    /**
     * @param  list<Account>  $accounts
     */
    private function eligibleAccountsFor(AgentDriver $driver, array $accounts): EligibleAccountsData
    {
        $own = array_values(array_filter($accounts, fn (Account $account) => $account->driver === $driver->key()));

        return EligibleAccountsData::from([
            'driver' => $driver->key(),
            'accounts' => array_map(fn (Account $account) => $this->eligibleOf($account, $driver), $own),
            'defaultModel' => $driver->models()[0],
        ]);
    }
}
