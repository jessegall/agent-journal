<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Login;

use App\Deprecated\Http\Layouts\Login\CodeChallengePageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Signing in with one of the backup codes saved when two-step sign-in was turned on, in place of the app's code.
 *
 * @deprecated
 */
#[TypeScript]
final class BackupCodeChallengePage extends CodeChallengePageLayout
{
    public const string COMPONENT = 'login/BackupCode';

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        return 'Enter a backup code';
    }

    protected function line(): string
    {
        return 'One of the codes you saved when you turned on two-step sign-in.';
    }

    protected function label(): string
    {
        return 'Backup code';
    }

    protected function switchTo(): string
    {
        return 'Use the app instead';
    }
}
