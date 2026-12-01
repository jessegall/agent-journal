<?php

declare(strict_types=1);

namespace App\Http\View\Accounts;

use App\Accounts\Data\AccountItemData;
use App\Accounts\Data\DriverChoiceData;
use App\Drivers\DriverService;
use App\Models\Accounts\Account;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Accounts page: the owner's accounts, and the drivers an account can be added for with the login each takes.
 */
#[TypeScript]
final class AccountsPage extends Data
{
    /**
     * @var Lazy|list<AccountItemData>
     */
    #[DataCollectionOf(AccountItemData::class)]
    public readonly Lazy|array $accounts;

    /**
     * @var Lazy|list<DriverChoiceData>
     */
    #[DataCollectionOf(DriverChoiceData::class)]
    public readonly Lazy|array $drivers;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(DriverService::class)]
        public readonly DriverService $driverService,
    ) {
        $this->accounts = Lazy::closure(fn () => $this->resolveAccounts());
        $this->drivers = Lazy::closure(fn () => $this->resolveDrivers());
    }

    // ----------[ Resolvers ]----------

    /**
     * @return list<AccountItemData>
     */
    private function resolveAccounts(): array
    {
        return array_map(fn (Account $account) => AccountItemData::from([
            'id' => $account->id,
            'label' => $account->label,
            'driver' => $this->driverService->get($account->driver)->label(),
        ]), Account::findListed());
    }

    /**
     * @return list<DriverChoiceData>
     */
    private function resolveDrivers(): array
    {
        return array_map(DriverChoiceData::fromDriver(...), $this->driverService->all());
    }
}
