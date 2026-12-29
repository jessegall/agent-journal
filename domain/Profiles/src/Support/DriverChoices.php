<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use Domain\Profiles\Data\DriverChoiceData;

/**
 * A choice for every driver there is, completed from what is stored: a driver without one gets the model of the same
 * strength as the preferred driver's.
 */
final readonly class DriverChoices
{
    public function __construct(private AccountProviderRegistry $providers) {}

    /**
     * One choice for each driver, in the order the drivers are listed; nothing while the preferred one has none.
     *
     * @param  list<array{driver: string, model: string, effort: string}>  $stored
     * @param  AccountProvider  $preferred
     * @return list<DriverChoiceData>
     */
    public function completed(array $stored, AccountProvider $preferred): array
    {
        $byDriver = array_column($stored, null, 'driver');

        if (! isset($byDriver[$preferred->key()])) {
            return [];
        }

        $from = $byDriver[$preferred->key()];

        return array_map(
            fn (AccountProvider $provider): DriverChoiceData => isset($byDriver[$provider->key()])
                ? self::current($provider, $byDriver[$provider->key()])
                : self::counterpart($provider, $preferred, $from),
            $this->providers->all(),
        );
    }

    /**
     * The stored choice, with the name its model has today.
     *
     * @param  AccountProvider  $provider
     * @param  array{driver: string, model: string, effort: string}  $choice
     * @return DriverChoiceData
     */
    private static function current(AccountProvider $provider, array $choice): DriverChoiceData
    {
        return DriverChoiceData::from([
            'driver' => $provider->key(),
            'model' => $provider->models()->currentNameOf($choice['model']),
            'effort' => $choice['effort'],
        ]);
    }

    /**
     * The driver's choice that comes closest to the one of the preferred driver.
     *
     * @param  AccountProvider  $provider
     * @param  AccountProvider  $preferred
     * @param  array{driver: string, model: string, effort: string}  $choice
     * @return DriverChoiceData
     */
    private static function counterpart(
        AccountProvider $provider,
        AccountProvider $preferred,
        array $choice,
    ): DriverChoiceData {
        return DriverChoiceData::from([
            'driver' => $provider->key(),
            'model' => $provider->models()->counterpartOf($preferred->models(), $choice['model'])->key(),
            'effort' => $provider->models()->nearestEffortOf($choice['effort'])->key(),
        ]);
    }
}
