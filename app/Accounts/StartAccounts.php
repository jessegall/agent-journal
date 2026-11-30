<?php

declare(strict_types=1);

namespace App\Accounts;

use App\Access\Contracts\CurrentAuthorizer;
use App\Accounts\Contracts\StartAccounts as StartAccountsContract;
use App\Accounts\Data\EligibleAccountsData;
use App\Agents\Drivers\Contracts\DriverCatalogue;
use App\Agents\Enums\AccessType;
use App\Models\Accounts\Account;
use App\Models\Accounts\ActiveAccount;
use App\Models\Profiles\Profile;
use App\Policies\ProfileAdministrationPolicy;
use App\Sessions\Contracts\ProfileResolver;
use App\Values\DriverFamily;
use App\Values\ProfileBase;
use App\Values\ProfileKey;
use App\Values\ProfileSnapshot;

/**
 * The accounts the owner may choose for a start of one driver, read under the authority the start itself needs, so
 * whoever may not start one learns no account label.
 */
final readonly class StartAccounts implements StartAccountsContract
{
    public function __construct(
        private CurrentAuthorizer $authorizer,
        private ProfileResolver $profiles,
        private DriverCatalogue $drivers,
    ) {}

    public function forProfileStart(string $driver, string $profileKey): EligibleAccountsData
    {
        return $this->forFamilyAndProfile(
            $this->drivers->family($driver),
            $this->profiles->snapshotFor(ProfileKey::from($profileKey)),
        );
    }

    public function forMainAgentStart(): array
    {
        if (! $this->isMainAgentStartReady()) {
            return [];
        }

        $profile = $this->profiles->snapshotFor($this->mainAgentKey());

        return array_map(
            fn (DriverFamily $family) => $this->forFamilyAndProfile($family, $profile),
            $this->drivers->families(),
        );
    }

    public function isMainAgentStartReady(): bool
    {
        return $this->profiles->has($this->mainAgentKey());
    }

    private function mainAgentKey(): ProfileKey
    {
        return ProfileKey::from(ProfileBase::mainAgent()->key);
    }

    private function forFamilyAndProfile(DriverFamily $family, ProfileSnapshot $profile): EligibleAccountsData
    {
        $accounts = $this->forDriver($family->key);

        return EligibleAccountsData::from([
            'driver' => $accounts->driver,
            'accounts' => $accounts->accounts,
            'defaultModel' => $family->modelAt($profile->preferredTier),
            'preferredDriver' => $profile->start->preferredDriver,
        ]);
    }

    public function forDriver(string $driver): EligibleAccountsData
    {
        $this->authorizer->authorize(ProfileAdministrationPolicy::class, Profile::class, AccessType::Create);
        $default = ActiveAccount::resolveDefaultAccountIdOf($driver);
        $family = $this->drivers->family($driver);

        $accounts = array_filter(
            Account::findListed(),
            fn (Account $account) => $account->account_protocol === $driver,
        );

        return EligibleAccountsData::from([
            'driver' => $driver,
            'accounts' => array_values(array_map(
                fn (Account $account) => EligibleAccountFactory::of($account, $account->id === $default, $family),
                $accounts,
            )),
        ]);
    }

    public function familiesWithAccounts(): array
    {
        $families = array_map(fn (Account $account) => $account->account_protocol, Account::findListed());

        return array_values(array_unique($families));
    }

    public function hasSignedInAccount(): bool
    {
        return Account::hasSignedInAccount();
    }
}
