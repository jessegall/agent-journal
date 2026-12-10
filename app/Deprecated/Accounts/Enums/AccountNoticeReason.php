<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Enums;

use App\Deprecated\Sessions\Enums\StartUnavailableReason;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Why the owner is told to look at a driver's accounts: no account is chosen, the chosen one must sign in again (also
 * when a request was refused as signed out), it is held while it changes, or the provider limits the account.
 *
 * @deprecated
 */
#[TypeScript]
enum AccountNoticeReason: string
{
    case NoAccount = 'no_account';
    case NeedsSignIn = 'needs_sign_in';
    case Maintenance = 'maintenance';
    case AccountLimited = 'account_limited';

    /**
     * The notice a refused start leaves, or none when the owner chose the account and was told why on the spot.
     */
    public static function forStart(StartUnavailableReason $reason): self|null
    {
        return match ($reason) {
            StartUnavailableReason::NoAccount => self::NoAccount,
            StartUnavailableReason::NeedsSignIn => self::NeedsSignIn,
            StartUnavailableReason::Maintenance => self::Maintenance,
            StartUnavailableReason::SelectedAccountMissing, StartUnavailableReason::SelectedAccountChanged => null,
        };
    }
}
