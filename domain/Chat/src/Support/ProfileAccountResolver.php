<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use Domain\Chat\Dtos\ChosenAccount;
use Domain\Profiles\Data\CreateProfileData;

/**
 * The account an agent of a profile runs on when nobody chose one: the newest of the profile's program, or else the
 * newest there is.
 */
final readonly class ProfileAccountResolver
{
    public function __construct(private AccountProviderRegistry $providers) {}

    /**
     * The account with the profile's model, or with its program's cheapest when it is of another program.
     */
    public function resolve(CreateProfileData $profile): ChosenAccount
    {
        $provider = $this->providers->of($profile->program);

        foreach (Account::query()->heldFor($provider)->newestFirst()->option() as $account) {
            return ChosenAccount::withModel($account, $profile->model);
        }

        $newest = Account::query()->held()->newestFirst()->firstOrFail();

        return ChosenAccount::withModel($newest, $newest->provider->cheapestModel()->key());
    }
}
