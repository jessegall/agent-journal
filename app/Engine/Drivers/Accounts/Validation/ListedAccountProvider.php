<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Validation;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use Closure;
use Illuminate\Container\Container;
use Illuminate\Contracts\Validation\ValidationRule;
use Override;

/**
 * Accepts an account provider, and the key of one the journal has.
 */
final class ListedAccountProvider implements ValidationRule
{
    /**
     * Fails any other value.
     */
    #[Override]
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof AccountProvider && ! self::isKey($value)) {
            $fail('validation.enum')->translate();
        }
    }

    /**
     * Whether a provider is listed under the value.
     */
    private static function isKey(mixed $value): bool
    {
        $providers = Container::getInstance()->make(AccountProviderRegistry::class)->all();

        return array_any($providers, static fn (AccountProvider $provider): bool => $provider->key() === $value);
    }
}
