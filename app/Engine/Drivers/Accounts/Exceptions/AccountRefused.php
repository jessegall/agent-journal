<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * An account refused, with the refusal code a caller answers by.
 */
final class AccountRefused extends DomainRefusal
{
    /**
     * Refuses an account whose folder holds no login of the provider.
     */
    public static function loginMissing(string $accountId, string $provider): self
    {
        return new self('account.login_missing', __('core.engine.drivers.accounts.refused.login_missing', [
            'provider' => $provider,
            'account_id' => $accountId,
        ]));
    }

    /**
     * Refuses an account that is not a login for the program.
     */
    public static function providerMismatch(string $accountId, string $program): self
    {
        return new self('account.provider_mismatch', __('core.engine.drivers.accounts.refused.provider_mismatch', [
            'account_id' => $accountId,
            'program' => $program,
        ]));
    }

    /**
     * Refuses a code for a login that waits for none.
     */
    public static function loginTakesNoCode(string $loginId): self
    {
        return new self('account.login_takes_no_code', __('core.engine.drivers.accounts.refused.login_takes_no_code', ['login_id' => $loginId]), 'code');
    }

    /**
     * Refuses a change to a login that already ended.
     */
    public static function loginEnded(string $loginId): self
    {
        return new self('account.login_ended', __('core.engine.drivers.accounts.refused.login_ended', ['login_id' => $loginId]), 'code');
    }

    /**
     * Refuses a way to reach the program that its terminal driver does not offer.
     */
    public static function deliveryMethodNotOffered(string $accountId): self
    {
        return new self('account.delivery_method_not_offered', __('core.engine.drivers.accounts.refused.delivery_method_not_offered', ['account_id' => $accountId]), 'deliveryMethod');
    }
}
