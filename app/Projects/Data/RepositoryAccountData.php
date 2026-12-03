<?php

declare(strict_types=1);

namespace App\Projects\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An owner's account of a repository service as the Add project dialog shows it: connected as a login, or not, and
 * the page to connect it on while one exists.
 */
#[TypeScript]
final class RepositoryAccountData extends Data
{
    public function __construct(
        public readonly bool $isConnected,
        public readonly string|Optional $login = new Optional(),
        public readonly string|Optional $connectHref = new Optional(),
    ) {}

    public static function connectedAs(string $login, string $connectHref): self
    {
        return new self(true, $login, $connectHref);
    }

    public static function unconnected(string|Optional $connectHref = new Optional()): self
    {
        return new self(false, connectHref: $connectHref);
    }
}
