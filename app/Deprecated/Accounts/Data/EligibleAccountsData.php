<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Data;

use App\Deprecated\Drivers\DriverKey;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Accounts\Data\EligibleAccountData;

/**
 * The accounts the owner may choose for a start of one driver, in the order the Accounts page lists them, and the
 * models the start's profile permits, its default first; none when no profile was named.
 *
 * @deprecated
 */
#[TypeScript]
final class EligibleAccountsData extends Data
{
    /**
     * @param  list<EligibleAccountData>  $accounts
     * @param  string|null  $defaultModel  The model a start runs when none is chosen: the family's model at the
     *                                     profile's preferred tier.
     * @param  DriverKey|null  $preferredDriver  The driver family the profile prefers, which the Start dialog
     *                                           preselects; none when it prefers none.
     */
    public function __construct(
        public readonly DriverKey $driver,
        #[DataCollectionOf(EligibleAccountData::class)]
        public readonly array $accounts,
        public readonly string|null $defaultModel = null,
        public readonly DriverKey|null $preferredDriver = null,
    ) {}
}
