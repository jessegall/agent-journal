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

    /**
     * Refuses an account whose folder holds no login of the provider.
     */
    public static function loginMissing(string $accountId, string $provider): self
    {
        return new self('account.login_missing', "No {$provider} login lies in the folder of account {$accountId}.");
    }

    /**
     * Refuses an account that is not a login for the program.
     */
    public static function providerMismatch(string $accountId, string $program): self
    {
        return new self('account.provider_mismatch', "Account {$accountId} is not a login for {$program}.");
    }

    /**
     * Refuses a code for a login that waits for none.
     */
    public static function loginTakesNoCode(string $loginId): self
    {
        return new self('account.login_takes_no_code', "Login {$loginId} waits for no code.");
    }

    /**
     * Refuses a change to a login that already ended.
     */
    public static function loginEnded(string $loginId): self
    {
        return new self('account.login_ended', "Login {$loginId} already ended.");
    }
}
