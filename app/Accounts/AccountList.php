<?php

declare(strict_types=1);

namespace App\Accounts;

use App\Accounts\Data\AccountListData;
use App\Accounts\Data\AccountSummaryData;
use App\Accounts\Data\EligibleAccountData;
use App\Accounts\Data\EligibleAccountsData;
use App\Accounts\Data\SignInMethodData;
use App\Accounts\Enums\AccountStatus;
use App\Accounts\Models\Account;
use App\Accounts\Resources\AccountResource;
use App\Agents\Models\AgentSession;
use App\Drivers\Contracts\ContainerDriver;
use App\Drivers\DriverKey;
use App\Drivers\DriverService;
use App\Resolvers\Accounts\AccountResolver;
use App\Resolvers\Accounts\SignInAttemptResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Enums\StartUnavailableReason;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;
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

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private SignInAttemptResolver $attempt,

        #[Resolver]
        private AccountResolver $account,

        #[Resolver]
        private AgentSessionResolver $session,

        // ----------[ Dependencies ]----------

        private DriverService $drivers,
        private FileService $files,

    ) {}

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
            'records' => $this->recordsOf(array_values($accounts)),
            'attempts' => $this->attempt->shown()->many()->resolve()->values()->all(),
            'methods' => $this->drivers->containerDrivers(),
        ]);
    }

    /**
     * The account a new agent of the driver starts on: its signed-in start default, else its first signed-in account.
     */
    public function startAccountOf(DriverKey $driver): Account|null
    {
        $accounts = $this->account->listed()->many()->resolve();
        $resources = $accounts->map(static fn (Account $account) => $account->asResource());
        $start = $this->startAccountAmong($resources, $driver);

        return $start->map(static fn (AccountResource $found) => $accounts->firstWhere('id', $found->id))->getOrElse(null);
    }

    /**
     * The account among these a new agent of the driver starts on: its signed-in start default, else its first
     * signed-in account, in the order given.
     *
     * @param  iterable<AccountResource>  $accounts
     * @return Option<AccountResource>
     */
    public function startAccountAmong(iterable $accounts, DriverKey $driver): Option
    {
        $signedIn = [];

        foreach ($accounts as $account) {
            $isSignedInForDriver = $account->driver->equals($driver) && $this->hasLogin($account);

            if ($isSignedInForDriver) {
                $signedIn[] = $account;
            }
        }

        $default = array_find($signedIn, self::isStartDefault(...));

        return Option::fromValue($default ?? $signedIn[0] ?? null);
    }

    /**
     * Each driver's accounts a new agent may start on, with the model and effort each starts at; an account whose login
     * is gone says it needs signing in again.
     *
     * @return list<EligibleAccountsData>
     */
    public function forStarts(): array
    {
        $accounts = [...$this->account->listed()->many()->resolve()->values()];

        $drivers = $this->drivers->containerDrivers();

        return array_map(fn (ContainerDriver $driver) => $this->eligibleAccountsFor($driver, $accounts), $drivers);
    }

    /**
     * An account as a start offers it, with the model and effort agents of it start at.
     */
    private function eligibleOf(Account $account, ContainerDriver $driver): EligibleAccountData
    {
        $accountResource = $account->asResource();

        $reason = $this->hasLogin($accountResource) ? null : StartUnavailableReason::NeedsSignIn;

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
     * @return list<AccountSummaryData>
     */
    public function recordsOf(array $accounts): array
    {
        $ids = array_column($accounts, 'id');
        $running = $this->session->runningCountsFor($ids)->resolve();
        $recent = $this->session->recentForAccounts(self::RECENT_START_LIMIT, $ids)->resolve();

        return array_map(fn (Account $account) => $this->recordOf($account, $running, $recent), $accounts);
    }

    private function methodOf(Account $account): SignInMethodData
    {
        $identity = $account->asResource();
        $protocol = $this->drivers->signInProtocolOf($identity->driver, $identity->signInMethod);

        return SignInMethodData::from($protocol);
    }

    private function hasLogin(AccountResource $account): bool
    {
        $file = basename($this->drivers->containerDriver($account->driver)->credentialsFile());

        $folder = FilePath::in(RootFolder::Accounts, $account->loginFolder);
        $in = $folder->child($file);

        return $this->files->exists($in);
    }

    /**
     * @param  array<string, int>  $running
     * @param  array<string, list<AgentSession>>  $recent
     */
    private function recordOf(Account $account, array $running, array $recent): AccountSummaryData
    {
        $accountResource = $account->asResource();

        return AccountSummaryData::from([
            'record' => $accountResource,
            'signIn' => $this->methodOf($account),
            'status' => $this->hasLogin($accountResource) ? AccountStatus::Authenticated : AccountStatus::Unauthenticated,
            'identity' => null,
            'workspace' => null,
            'isActive' => $accountResource->isStartDefault,
            'runningCount' => Option::fromArraysValue($running, $accountResource->id)->getOrElse(0),
            'checkedAt' => null,
            'expiresAt' => null,
            'recentStarts' => Option::fromArraysValue($recent, $accountResource->id)->getOrElse([]),
            'usage' => Optional::create(),
        ]);
    }

    /**
     * @param  list<Account>  $accounts
     */
    private function eligibleAccountsFor(ContainerDriver $driver, array $accounts): EligibleAccountsData
    {
        $driverKey = $driver->key();
        $driverAccounts = array_filter($accounts, fn (Account $account) => $account->driver->equals($driverKey));
        $signedInAccounts = array_values($driverAccounts);

        return EligibleAccountsData::from([
            'driver' => $driver->key(),
            'accounts' => array_map(fn (Account $account) => $this->eligibleOf($account, $driver), $signedInAccounts),
            'defaultModel' => $driver->models()[0],
        ]);
    }

    private static function isStartDefault(AccountResource $account): bool
    {
        return $account->isStartDefault;
    }
}
