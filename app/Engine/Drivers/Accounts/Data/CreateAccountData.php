<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Data;

use App\Engine\Data\CommandData;
use App\Engine\Domains\Attributes\ChildValue;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Optional;

/**
 * A provider login that becomes an account: its provider, a label or none for the provider's next default one, and the
 * secret the user pasted, a Claude setup token or a Codex API key, which the login file keeps.
 */
final class CreateAccountData extends CommandData
{
    /**
     * @param  AccountProvider  $provider
     * @param  string|Optional  $label
     * @param  string  $secret
     */
    public function __construct(
        public readonly AccountProvider $provider,
        #[Max(120)]
        public readonly string|Optional $label,
        #[ChildValue]
        #[Min(1), Max(4000)]
        public readonly string $secret,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        AccountProvider $provider,
        string $secret,
        string|Optional $label = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
