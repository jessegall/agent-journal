<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Login;

use App\Deprecated\Http\Layouts\Login\CodeChallengePageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Signing in asks for the six-digit code of the authenticator app.
 *
 * @deprecated
 */
#[TypeScript]
final class AppCodeChallengePage extends CodeChallengePageLayout
{
    public const string COMPONENT = 'login/AppCode';

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        return 'Enter your code';
    }

    protected function line(): string
    {
        return 'Open the authenticator app on your phone.';
    }

    protected function label(): string
    {
        return 'Code';
    }

    protected function switchTo(): string
    {
        return 'Use a backup code';
    }
}
