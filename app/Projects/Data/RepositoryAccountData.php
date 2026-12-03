<?php

declare(strict_types=1);

namespace App\Projects\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An owner's account of a repository service as the Add project dialog shows it: connected as a login, or not, the
 * page to connect it on, and the address a pasted token is sent to, while a domain connects such accounts.
 */
#[TypeScript]
final class RepositoryAccountData extends Data
{
    public function __construct(
        public readonly bool $isConnected,
        public readonly string|Optional $login = new Optional(),
        public readonly string|Optional $connectHref = new Optional(),
        public readonly string|Optional $tokenAddress = new Optional(),
    ) {}

    public static function connectedAs(string $login, string $connectHref): self
    {
        return new self(true, $login, $connectHref);
    }

    /**
     * No account is connected; where a domain connects such accounts, the page and the token address to connect one.
     */
    public static function unconnected(
        string|Optional $connectHref = new Optional(),
        string|Optional $tokenAddress = new Optional(),
    ): self {
        return new self(false, connectHref: $connectHref, tokenAddress: $tokenAddress);
    }
}
