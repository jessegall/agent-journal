<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Data;

use App\Engine\Data\CommandData;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A provider login to start: whose login it is, and the account it signs in to again, if it does.
 */
final class StartAccountLoginData extends CommandData
{
    /**
     * @param  AccountProvider  $provider
     * @param  Option<string>  $accountId  the account to sign in to again; none for a new one
     */
    public function __construct(
        public readonly AccountProvider $provider,
        #[Ulid]
        public readonly Option $accountId = new None(),
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  AccountProvider  $provider
     * @param  Option<string>  $accountId
     * @return static
     */
    public static function new(AccountProvider $provider, Option $accountId = new None()): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
