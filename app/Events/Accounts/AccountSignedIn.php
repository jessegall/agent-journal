<?php

declare(strict_types=1);

namespace App\Events\Accounts;

/**
 * An account was signed in again; its login file was written anew.
 */
final readonly class AccountSignedIn implements AccountEvent
{
    public function __construct(public string $accountId, public string $driver) {}
}
