<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Accounts\Data\AccountSignInData;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Data\DriverMarkData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One provider the add account dialog offers: its value, its mark and its ways to sign in.
 */
#[TypeScript]
final class AccountProviderChoiceData extends JournalData
{
    /**
     * @param  string  $value
     * @param  DriverMarkData  $mark
     * @param  list<AccountSignInData>  $signIns
     */
    public function __construct(
        public readonly string $value,
        public readonly DriverMarkData $mark,
        #[DataCollectionOf(AccountSignInData::class)]
        public readonly array $signIns,
    ) {}

    /**
     * The choice of a provider, with its ways to sign in: its own login first, then its pasted secret.
     */
    public static function fromProvider(AccountProvider $provider): self
    {
        return new self($provider->key(), $provider->mark(), $provider->signIns());
    }
}
