<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Login;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Data\LoginInput;
use App\Deprecated\Http\Layouts\Setups\AccountSetupPageLayout;
use App\Deprecated\Http\Pages\Login\Resolvers\LoginFormDataResolver;
use App\Deprecated\Http\Pages\Setups\Data\SetupActionData;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The sign-in page, in the setup frame under the journal's name: the form's starting values, its labels and the notes
 * of a sign-in that did not match and of too many tries.
 *
 * @deprecated
 */
#[TypeScript]
final class LoginPage extends AccountSetupPageLayout
{
    public const string COMPONENT = 'login/Index';

    /**
     * The note of a sign-in refused after too many wrong tries.
     */
    public const string THROTTLED_NOTE = 'Too many tries. Please wait a minute and try again.';

    public string $emailLabel;

    public string $passwordLabel;

    public string $rememberLabel;

    public string $signingInLabel;

    public string $wrongNote;

    public string $throttledNote;

    public function __construct(
        #[DataResolver(LoginFormDataResolver::class)]
        public readonly ClosureLazy|LoginInput $form,
    ) {
        $this->emailLabel = 'Email';
        $this->passwordLabel = 'Password';
        $this->rememberLabel = 'Keep me signed in';
        $this->signingInLabel = 'Signing in';
        $this->wrongNote = "That email and password don't match. Please try again.";
        $this->throttledNote = self::THROTTLED_NOTE;
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function setupTitle(): string
    {
        return 'Your journal';
    }

    protected function title(): string
    {
        return 'Welcome back';
    }

    protected function line(): string
    {
        return 'Sign in to continue.';
    }

    protected function primary(): SetupActionData
    {
        return new SetupActionData('Sign in');
    }

    protected function tabTitle(): string
    {
        return 'Sign in';
    }
}
