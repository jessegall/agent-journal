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
     * The code of a refusal for an account whose sign-in its provider refuses.
     */
    private const string SIGN_IN_REFUSED = 'account.sign_in_refused';

    /**
     * The code of a refusal for an account without a login.
     */
    private const string LOGIN_MISSING = 'account.login_missing';

    /**
     * Refuses an account that is not for the user, or for nobody in the agent's chat.
     */
    public static function notAllowed(string $label): self
    {
        return new self('account.not_allowed', __('core.engine.drivers.accounts.refused.not_allowed', [
            'label' => $label,
        ]));
    }

    /**
     * Refuses the work of an agent whose account was deleted.
     */
    public static function deleted(): self
    {
        return new self('account.deleted', __('core.engine.drivers.accounts.refused.deleted'));
    }

    /**
     * Refuses an account whose folder holds no login of the provider.
     */
    public static function loginMissing(string $accountId, string $provider): self
    {
        return new self(self::LOGIN_MISSING, __('core.engine.drivers.accounts.refused.login_missing', [
            'provider' => $provider,
            'account_id' => $accountId,
        ]));
    }

    /**
     * Refuses an account whose sign-in its provider refused.
     */
    public static function signInRefused(string $provider, string $label): self
    {
        return new self(self::SIGN_IN_REFUSED, __('core.engine.drivers.accounts.refused.sign_in_refused', [
            'provider' => $provider,
            'label' => $label,
        ]));
    }

    /**
     * Whether signing in to the account again lifts the refusal.
     */
    public function isLoginMissing(): bool
    {
        return $this->refusal === self::LOGIN_MISSING;
    }

    /**
     * Whether the provider refused the sign-in of the account.
     */
    public function isSignInRefused(): bool
    {
        return $this->refusal === self::SIGN_IN_REFUSED;
    }

    /**
     * Refuses a sign-in whose login file was not written whole.
     */
    public static function loginNotSaved(): self
    {
        return new self('account.login_not_saved', __('core.engine.drivers.accounts.refused.login_not_saved'));
    }

    /**
     * Refuses a change that has to remove a login file, while that file is still there.
     */
    public static function loginNotRemoved(): self
    {
        return new self('account.login_not_removed', __('core.engine.drivers.accounts.refused.login_not_removed'));
    }

    /**
     * Refuses a start whose earlier conversation could not be brought to the account it runs on.
     */
    public static function sessionNotCopied(): self
    {
        return new self('account.session_not_copied', __('core.engine.drivers.accounts.refused.session_not_copied'));
    }

    /**
     * Refuses to forget a session while files of it are still there.
     */
    public static function sessionNotRemoved(): self
    {
        return new self('account.session_not_removed', __('core.engine.drivers.accounts.refused.session_not_removed'));
    }

    /**
     * Refuses an account that is not a login for the driver.
     */
    public static function providerMismatch(string $accountId, string $driver): self
    {
        return new self('account.provider_mismatch', __('core.engine.drivers.accounts.refused.provider_mismatch', [
            'account_id' => $accountId,
            'driver' => $driver,
        ]));
    }

    /**
     * Refuses signing in again to an account that is not the actor's own of that provider.
     */
    public static function notRenewable(): self
    {
        return new self('account.not_renewable', __('core.engine.drivers.accounts.refused.not_renewable'));
    }

    /**
     * Refuses a code for a login that waits for none.
     */
    public static function loginTakesNoCode(): self
    {
        return new self(
            'account.login_takes_no_code',
            __('core.engine.drivers.accounts.refused.login_takes_no_code'),
            'code',
        );
    }

    /**
     * Refuses a change to a login that already ended.
     */
    public static function loginEnded(): self
    {
        return new self('account.login_ended', __('core.engine.drivers.accounts.refused.login_ended'), 'code');
    }

    /**
     * Refuses a way to reach the driver that its terminal driver does not offer.
     */
    public static function deliveryMethodNotOffered(string $accountId): self
    {
        $reason = __('core.engine.drivers.accounts.refused.delivery_method_not_offered', ['account_id' => $accountId]);

        return new self('account.delivery_method_not_offered', $reason, 'deliveryMethod');
    }
}
