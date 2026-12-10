<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Exceptions;

use RuntimeException;

/**
 * An account refused, with the refusal code a caller answers by.
 */
final class AccountRefused extends RuntimeException
{
    private function __construct(public readonly string $refusal, string $message)
    {
        parent::__construct($message);
    }

    public static function loginMissing(string $accountId, string $provider): self
    {
        return new self('account.login_missing', "No {$provider} login lies in the folder of account {$accountId}.");
    }

    public static function providerMismatch(string $accountId, string $program): self
    {
        return new self('account.provider_mismatch', "Account {$accountId} is not a login for {$program}.");
    }
}
