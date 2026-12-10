<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts;

use App\Deprecated\Accounts\Data\AccountSummaryData;
use App\Deprecated\Accounts\Data\EligibleAccountData;
use App\Deprecated\Accounts\Data\EligibleAccountsData;
use App\Deprecated\Accounts\Data\SignInMethodData;
use App\Deprecated\Accounts\Dtos\Support\AccountSessionUsage;
use App\Deprecated\Accounts\Enums\AccountStatus;
use App\Deprecated\Accounts\Models\Account;
use App\Deprecated\Accounts\Resources\AccountResource;
use App\Deprecated\Drivers\Contracts\ContainerDriver;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Drivers\DriverService;
use App\Deprecated\Sessions\Enums\StartUnavailableReason;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use PhpOption\Option;
use Spatie\LaravelData\Optional;

/**
 * The Accounts page's list: each account with how it signs in, whether its login is there, its start defaults and how
 * many agents run on it; while the owner adds one, the sign-ins under way and each driver's ways to sign in.
 *
 * @deprecated
 */
final readonly class AccountList
{
    public function __construct(
        private DriverService $drivers,
        private FileService $files,
    ) {}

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
     * @param  list<Account>  $accounts  the accounts by label
     * @return list<EligibleAccountsData>
     */
    public function forStartsOf(array $accounts): array
    {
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
    public function recordsOf(array $accounts, AccountSessionUsage $sessions): array
    {
        return array_map(fn (Account $account) => $this->recordOf($account, $sessions), $accounts);
    }

    /**
     * How the account signs in, with the driver's words for it.
     */
    public function methodOf(Account $account): SignInMethodData
    {
        $identity = $account->asResource();
        $protocol = $this->drivers->signInProtocolOf($identity->driver, $identity->signInMethod);

        return SignInMethodData::from($protocol);
    }

    /**
     * Whether the account's login is there.
     */
    public function statusOf(Account $account): AccountStatus
    {
        return $this->hasLogin($account->asResource()) ? AccountStatus::Authenticated : AccountStatus::Unauthenticated;
    }

    private function hasLogin(AccountResource $account): bool
    {
        $file = basename($this->drivers->containerDriver($account->driver)->credentialsFile());

        $folder = FilePath::in(RootFolder::Accounts, $account->loginFolder);
        $in = $folder->child($file);

        return $this->files->exists($in);
    }

    private function recordOf(Account $account, AccountSessionUsage $sessions): AccountSummaryData
    {
        $accountResource = $account->asResource();

        return AccountSummaryData::from([
            'record' => $accountResource,
            'signIn' => $this->methodOf($account),
            'status' => $this->statusOf($account),
            'identity' => null,
            'workspace' => null,
            'isActive' => $accountResource->isStartDefault,
            'runningCount' => $sessions->runningCountOf($accountResource->id),
            'checkedAt' => null,
            'expiresAt' => null,
            'recentStarts' => $sessions->recentOf($accountResource->id),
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
