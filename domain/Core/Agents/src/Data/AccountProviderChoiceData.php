<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Data\DriverMarkData;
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
     * @param  string  $company  who signs the user in
     * @param  bool  $opensSignInPage
     */
    public function __construct(
        public readonly string $value,
        public readonly DriverMarkData $mark,
        public readonly string $company,
        public readonly bool $opensSignInPage,
    ) {}

    /**
     * The choice of a provider, with who signs the user in.
     */
    public static function fromProvider(AccountProvider $provider): self
    {
        return new self(
            $provider->key(),
            $provider->mark(),
            $provider->signIn()->company(),
            $provider->signIn()->opensPage(),
        );
    }
}
